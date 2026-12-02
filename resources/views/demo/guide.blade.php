<x-layout.demo title="Campaign platform demo">
    <section class="wrap wrap-page section split" id="top">
        <div class="flow">
            <span class="tag-demo">Demo with a sample candidate and sample figures</span>
            <h1 class="display">One platform, from the first day of the campaign to the last day in office.</h1>
            <p class="lede">Residents tell the candidate what needs fixing. The campaign runs its supporters, agents and messages from one place. On election day every result form is photographed, checked twice and compared with the official tally. After a win, the same issues follow the leader into office, where residents can see what was done.</p>
            <div class="row">
                <a class="btn" href="#try">Open the demos</a>
                <a class="btn btn-quiet" href="#how">See how it works</a>
            </div>
        </div>

        <div class="card card-flush" id="try">
            <div class="card-head">
                <h2>Try the demo</h2>
                <span class="small muted">Amina Wekesa for MCA, Kijani Ward</span>
            </div>
            @if ($campaign === null)
                <p class="card-tight">The demo data is not loaded. Run <code>php artisan migrate:fresh --seed</code> with DEMO_MODE=true.</p>
            @else
                <ol class="list-rows list-plain">
                    @foreach ($demos as $i => $demo)
                        <li>
                            <span class="num-badge">{{ $i + 1 }}</span>
                            <span class="grow">
                                <strong>{{ $demo['title'] }}</strong>
                                <span class="small muted">{{ $demo['who'] }}</span>
                                @if ($demo['login'])
                                    <span class="small muted">Sign in as {{ $demo['login'] }}</span>
                                @endif
                            </span>
                            <a class="btn btn-quiet btn-small" href="{{ $demo['url'] }}">Open <span class="visually-hidden">{{ $demo['title'] }}</span></a>
                        </li>
                    @endforeach
                </ol>
            @endif
            <p class="small muted card-note">Staff accounts use the password <strong>password</strong>. The two-step code is shown on the sign-in page in this demo. Nothing here sends real SMS or real money.</p>
        </div>
    </section>

    <section class="page-band" id="how">
        <div class="wrap wrap-page section">
            <h2 class="h-section">How it works</h2>
            <p class="section-lead">Four stages, one set of data. Each stage hands over to the next, so nothing is typed in twice and nothing residents raised is lost.</p>
            <div class="grid-auto">
                @foreach ([
                    ['Campaign, launch to polling day', 'Residents set the agenda', 'Residents raise issues on the website, by SMS or by USSD. Issues are grouped and ranked, and the most raised become the agenda. Supporters join, and each issue gets its own WhatsApp group.', 'campaign website, SMS, USSD, campaign backend'],
                    ['Weeks before the vote', 'Agents ready at every station', 'Agents are recruited, vetted, trained and assigned a station. Their numbers are confirmed by SMS code, and the stipend budget is loaded into the campaign\'s Paystack balance.', 'campaign backend, agent web app'],
                    ['Election day and night', 'Every result checked twice', 'Agents check in, log incidents and photograph the signed form. Verifiers type each form again without seeing the agent\'s figures. Verified results go on the live tally and agents are paid.', 'agent web app, verification room, live tally'],
                    ['After a win', 'Promises tracked in public', 'Issues residents agreed to carry over move to the office. The office posts updates, residents are told by SMS, and they rate whether the fix really happened.', 'office website, office backend, SMS'],
                ] as [$when, $heading, $text, $uses])
                    <div class="card card-col">
                        <span class="kicker">{{ $when }}</span>
                        <h3 class="h-card">{{ $heading }}</h3>
                        <p class="muted">{{ $text }}</p>
                        <div class="card-foot"><strong>Used here:</strong> {{ $uses }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="wrap wrap-page section" id="people">
        <h2 class="h-section">Who uses what</h2>
        <p class="section-lead">Residents need no smartphone. Agents need no app store. Everything else runs in a browser.</p>
        <div class="card card-flush table-wrap">
            <table>
                <thead>
                    <tr><th scope="col">Who</th><th scope="col">How they take part</th><th scope="col">What they do</th></tr>
                </thead>
                <tbody>
                    @foreach ([
                        ['Residents', 'Website, SMS 40XXX, USSD *XXX#', 'Raise issues, choose what they agree to, join issue groups'],
                        ['Campaign team', 'Campaign backend in a browser', 'Read ranked issues, manage supporters and groups, send SMS only to people who opted in'],
                        ['Polling agents', 'Agent web app from a link, no download', 'Check in at the station, report incidents, photograph and enter the results form'],
                        ['Verifiers', 'Verification room in a browser', 'Type each form again blind, flag any mismatch for a supervisor'],
                        ['Tally-centre agents', 'Agent web app, tally-centre mode', 'Enter each official read-out and object on the spot to any mismatch'],
                        ['Office staff after a win', 'Office backend in a browser', 'Post updates on each issue and notify residents who asked to be kept informed'],
                        ['Residents after a win', 'Office website, SMS, USSD', 'Follow promises and issues, add their voice, rate whether a fix really happened'],
                    ] as [$who, $how, $what])
                        <tr><th scope="row">{{ $who }}</th><td>{{ $how }}</td><td class="muted">{{ $what }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="page-band-dark" id="election">
        <div class="wrap wrap-page section">
            <h2 class="h-section">Election day, in three places</h2>
            <p class="section-lead">The station form is the evidence. The verification room checks it twice. The tally centre is where it is used, while an objection can still change the outcome.</p>
            <div class="grid-auto grid-auto-wide">
                @foreach ([
                    ['Polling station', 'Station agent and centre coordinator', ['Agent checks in, with location and time recorded', 'Voting watched, incidents logged in the app', 'Count finished and the form signed', 'Form photographed live and sent, offline if needed']],
                    ['Verification room', 'Verifiers, supervisor, campaign manager', ['Automatic checks on the figures and the photo', 'Blind second entry by a verifier', 'Mismatch goes to a supervisor', 'Verified result on the live tally, agent paid by M-Pesa']],
                    ['IEBC tally centre', 'Tally-centre agents', ['Original forms arrive from the stations', 'Each station read out and entered', 'Compared with the verified form', 'Mismatch objected to, evidence pack printed']],
                ] as [$place, $who, $steps])
                    <div class="card-dark">
                        <div>
                            <h3 class="h-card">{{ $place }}</h3>
                            <span class="small on-dark-muted">{{ $who }}</span>
                        </div>
                        @foreach ($steps as $n => $step)
                            <div class="step-row"><span class="num-badge">{{ $n + 1 }}</span><span>{{ $step }}</span></div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="wrap wrap-page section">
        <h2 class="h-section">From campaign to office</h2>
        <p class="section-lead">The backend stays the same. Only the public site changes. Residents agree up front whether their issue may be followed up if the candidate wins.</p>
        <div class="grid-auto grid-auto-wide">
            <div class="card">
                <h3 class="h-card">Moves to the office</h3>
                <ul class="checklist">
                    <li>Every issue, as totals by theme and area</li>
                    <li>Residents who agreed to office follow-up</li>
                    <li>The agenda and its progress</li>
                    <li>Issue groups, re-joined by fresh invitation</li>
                </ul>
            </div>
            <div class="card">
                <h3 class="h-card">Stays with the campaign and is deleted</h3>
                <ul class="checklist">
                    <li>Supporter and volunteer lists</li>
                    <li>Polling agent records and payments</li>
                    <li>Campaign messages and SMS lists</li>
                    <li>Tally records, after the petition period</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="page-band-green" id="data">
        <div class="wrap wrap-page section">
            <h2 class="h-section">Built for the Data Protection Act</h2>
            <div class="grid-auto">
                @foreach ([
                    ['Separate, optional consent', 'Office follow-up, WhatsApp groups and SMS updates are asked separately. Nothing is pre-ticked.'],
                    ['Clear responsibility', 'The campaign is the data controller and the platform provider the processor, under a signed agreement.'],
                    ['Registered with ODPC', 'Mandatory for political campaigns whatever their size. Both parties are registered.'],
                    ['Only totals are public', 'Individual submissions are never published. Phone numbers are masked inside the backend.'],
                ] as [$heading, $text])
                    <div class="card card-col card-tight">
                        <strong>{{ $heading }}</strong>
                        <span class="small muted">{{ $text }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-layout.demo>
