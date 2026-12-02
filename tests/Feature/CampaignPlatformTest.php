<?php

use App\Campaign\Figures;
use App\Campaign\Handover;
use App\Campaign\SmsConversation;
use App\Campaign\UssdMenu;
use App\Campaign\Verification;
use App\Jobs\SendPayout;
use App\Jobs\SendSms;
use App\Models\Agent;
use App\Models\Campaign;
use App\Models\CampaignConsent;
use App\Models\CampaignIssue;
use App\Models\CampaignPerson;
use App\Models\Payout;
use App\Models\PollingStation;
use App\Models\ResultForm;
use App\Models\Submission;
use App\Models\TallyReadout;
use App\Models\User;
use App\Payments\PaystackClient;
use Database\Seeders\CampaignDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    pilot();
    Storage::fake(config('civic.photos.disk'));
    (new CampaignDemoSeeder)->run();
    $this->campaign = Campaign::where('slug', 'amina-wekesa')->firstOrFail();
});

function campaignUser(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

function figuresFor(Campaign $campaign, array $votes, int $rejected): array
{
    $candidates = [];
    foreach ($campaign->candidates as $i => $candidate) {
        $candidates[(string) $candidate->id] = $votes[$i];
    }

    return ['candidates' => $candidates, 'rejected' => $rejected, 'total' => array_sum($votes) + $rejected];
}

function stationWithoutForm(Campaign $campaign): PollingStation
{
    return $campaign->stations()->whereDoesntHave('forms')->firstOrFail();
}

it('opens every campaign page for the campaign manager', function () {
    $station = $this->campaign->stations()->first();
    $flagged = ResultForm::where('status', ResultForm::STATUS_FLAGGED)->firstOrFail();
    $this->actingAs(campaignUser('campaign@manifesto.test'));

    foreach (['/campaign', '/campaign/issues', '/campaign/supporters', '/campaign/groups', '/campaign/messages',
        '/campaign/agents', '/campaign/consent', '/campaign/tally', "/campaign/tally/stations/{$station->id}",
        '/campaign/review', "/campaign/review/{$flagged->id}", '/campaign/payouts', '/campaign/handover', '/campaign/verify'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('opens the public pages', function () {
    foreach (['/demo', '/c/amina-wekesa', '/c/amina-wekesa/about', '/c/amina-wekesa/agenda', '/c/amina-wekesa/manifesto',
        '/c/amina-wekesa/join', '/c/amina-wekesa/donate', '/c/amina-wekesa/privacy',
        '/o/amina-wekesa', '/o/amina-wekesa/promises', '/o/amina-wekesa/issues'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('keeps the campaign backend from leaders, verifiers and residents', function () {
    $this->actingAs(campaignUser('amina@manifesto.test'))->get('/campaign')->assertForbidden();
    $this->actingAs(campaignUser('verifier@manifesto.test'))->get('/campaign')->assertForbidden();
    $this->actingAs(campaignUser('verifier@manifesto.test'))->get('/campaign/verify')->assertOk();
    $this->actingAs(campaignUser('verifier@manifesto.test'))->get('/campaign/payouts')->assertForbidden();
    auth('web')->logout();
    $this->get('/campaign')->assertRedirect(route('login'));
});

it('never shows a phone number on the public site or in the issues list', function () {
    $issue = app(\App\Campaign\IssueIntake::class)->raise($this->campaign, [
        'category' => 'water', 'body' => 'Our tank at the church has been empty since Friday.',
        'phone' => '+254700000588', 'office_follow_up' => true,
    ], 'web');
    $local = '0'.substr($issue->phone, -9);

    $this->get('/c/amina-wekesa')->assertDontSee($issue->body)->assertDontSee($local);
    $this->actingAs(campaignUser('campaign@manifesto.test'))->get('/campaign/issues')
        ->assertSee($issue->body)
        ->assertDontSee($local)
        ->assertDontSee($issue->phone);
});

it('keeps no number for an issue raised without any consent', function () {
    $this->post('/c/amina-wekesa/manifesto', [
        'category' => 'water',
        'body' => 'The tap at the stage has been dry since Sunday.',
    ])->assertRedirect(route('site.raise.thanks', $this->campaign));

    $issue = CampaignIssue::latest('id')->first();
    expect($issue->phone)->toBeNull()
        ->and($issue->office_follow_up)->toBeFalse();
});

it('asks for a number only when a box is ticked, and logs each consent separately', function () {
    $this->post('/c/amina-wekesa/manifesto', [
        'category' => 'roads',
        'body' => 'The bridge to Bondeni washed away in the rain.',
        'office_follow_up' => '1',
    ])->assertSessionHasErrors('phone');

    $before = CampaignConsent::count();
    $this->post('/c/amina-wekesa/manifesto', [
        'category' => 'roads',
        'body' => 'The bridge to Bondeni washed away in the rain.',
        'office_follow_up' => '1',
        'phone' => '0700 000 555',
    ])->assertRedirect();

    $issue = CampaignIssue::latest('id')->first();
    expect($issue->phone)->toBe('+254700000555')
        ->and(CampaignConsent::count() - $before)->toBe(2)
        ->and(CampaignConsent::latest('id')->take(2)->pluck('status', 'scope')->all())
        ->toEqual(['office_follow_up' => 'granted', 'group' => 'declined']);
});

it('runs the USSD menu from start to finish', function () {
    $menu = app(UssdMenu::class);
    $phone = '+254700000560';

    expect($menu->handle($this->campaign, $phone, ''))->toStartWith('CON Amina Wekesa')
        ->and($menu->handle($this->campaign, $phone, '1'))->toContain('1. Water')
        ->and($menu->handle($this->campaign, $phone, '1*1*2*No water at the stage'))->toContain('can her office contact you')
        ->and($menu->handle($this->campaign, $phone, '1*9'))->toStartWith('END That choice is not on the menu');

    $end = $menu->handle($this->campaign, $phone, '1*1*2*No water at the stage*1*2');

    expect($end)->toStartWith('END Thank you');
    $issue = CampaignIssue::latest('id')->first();
    expect($issue->channel)->toBe('ussd')
        ->and($issue->centre)->toBe('Kijani Primary School')
        ->and($issue->office_follow_up)->toBeTrue()
        ->and($issue->join_group)->toBeFalse();
});

it('answers the USSD callback only with the right token', function () {
    config(['services.africastalking.webhook_token' => str_repeat('t', 32)]);
    $payload = ['sessionId' => 'ATU1', 'serviceCode' => $this->campaign->ussd_code, 'phoneNumber' => '+254700000561', 'text' => ''];

    $this->post('/webhooks/africastalking/wrong/ussd', $payload)->assertForbidden();
    $this->post('/webhooks/africastalking/'.str_repeat('t', 32).'/ussd', $payload)
        ->assertOk()
        ->assertSee('CON Amina Wekesa', false);
});

it('takes an issue by SMS, asks each consent in turn and stops on STOP', function () {
    $sms = app(SmsConversation::class);
    $phone = '+254700000570';

    expect($sms->handle($this->campaign, $phone, 'AMINA no water in Mlimani for a week'))->toContain('Reply 1 for yes');
    expect(CampaignIssue::latest('id')->first()->category)->toBe('water');
    expect($sms->handle($this->campaign, $phone, '1'))->toContain('WhatsApp group');
    expect($sms->handle($this->campaign, $phone, '1'))->toContain('chat.whatsapp.com');

    $issue = CampaignIssue::latest('id')->first();
    expect($issue->office_follow_up)->toBeTrue()->and($issue->join_group)->toBeTrue()->and($issue->phone)->toBe($phone);

    $sms->handle($this->campaign, $phone, 'JOIN Wanjiku');
    $sms->handle($this->campaign, $phone, '1');
    expect(CampaignPerson::where('name', 'Wanjiku')->first()->sms_updates)->toBeTrue();

    expect($sms->handle($this->campaign, $phone, 'STOP'))->toContain('not get any more SMS');
    expect(CampaignPerson::where('name', 'Wanjiku')->first()->sms_updates)->toBeFalse();
});

it('sends campaign SMS only to people who opted in', function () {
    Bus::fake([SendSms::class]);
    $optedIn = $this->campaign->people()->where('sms_updates', true)->count();

    $this->actingAs(campaignUser('campaign@manifesto.test'))
        ->post('/campaign/messages', ['audience' => 'all', 'body' => 'Meeting at Kijani Primary on Saturday at 10am.'])
        ->assertRedirect(route('campaign.messages'));

    Bus::assertDispatchedTimes(SendSms::class, $optedIn);
    Bus::assertDispatched(SendSms::class, fn ($job) => str_ends_with($job->message, 'Text STOP to 40XXX to stop.'));
    expect($this->campaign->messages()->latest('id')->first()->excluded)->toBe($this->campaign->people()->count() - $optedIn);
});

it('signs an agent in with a code and gives an unknown number the same answer', function () {
    config(['civic.demo.enabled' => true]);
    Bus::fake([SendSms::class]);

    $this->post('/agent/sign-in', ['phone' => '0711 999 999'])->assertRedirect(route('agent.sign-in.code'));
    $this->get('/agent/sign-in/code')->assertOk()->assertDontSee('your code is');
    Bus::assertNotDispatched(SendSms::class);

    $this->post('/agent/sign-in', ['phone' => '0700 000 110'])->assertRedirect(route('agent.sign-in.code'));
    $page = $this->get('/agent/sign-in/code')->assertSee('your code is');
    preg_match('/your code is (\d{6})/', $page->getContent(), $m);

    $this->post('/agent/sign-in/code', ['code' => $m[1]])->assertRedirect(route('agent.home'));
    $this->get('/agent')->assertOk()->assertSee('Bondeni Secondary School');
});

it('takes a form photo from the station agent and keeps it pending for a second entry', function () {
    $station = stationWithoutForm($this->campaign);
    $agent = $station->agents()->firstOrFail();
    $figures = figuresFor($this->campaign, [300, 200, 50, 20], 5);

    $this->actingAs($agent, 'agent')->post('/agent/form', $figures + [
        'photo' => UploadedFile::fake()->image('form.jpg', 800, 1000),
        'latitude' => $station->latitude,
        'longitude' => $station->longitude,
    ])->assertRedirect(route('agent.home'));

    $form = ResultForm::where('polling_station_id', $station->id)->firstOrFail();
    expect($form->status)->toBe(ResultForm::STATUS_PENDING)
        ->and($form->photo_distance_m)->toBe(0)
        ->and($form->checks['arithmetic']['ok'])->toBeTrue();
    Storage::disk(config('civic.photos.disk'))->assertExists($form->photo_path);
});

it('flags a form whose figures do not add up', function () {
    $station = stationWithoutForm($this->campaign);
    $figures = figuresFor($this->campaign, [300, 200, 50, 20], 5);
    $figures['total'] += 10;

    $checks = Figures::checks($station, $figures, 20);

    expect($checks['arithmetic']['ok'])->toBeFalse()
        ->and(Figures::checksPass($checks))->toBeFalse();
});

it('never shows the agent figures in the verification room', function () {
    ResultForm::where('status', ResultForm::STATUS_PENDING)->update(['status' => 'replaced']);
    $station = stationWithoutForm($this->campaign);
    $agent = $station->agents()->firstOrFail();
    app(Verification::class)->submit($agent, figuresFor($this->campaign, [287, 193, 41, 17], 4), null, null, null);

    $this->actingAs(campaignUser('verifier@manifesto.test'))->get('/campaign/verify')
        ->assertOk()
        ->assertSee($station->label())
        ->assertDontSee('287')
        ->assertDontSee('193');
});

it('verifies matching entries and pays the agent once', function () {
    $station = stationWithoutForm($this->campaign);
    $agent = $station->agents()->firstOrFail();
    $figures = figuresFor($this->campaign, [300, 200, 50, 20], 5);
    $form = app(Verification::class)->submit($agent, $figures, null, $station->latitude, $station->longitude);

    $paystack = new class implements PaystackClient
    {
        public int $transfers = 0;

        public function createRecipient(string $name, string $phone): string
        {
            return 'RCP_test';
        }

        public function transfer(string $recipient, int $amount, string $reference, string $reason): array
        {
            $this->transfers++;

            return ['transfer_code' => 'TRF_test', 'status' => 'pending'];
        }

        public function chargeMpesa(string $phone, int $amount, string $reference): void {}
    };
    app()->instance(PaystackClient::class, $paystack);

    $this->actingAs(campaignUser('verifier@manifesto.test'))
        ->post("/campaign/verify/{$form->id}", $figures)
        ->assertRedirect(route('campaign.verify'));

    $form->refresh();
    $payout = Payout::where('result_form_id', $form->id)->firstOrFail();
    expect($form->status)->toBe(ResultForm::STATUS_VERIFIED)
        ->and($payout->status)->toBe(Payout::STATUS_SENT)
        ->and($paystack->transfers)->toBe(1);

    // A duplicate job must not send a second transfer.
    (new SendPayout($payout->id))->handle($paystack);
    expect($paystack->transfers)->toBe(1);
});

it('sends a mismatch to a supervisor, who settles it from the photo', function () {
    $station = stationWithoutForm($this->campaign);
    $agent = $station->agents()->firstOrFail();
    $figures = figuresFor($this->campaign, [241, 200, 50, 20], 5);
    $form = app(Verification::class)->submit($agent, $figures, null, null, null);

    $typo = figuresFor($this->campaign, [214, 200, 50, 20], 5);
    $this->actingAs(campaignUser('verifier@manifesto.test'))->post("/campaign/verify/{$form->id}", $typo);
    expect($form->refresh()->status)->toBe(ResultForm::STATUS_FLAGGED);

    $this->actingAs(campaignUser('verifier@manifesto.test'))
        ->post("/campaign/review/{$form->id}", $figures + ['note' => 'Photo shows 241'])
        ->assertForbidden();

    $this->actingAs(campaignUser('campaign@manifesto.test'))
        ->post("/campaign/review/{$form->id}", $figures + ['note' => 'Photo shows 241'])
        ->assertRedirect(route('campaign.review'));

    expect($form->refresh()->status)->toBe(ResultForm::STATUS_VERIFIED)
        ->and(Figures::same($form->finalFigures(), $figures))->toBeTrue()
        ->and(Payout::where('result_form_id', $form->id)->exists())->toBeTrue();
});

it('compares the tally centre read-out with the verified form', function () {
    $verified = ResultForm::where('status', ResultForm::STATUS_VERIFIED)->with('station')->firstOrFail();
    $tallyAgent = Agent::where('role', Agent::ROLE_TALLY)->firstOrFail();
    $right = $verified->finalFigures();
    $wrong = $right;
    $first = array_key_first($wrong['candidates']);
    $wrong['candidates'][$first] -= 10;
    $wrong['total'] -= 10;

    $this->actingAs($tallyAgent, 'agent')->post('/agent/tally', $right + ['station_id' => $verified->polling_station_id]);
    expect(TallyReadout::latest('id')->first()->outcome)->toBe(TallyReadout::OUTCOME_MATCH);

    $this->actingAs($tallyAgent, 'agent')->post('/agent/tally', $wrong + ['station_id' => $verified->polling_station_id])
        ->assertSessionHas('warning');
    expect(TallyReadout::latest('id')->first()->outcome)->toBe(TallyReadout::OUTCOME_MISMATCH);
});

it('marks a payout paid only on a signed Paystack event', function () {
    config(['services.paystack.secret_key' => 'sk_test_demo']);
    $payout = Payout::where('status', Payout::STATUS_SENT)->firstOrFail();
    $body = json_encode(['event' => 'transfer.success', 'data' => ['reference' => $payout->reference]]);

    $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => 'forged', 'CONTENT_TYPE' => 'application/json'], $body)
        ->assertStatus(401);
    expect($payout->refresh()->status)->toBe(Payout::STATUS_SENT);

    $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_demo'), 'CONTENT_TYPE' => 'application/json'], $body)
        ->assertOk();
    expect($payout->refresh()->status)->toBe(Payout::STATUS_PAID);
});

it('carries over only the issues whose raisers agreed, and only once', function () {
    $waiting = $this->campaign->issues()->where('office_follow_up', true)->whereNull('carried_at')->count();
    $declined = $this->campaign->issues()->where('office_follow_up', false)->pluck('body');
    $before = Submission::where('channel', 'campaign')->count();

    $this->actingAs(campaignUser('campaign@manifesto.test'))
        ->post('/campaign/handover', ['confirm' => '1'])
        ->assertRedirect(route('campaign.handover'));

    expect(Submission::where('channel', 'campaign')->count() - $before)->toBe($waiting)
        ->and(Submission::where('channel', 'campaign')->whereIn('body', $declined)->exists())->toBeFalse();

    expect(app(Handover::class)->run($this->campaign->refresh(), campaignUser('campaign@manifesto.test')))->toBe(0);
});

it('hides the phone simulator and the fake Paystack button outside demo mode', function () {
    config(['civic.demo.enabled' => false]);
    $payout = Payout::where('status', Payout::STATUS_SENT)->firstOrFail();

    $this->get('/demo/phone')->assertNotFound();
    $this->actingAs(campaignUser('campaign@manifesto.test'))->post("/campaign/payouts/{$payout->id}/confirm")->assertNotFound();
});
