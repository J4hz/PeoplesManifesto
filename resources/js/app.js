import Alpine from '@alpinejs/csp';

// The CSP build of Alpine only runs components registered here, never
// expressions written inline in HTML, so the page needs no unsafe-eval.

Alpine.data('fixedCount', () => ({
    fixed: null,
    total: null,
    init() {
        this.fixed = Number(this.$el.dataset.fixed);
        this.total = Number(this.$el.dataset.total);
        const url = this.$el.dataset.url;
        this.timer = setInterval(() => this.refresh(url), 20000);
    },
    destroy() {
        clearInterval(this.timer);
    },
    async refresh(endpoint) {
        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                return;
            }
            const data = await response.json();
            this.fixed = data.fixed;
            this.total = data.total;
            this.$refs.fixed.textContent = data.fixed;
            this.$refs.total.textContent = data.total;
        } catch {
            // A dropped connection on a slow network is normal. The next tick tries again.
        }
    },
}));

Alpine.data('photoPicker', () => ({
    name: '',
    pick(event) {
        const file = event.target.files[0];
        this.name = file ? file.name : '';
    },
}));

Alpine.data('charCount', () => ({
    count: 0,
    update(event) {
        this.count = event.target.value.length;
    },
}));

Alpine.data('statusForm', () => ({
    status: '',
    init() {
        const checked = this.$el.querySelector('input[name="status"]:checked');
        this.status = checked ? checked.value : '';
    },
    choose(event) {
        this.status = event.target.value;
    },
    get isDone() {
        return this.status === 'done';
    },
}));

window.Alpine = Alpine;

// Agent app: the phone's position for check-in and the form photo.
Alpine.data('locate', () => ({
    init() {
        const status = this.$el.querySelector('[data-locate-status]');
        if (!navigator.geolocation) {
            status.textContent = 'This phone cannot share its location.';
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                this.$el.querySelector('[data-lat]').value = pos.coords.latitude.toFixed(6);
                this.$el.querySelector('[data-lng]').value = pos.coords.longitude.toFixed(6);
                status.textContent = 'Location found, accurate to about ' + Math.round(pos.coords.accuracy) + ' m.';
            },
            () => {
                status.textContent = 'Location not shared. You can still send, and your coordinator will confirm.';
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 },
        );
    },
}));

// Agent app: forms sent with no network wait on the phone and go when it is back.
const QUEUE_KEY = 'pm-agent-queue';

function readQueue() {
    try {
        return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
    } catch {
        return [];
    }
}

function writeQueue(items) {
    try {
        localStorage.setItem(QUEUE_KEY, JSON.stringify(items));
        return true;
    } catch {
        return false;
    }
}

async function shrinkPhoto(file) {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    return canvas.toDataURL('image/jpeg', 0.8);
}

async function sendQueued(item) {
    const data = new FormData();
    for (const [key, value] of Object.entries(item.fields)) {
        data.append(key, value);
    }
    // fetch() on a data: URL is blocked by the CSP, so decode it by hand.
    const bytes = atob(item.photo.split(',')[1]);
    const buffer = new Uint8Array(bytes.length);
    for (let i = 0; i < bytes.length; i++) {
        buffer[i] = bytes.charCodeAt(i);
    }
    const blob = new Blob([buffer], { type: 'image/jpeg' });
    data.append('photo', blob, 'form.jpg');
    const response = await fetch(item.action, {
        method: 'POST',
        body: data,
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    return response.ok;
}

async function flushQueue() {
    const items = readQueue();
    if (items.length === 0 || !navigator.onLine) {
        return;
    }
    const left = [];
    for (const item of items) {
        try {
            if (!(await sendQueued(item))) {
                left.push(item);
            }
        } catch {
            left.push(item);
        }
    }
    writeQueue(left);
    if (left.length < items.length) {
        window.location.reload();
    }
}

function showQueueNote() {
    const count = readQueue().length;
    document.querySelectorAll('[data-queue-note]').forEach((note) => {
        note.hidden = count === 0;
        note.textContent = count === 0 ? '' : 'A form is saved on this phone and will send as soon as there is network.';
    });
}

window.addEventListener('online', flushQueue);
document.addEventListener('DOMContentLoaded', () => {
    showQueueNote();
    flushQueue();
    document.querySelectorAll('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));
});

Alpine.data('agentForm', () => ({
    init() {
        this.$el.addEventListener('submit', (event) => this.submit(event));
    },
    async submit(event) {
        const form = this.$el;
        if (form.dataset.native === '1') {
            return;
        }
        event.preventDefault();
        const data = new FormData(form);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (response.ok) {
                window.location.href = form.dataset.home;
                return;
            }
            // Validation errors are shown by the normal page submit.
            form.dataset.native = '1';
            form.submit();
        } catch {
            const file = form.querySelector('input[type=file]').files[0];
            if (!file) {
                form.dataset.native = '1';
                form.submit();
                return;
            }
            const fields = {};
            for (const [key, value] of data.entries()) {
                if (key !== 'photo') {
                    fields[key] = value;
                }
            }
            const saved = writeQueue([...readQueue(), { action: form.action, fields, photo: await shrinkPhoto(file) }]);
            showQueueNote();
            if (!saved) {
                form.querySelectorAll('[data-queue-note]').forEach((note) => {
                    note.hidden = false;
                    note.textContent = 'No network and no space on this phone to save the form. Move to where there is network and send again.';
                });
            }
        }
    },
}));

// Demo phone: USSD keeps the path of answers joined with "*", as Africa's Talking sends it.
Alpine.data('phoneSim', () => ({
    mode: 'ussd',
    path: [],
    open: false,
    init() {
        const root = this.$el;
        this.screen = root.querySelector('[data-screen]');
        this.input = root.querySelector('[data-input]');
        this.send = root.querySelector('[data-send]');
        root.querySelectorAll('[data-mode]').forEach((b) => b.addEventListener('click', () => this.switchTo(b.dataset.mode)));
        root.querySelector('[data-form]').addEventListener('submit', (e) => {
            e.preventDefault();
            this.submit();
        });
        root.querySelector('[data-reset]').addEventListener('click', () => this.reset());
    },
    switchTo(mode) {
        this.mode = mode;
        this.$el.querySelectorAll('[data-mode]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.mode === mode)));
        this.reset();
    },
    reset() {
        this.path = [];
        this.open = false;
        this.input.value = '';
        this.send.textContent = this.mode === 'ussd' ? 'Dial' : 'Send';
        this.input.placeholder = this.mode === 'ussd' ? this.$el.dataset.code : 'Type a message';
        this.screen.textContent = this.mode === 'ussd' ? 'Dial ' + this.$el.dataset.code + ' to start.' : '';
        if (this.mode === 'sms') {
            this.thread = document.createElement('div');
            this.thread.className = 'sms-thread';
            this.screen.appendChild(this.thread);
        }
    },
    async post(url, text) {
        const data = new FormData();
        data.append('_token', this.$el.querySelector('[data-token]').value);
        data.append('phone', this.$el.querySelector('[data-phone]').value);
        data.append('text', text);
        const response = await fetch(url, { method: 'POST', body: data, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) {
            return response.status === 422 ? 'Check the phone number, it must be a Kenyan number.' : 'Network error, try again.';
        }
        return (await response.json()).reply;
    },
    async submit() {
        const value = this.input.value.trim();
        this.input.value = '';
        if (this.mode === 'sms') {
            if (value === '') {
                return;
            }
            this.bubble(value, 'sms-out');
            const reply = await this.post(this.$el.dataset.sms, value);
            if (reply) {
                this.bubble(reply, 'sms-in');
            }
            return;
        }
        if (!this.open) {
            this.path = [];
        } else {
            this.path.push(value);
        }
        const reply = await this.post(this.$el.dataset.ussd, this.path.join('*'));
        this.open = reply.startsWith('CON ');
        this.screen.textContent = reply.replace(/^(CON|END) /, '');
        this.send.textContent = this.open ? 'Send' : 'Dial';
        this.input.placeholder = this.open ? 'Your answer' : this.$el.dataset.code;
    },
    bubble(text, cls) {
        const item = document.createElement('div');
        item.className = cls;
        item.textContent = text;
        this.thread.appendChild(item);
        this.screen.scrollTop = this.screen.scrollHeight;
    },
}));

// Campaign site: residents pick a polling centre and see its topic totals.
Alpine.data('areaBoard', () => ({
    init() {
        this.areas = JSON.parse(this.$el.dataset.board);
        this.$el.querySelectorAll('[data-area]').forEach((chip) => chip.addEventListener('click', () => this.show(Number(chip.dataset.area))));
    },
    show(index) {
        const area = this.areas[index];
        this.$el.querySelectorAll('[data-area]').forEach((chip) => chip.setAttribute('aria-pressed', String(Number(chip.dataset.area) === index)));
        this.$el.querySelector('[data-area-name]').textContent = area.area;
        this.$el.querySelector('[data-area-total]').textContent = area.total;
        const list = this.$el.querySelector('[data-bars]');
        list.replaceChildren();
        const max = area.topics.length ? area.topics[0].n : 1;
        area.topics.forEach((topic) => {
            const row = document.createElement('li');
            row.className = 'b-bar-row';
            const label = document.createElement('span');
            label.textContent = topic.label;
            const count = document.createElement('strong');
            count.textContent = topic.n;
            const bar = document.createElement('progress');
            bar.max = max;
            bar.value = topic.n;
            bar.textContent = topic.n;
            row.append(label, count, bar);
            list.append(row);
        });
        if (area.topics.length === 0) {
            const empty = document.createElement('li');
            empty.textContent = 'No issues from this centre yet. Be the first.';
            list.append(empty);
        }
    },
}));

Alpine.start();
