<x-layout.demo title="SMS and USSD phone">
    <section class="wrap wrap-page section split">
        <div class="flow">
            <span class="tag-demo">Phone simulator</span>
            <h1 class="display">Residents without a smartphone</h1>
            <p class="lede">This phone talks to the same code that answers Africa's Talking when a resident dials {{ $campaign->ussd_code }} or texts {{ $campaign->sms_shortcode }}. Issues and consents land in the <a href="{{ route('campaign.issues') }}">campaign backend</a>.</p>
            <div class="card stack">
                <h2>Try this</h2>
                <ul class="checklist">
                    <li>USSD: dial, choose 1, then a topic, a place, type the problem, and answer the two consent questions</li>
                    <li>SMS: send "AMINA no water in Bondeni for a week", then reply 1 or 2 to each question</li>
                    <li>SMS: send JOIN Wanjiku, then STOP to see the opt-out</li>
                </ul>
                <p class="small muted">Use any number from 0700 000 500 to 0700 000 599. The 0700 000 range is not issued to real subscribers.</p>
            </div>
        </div>

        <div class="card card-col" x-data="phoneSim" data-ussd="{{ route('demo.phone.ussd') }}" data-sms="{{ route('demo.phone.sms') }}" data-code="{{ $campaign->ussd_code }}">
            <input type="hidden" name="_token" value="{{ csrf_token() }}" data-token>
            <div class="field">
                <label for="sim-phone">This phone's number</label>
                <input id="sim-phone" type="tel" value="0700 000 501" data-phone>
            </div>
            <div class="tabs" role="group" aria-label="Mode">
                <button class="btn btn-quiet btn-small" type="button" data-mode="ussd" aria-pressed="true">USSD</button>
                <button class="btn btn-quiet btn-small" type="button" data-mode="sms" aria-pressed="false">SMS</button>
            </div>
            <div class="phone">
                <div class="phone-screen" data-screen aria-live="polite">Dial {{ $campaign->ussd_code }} to start.</div>
                <form class="stack" data-form>
                    <label class="visually-hidden" for="sim-input">Reply</label>
                    <input id="sim-input" type="text" autocomplete="off" data-input placeholder="{{ $campaign->ussd_code }}">
                    <div class="row">
                        <button class="btn" type="submit" data-send>Dial</button>
                        <button class="btn btn-quiet" type="button" data-reset>End</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layout.demo>
