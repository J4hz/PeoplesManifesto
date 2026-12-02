<?php

namespace Database\Seeders;

use App\Actions\PostClusterUpdate;
use App\Actions\RecordRating;
use App\Campaign\ConsentRecorder;
use App\Campaign\Figures;
use App\Campaign\Handover;
use App\Campaign\IssueIntake;
use App\Campaign\LiveTally;
use App\Models\Agent;
use App\Models\Campaign;
use App\Models\CampaignCandidate;
use App\Models\CampaignGroup;
use App\Models\CampaignMessage;
use App\Models\CampaignPerson;
use App\Models\Donation;
use App\Models\Incident;
use App\Models\IssueCluster;
use App\Models\Leader;
use App\Models\Office;
use App\Models\Payout;
use App\Models\PollingStation;
use App\Models\ResultForm;
use App\Models\TallyReadout;
use App\Models\User;
use App\Models\Ward;
use App\Services\ClusterRanker;
use App\Services\IdentityHasher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * The campaign demo: a made-up MCA candidate, Amina Wekesa, in a made-up ward,
 * Kijani. Every stage is seeded at once so each screen has something on it:
 * the campaign, election day part way through verification, and the office
 * after the win with the consented issues carried over.
 *
 * Phone numbers are in the 0700 000 xxx range, which is not issued to subscribers.
 */
class CampaignDemoSeeder extends Seeder
{
    private const TOTP_SECRET = 'JBSWY3DPEHPK3PXP';

    private const CENTRES = [
        ['Kijani Primary School', 3, -1.148200, 36.958400],
        ['Mlimani Primary School', 2, -1.139500, 36.966100],
        ['Mto Mweupe Social Hall', 1, -1.155800, 36.949700],
        ['Soko Mpya Primary School', 2, -1.143100, 36.972800],
        ['Bondeni Secondary School', 2, -1.161400, 36.963200],
    ];

    private const FIRST = ['Peter', 'Mary', 'John', 'Grace', 'James', 'Faith', 'Daniel', 'Esther', 'Brian', 'Joyce', 'Kevin', 'Lucy', 'Samuel', 'Agnes', 'Dennis', 'Mercy', 'Collins', 'Ruth', 'Victor', 'Purity'];

    private const LAST = ['Kamau', 'Otieno', 'Njeri', 'Wanjiru', 'Mutua', 'Achieng', 'Kiprotich', 'Wambui', 'Omondi', 'Chebet', 'Mwangi', 'Nyambura', 'Kariuki', 'Auma', 'Kiplagat'];

    public function run(): void
    {
        config(['queue.default' => 'sync']);
        mt_srand(2027);

        $ward = $this->ward();
        $campaign = $this->campaign($ward);
        $this->accounts($campaign, $ward);
        $candidates = $this->candidates($campaign);
        $stations = $this->stations($campaign);

        $this->people($campaign);
        $this->groups($campaign);
        $issues = $this->issues($campaign);
        $this->messages($campaign);
        $this->donations($campaign);

        $agents = $this->agents($campaign, $stations);
        $this->electionDay($campaign, $candidates, $stations, $agents);

        // The office after the win: carry over the issues raised so far, then add
        // a few later ones so the "carry over" button still has work to show.
        app(Handover::class)->run($campaign, User::where('email', 'campaign@manifesto.test')->first());
        $this->officeWork($ward);
        $this->raise($campaign, $issues['later'], 1);

        $this->call(CampaignDemoVolumeSeeder::class);
    }

    /**
     * The first weeks in office: two updates and one fix the residents rated.
     */
    private function officeWork(Ward $ward): void
    {
        $amina = User::where('email', 'amina@manifesto.test')->first();
        $post = app(PostClusterUpdate::class);
        $clusters = IssueCluster::where('ward_id', $ward->id)->get();

        if ($water = $clusters->firstWhere('category', 'water')) {
            $post->handle($amina, $water, [
                'status' => IssueCluster::STATUS_IN_PROGRESS,
                'message' => 'Pipe laying from Kijani Centre to Mlimani started this week. Bowsers will serve Mlimani and Bondeni every Tuesday and Friday until it is connected.',
                'expected_completion_on' => now()->addWeeks(5)->toDateString(),
                'notify_reporters' => true,
            ], null);
        }

        if ($health = $clusters->firstWhere('category', 'health')) {
            $post->handle($amina, $health, [
                'status' => IssueCluster::STATUS_DONE,
                'message' => 'The county delivered malaria drugs to Kijani dispensary on Monday. The stock report will be read at the ward office every month.',
                'notify_reporters' => true,
            ], null);

            $rate = app(RecordRating::class);
            foreach ($health->refresh()->reporters() as $i => $resident) {
                $rate->handle($resident, $health, [
                    'verdict' => 'fixed',
                    'stars' => 5 - $i % 2,
                    'praise_tags' => ['fast_response', 'kept_us_updated'],
                    'thanks' => $i === 0 ? 'Asante, the dispensary had the drugs the same week.' : null,
                ], 'app');
            }
        }

        if ($roads = $clusters->firstWhere('category', 'roads')) {
            $post->handle($amina, $roads, [
                'status' => IssueCluster::STATUS_ACKNOWLEDGED,
                'message' => 'The Soko Mpya school road is on the county roads list for next year. I will share the contractor dates here once they are signed.',
                'notify_reporters' => true,
            ], null);
        }

        $ranker = app(ClusterRanker::class);
        IssueCluster::where('ward_id', $ward->id)->get()->each(fn (IssueCluster $cluster) => $ranker->recalculate($cluster));
    }

    private function ward(): Ward
    {
        $ruiru = Ward::where('slug', 'kiuu')->firstOrFail()->constituency;
        $ward = Ward::updateOrCreate(['slug' => 'kijani'], ['constituency_id' => $ruiru->id, 'name' => 'Kijani', 'is_active' => true]);

        foreach (['Kijani Centre', 'Mlimani', 'Mto Mweupe', 'Soko Mpya', 'Bondeni'] as $area) {
            $ward->areas()->firstOrCreate(['name' => $area]);
        }

        Office::updateOrCreate(
            ['type' => 'mca', 'jurisdiction_type' => 'ward', 'jurisdiction_id' => $ward->id],
            ['name' => 'MCA, Kijani Ward'],
        );

        return $ward;
    }

    private function campaign(Ward $ward): Campaign
    {
        return Campaign::updateOrCreate(['slug' => 'amina-wekesa'], [
            'ward_id' => $ward->id,
            'candidate_name' => 'Amina Wekesa',
            'office_type' => 'mca',
            'area_name' => 'Kijani Ward',
            'tagline' => 'Water in every home, roads we can use in the rain, and an office that answers.',
            'about' => "Amina grew up in Mlimani and has run a tailoring business at Soko Mpya market for eleven years. She chairs the Soko Mpya traders' group and helped bring the market its first water point in 2023. She is standing for MCA because residents keep raising the same problems and nobody writes them down.",
            'agenda' => [
                ['category' => 'water', 'title' => 'Piped water for Mlimani and Bondeni', 'summary' => 'Extend the county line from Kijani Centre and publish the rationing schedule every week.', 'status' => 'in_progress', 'progress' => 'Survey done. Pipe laying from Kijani Centre to Mlimani started in October.'],
                ['category' => 'roads', 'title' => 'Murram roads that hold in the rain', 'summary' => 'Grade and murram the school roads before every long rains, and fix drainage at Soko Mpya.', 'status' => 'in_progress', 'progress' => 'Soko Mpya drainage done. School roads are in the county budget for next year.'],
                ['category' => 'health', 'title' => 'Drugs in stock at Kijani dispensary', 'summary' => 'A monthly stock report from the dispensary, read out at the ward office.', 'status' => 'done', 'progress' => 'Stock report published every month since the swearing in.'],
                ['category' => 'markets', 'title' => 'Lights and toilets at Soko Mpya market', 'summary' => 'Two floodlights and a public toilet block, run by the traders\' group.', 'status' => 'not_started', 'progress' => 'Waiting for the county markets budget.'],
                ['category' => 'schools', 'title' => 'Fair ward bursaries', 'summary' => 'Publish every bursary list with the amount per school, and take applications by SMS.', 'status' => 'done', 'progress' => 'The first list was published at the ward office and online.'],
            ],
            'sms_shortcode' => '40XXX',
            'sms_keyword' => 'AMINA',
            'ussd_code' => '*XXX#',
            'election_on' => '2027-08-10',
        ]);
    }

    private function accounts(Campaign $campaign, Ward $ward): void
    {
        $this->user('Campaign manager', 'campaign@manifesto.test', User::ROLE_CAMPAIGN, $campaign->id);
        $this->user('Verification desk', 'verifier@manifesto.test', User::ROLE_VERIFIER, $campaign->id);

        $leader = Leader::updateOrCreate(['slug' => 'amina-wekesa'], [
            'office_id' => $ward->officeOfType('mca')->id,
            'name' => 'Hon. Amina Wekesa',
            'is_current' => true,
            'term_started_on' => '2027-08-25',
            'term_ends_on' => '2032-08-24',
        ]);
        $user = $this->user('Hon. Amina Wekesa', 'amina@manifesto.test', User::ROLE_LEADER, null, $leader->id);
        $leader->forceFill(['user_id' => $user->id])->save();
    }

    private function user(string $name, string $email, string $role, ?int $campaignId, ?int $leaderId = null): User
    {
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => Hash::make((string) config('civic.demo.staff_password')),
            'role' => $role,
            'leader_id' => $leaderId,
            'is_active' => true,
        ]);

        $user->forceFill([
            'campaign_id' => $campaignId,
            'two_factor_secret' => encrypt(self::TOTP_SECRET),
            'two_factor_recovery_codes' => encrypt(json_encode(['demo-recovery-1', 'demo-recovery-2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }

    /**
     * @return array<int, CampaignCandidate>
     */
    private function candidates(Campaign $campaign): array
    {
        $rows = [];
        foreach (['Amina Wekesa', 'Joseph Kariuki', 'Grace Atieno', 'Daniel Mutua'] as $i => $name) {
            $rows[] = CampaignCandidate::updateOrCreate(
                ['campaign_id' => $campaign->id, 'name' => $name],
                ['is_ours' => $i === 0, 'position' => $i + 1],
            );
        }

        return $rows;
    }

    /**
     * @return array<int, PollingStation>
     */
    private function stations(Campaign $campaign): array
    {
        $stations = [];
        foreach (self::CENTRES as $c => [$centre, $streams, $lat, $lng]) {
            for ($s = 1; $s <= $streams; $s++) {
                $stations[] = PollingStation::updateOrCreate(
                    ['campaign_id' => $campaign->id, 'code' => sprintf('KJ-%03d-%d', $c + 1, $s)],
                    ['centre' => $centre, 'stream' => $s, 'registered_voters' => mt_rand(520, 700), 'latitude' => $lat, 'longitude' => $lng],
                );
            }
        }

        return $stations;
    }

    private function people(Campaign $campaign): void
    {
        $consents = app(ConsentRecorder::class);
        $centres = array_column(self::CENTRES, 0);

        for ($i = 1; $i <= 64; $i++) {
            Carbon::setTestNow(now()->subDays(mt_rand(3, 120)));
            $phone = '+254700000'.(200 + $i);
            $name = self::FIRST[$i % 20].' '.self::LAST[$i % 15];
            $channel = ['web', 'sms', 'ussd'][$i % 3];
            $centre = $centres[$i % 5];

            if ($i % 4 === 0) {
                $consents->person($campaign, $phone, $channel, $name, $centre);
            } else {
                $consents->startMessages($campaign, $phone, $channel, $name, $centre);
            }
            if ($i % 6 === 0) {
                CampaignPerson::where('campaign_id', $campaign->id)
                    ->where('phone_hash', app(IdentityHasher::class)->phone($phone))
                    ->update(['role' => CampaignPerson::ROLE_VOLUNTEER]);
            }
            if ($i % 17 === 0) {
                $consents->stopMessages($campaign, $phone, 'sms');
            }
            Carbon::setTestNow();
        }
    }

    private function groups(Campaign $campaign): void
    {
        $groups = [
            ['water', 'Mlimani Primary School', 'Mary Njeri'],
            ['water', 'Bondeni Secondary School', 'Mary Njeri'],
            ['roads', 'Soko Mpya Primary School', 'Dennis Omondi'],
            ['security', 'Kijani Primary School', 'Samuel Kiprotich'],
            ['health', 'Kijani Primary School', 'Faith Chebet'],
            ['markets', 'Soko Mpya Primary School', 'Dennis Omondi'],
        ];

        foreach ($groups as [$category, $centre, $moderator]) {
            CampaignGroup::updateOrCreate(['campaign_id' => $campaign->id, 'category' => $category, 'centre' => $centre], [
                // Not a real invite. A campaign pastes its own group links here.
                'invite_url' => 'https://chat.whatsapp.com/sample-kijani-'.$category.'-'.str($centre)->before(' ')->lower(),
                'members' => mt_rand(18, 90),
                'moderator' => $moderator,
            ]);
        }
    }

    /**
     * @return array{later: list<array>}
     */
    private function issues(Campaign $campaign): array
    {
        $now = [
            ['water', 'Mlimani Primary School', 'web', 'No water in Mlimani for two weeks. We buy a jerrican at 40 bob from the carts.', 1, 1, 1],
            ['water', 'Bondeni Secondary School', 'sms', 'Maji haijatoka Bondeni tangu mwezi uliopita.', 1, 1, 0],
            ['water', 'Mlimani Primary School', 'ussd', 'Taps dry at the stage', 1, 0, 0],
            ['roads', 'Soko Mpya Primary School', 'web', 'The road from Soko Mpya to the school floods every time it rains and matatus stop at the junction.', 1, 1, 1],
            ['roads', 'Kijani Primary School', 'sms', 'Barabara ya shule ni mbaya sana, watoto wanachelewa.', 0, 0, 1],
            ['security', 'Kijani Primary School', 'web', 'People are mugged at the footbridge at night. There are no lights.', 1, 1, 0],
            ['health', 'Kijani Primary School', 'ussd', 'Dispensary has no malaria drugs', 1, 1, 0],
            ['health', 'Mto Mweupe Social Hall', 'web', 'The dispensary closes at 4pm and there is nowhere to take a sick child at night.', 1, 0, 1],
            ['markets', 'Soko Mpya Primary School', 'web', 'Soko Mpya market has no toilets and no lights after 6pm.', 1, 1, 1],
            ['schools', 'Bondeni Secondary School', 'sms', 'Bursary list was never published, we do not know who got it.', 0, 0, 0],
            ['sanitation', 'Mlimani Primary School', 'web', 'Garbage has not been collected near the stage for a month.', 1, 0, 1],
            ['water', 'Kijani Primary School', 'web', 'The water point at Kijani Centre is broken and the queue is long every morning.', 0, 0, 0],
        ];

        $this->raise($campaign, $now, 40);

        return ['later' => [
            ['water', 'Bondeni Secondary School', 'sms', 'Still no water in Bondeni, the tank at the school is empty.', 1, 0, 0],
            ['roads', 'Mlimani Primary School', 'ussd', 'Potholes on Mlimani road', 1, 0, 1],
            ['security', 'Mto Mweupe Social Hall', 'web', 'Houses broken into at night near the social hall. No patrols.', 1, 1, 0],
        ]];
    }

    private function raise(Campaign $campaign, array $rows, int $maxDaysAgo): void
    {
        $intake = app(IssueIntake::class);
        foreach ($rows as $i => [$category, $centre, $channel, $body, $office, $group, $updates]) {
            Carbon::setTestNow(now()->subDays(mt_rand(0, $maxDaysAgo))->setTime(8 + $i % 10, 20));
            $intake->raise($campaign, [
                'category' => $category,
                'centre' => $centre,
                'body' => $body,
                'phone' => '+254700000'.(300 + $i + $maxDaysAgo),
                'office_follow_up' => (bool) $office,
                'join_group' => (bool) $group,
                'sms_updates' => (bool) $updates,
            ], $channel);
            Carbon::setTestNow();
        }
    }

    private function messages(Campaign $campaign): void
    {
        $user = User::where('email', 'campaign@manifesto.test')->first();
        foreach ([
            [21, 'all', 'Amina meets Mlimani residents at the stage on Saturday at 10am to talk about water. Text STOP to 40XXX to stop these messages.'],
            [6, 'Soko Mpya Primary School', 'Traders\' meeting with Amina at Soko Mpya market, Wednesday 4pm. Text STOP to 40XXX to stop these messages.'],
        ] as [$days, $audience, $body]) {
            Carbon::setTestNow(now()->subDays($days));
            CampaignMessage::create([
                'campaign_id' => $campaign->id,
                'user_id' => $user->id,
                'audience' => $audience,
                'body' => $body,
                'recipients' => $audience === 'all' ? 44 : 9,
                'excluded' => $audience === 'all' ? 20 : 4,
            ]);
            Carbon::setTestNow();
        }
    }

    private function donations(Campaign $campaign): void
    {
        foreach ([500, 1000, 200, 2500, 300, 1000] as $i => $amount) {
            Donation::create([
                'campaign_id' => $campaign->id,
                'phone_hash' => app(IdentityHasher::class)->phone('+254700000'.(400 + $i)),
                'amount' => $amount,
                'reference' => 'don-demo-'.$i,
                'status' => 'paid',
            ]);
        }
    }

    /**
     * @param  array<int, PollingStation>  $stations
     * @return array<int, Agent>
     */
    private function agents(Campaign $campaign, array $stations): array
    {
        $agents = [];
        foreach ($stations as $i => $station) {
            $agents[] = $this->agent($campaign, $station, '+254700000'.(101 + $i), self::FIRST[($i + 3) % 20].' '.self::LAST[($i + 5) % 15], Agent::ROLE_STATION);
        }
        $this->agent($campaign, null, '+254700000121', 'Agnes Wambui', Agent::ROLE_TALLY);
        $this->agent($campaign, null, '+254700000122', 'Collins Kiplagat', Agent::ROLE_TALLY);

        return $agents;
    }

    private function agent(Campaign $campaign, ?PollingStation $station, string $phone, string $name, string $role): Agent
    {
        $hash = app(IdentityHasher::class)->phone($phone);
        $agent = Agent::firstOrNew(['campaign_id' => $campaign->id, 'phone_hash' => $hash]);
        $agent->fill([
            'polling_station_id' => $station?->id,
            'name' => $name,
            'phone' => $phone,
            'role' => $role,
            'stage' => Agent::STAGE_CONFIRMED,
        ])->save();

        return $agent;
    }

    /**
     * Election day part way through: most forms verified and paid, one flagged
     * for a supervisor, two waiting for a second entry, one not in yet.
     *
     * @param  array<int, CampaignCandidate>  $candidates
     * @param  array<int, PollingStation>  $stations
     * @param  array<int, Agent>  $agents
     */
    private function electionDay(Campaign $campaign, array $candidates, array $stations, array $agents): void
    {
        $verifier = User::where('email', 'verifier@manifesto.test')->first();
        $tallyAgent = Agent::where('campaign_id', $campaign->id)->where('role', Agent::ROLE_TALLY)->first();
        $shares = [0.46, 0.31, 0.15, 0.08];

        foreach ($stations as $i => $station) {
            $agent = $agents[$i];
            $agent->forceFill([
                'checked_in_at' => now()->setTime(5, 10 + $i * 3),
                'check_in_latitude' => $station->latitude + 0.0004,
                'check_in_longitude' => $station->longitude - 0.0003,
                'check_in_distance_m' => $station->distanceTo($station->latitude + 0.0004, $station->longitude - 0.0003),
            ])->save();

            if ($i === 9) {
                continue;
            }

            $total = (int) round($station->registered_voters * mt_rand(58, 72) / 100);
            $rejected = mt_rand(2, 9);
            $left = $total - $rejected;
            $votes = [];
            foreach ($candidates as $c => $candidate) {
                $n = $c === count($candidates) - 1 ? $left : (int) round(($total - $rejected) * ($shares[$c] + mt_rand(-40, 40) / 1000));
                $n = max(0, min($n, $left));
                $votes[(string) $candidate->id] = $n;
                $left -= $n;
            }
            $figures = Figures::normalise(['candidates' => $votes, 'rejected' => $rejected, 'total' => $total]);
            $lat = $station->latitude + 0.0002;
            $lng = $station->longitude + 0.0001;
            $distance = $station->distanceTo($lat, $lng);

            $form = ResultForm::create([
                'polling_station_id' => $station->id,
                'agent_id' => $agent->id,
                'photo_path' => $this->formPhoto($campaign, $station, $candidates, $figures, $i),
                'source' => 'station',
                'photo_latitude' => $lat,
                'photo_longitude' => $lng,
                'photo_distance_m' => $distance,
                'photo_taken_at' => now()->setTime(18, 5 + $i * 4),
                'agent_figures' => $figures,
                'checks' => Figures::checks($station, $figures, $distance),
                'status' => ResultForm::STATUS_PENDING,
            ]);

            if ($i >= 7) {
                continue;
            }

            $entered = $figures;
            if ($i === 6) {
                // A transposed digit in the verification room. The photo settles it.
                $first = array_key_first($entered['candidates']);
                $entered['candidates'][$first] = (int) strrev((string) $entered['candidates'][$first]);
            }

            $match = Figures::same($figures, $entered);
            $form->forceFill([
                'verifier_figures' => $entered,
                'verifier_id' => $verifier->id,
                'status' => $match ? ResultForm::STATUS_VERIFIED : ResultForm::STATUS_FLAGGED,
                'flag_reason' => $match ? null : 'The two entries do not match.',
                'verified_at' => $match ? now()->setTime(18, 40 + $i * 5) : null,
            ])->save();

            if (! $match) {
                continue;
            }

            Payout::create([
                'agent_id' => $agent->id,
                'result_form_id' => $form->id,
                'amount' => (int) config('campaign.payouts.amount'),
                'reference' => 'agent-'.$agent->id.'-form-'.$form->id.'-demo',
                'transfer_code' => $i === 5 ? null : 'TRF_demo_'.$form->id,
                'status' => match ($i) {
                    4 => Payout::STATUS_SENT,
                    5 => Payout::STATUS_FAILED,
                    default => Payout::STATUS_PAID,
                },
                'attempts' => 1,
                'failure_reason' => $i === 5 ? 'The M-Pesa number is not registered for this name.' : null,
                'confirmed_at' => $i < 4 ? now()->setTime(18, 45 + $i * 5) : null,
            ]);

            if ($i < 5) {
                $read = $figures;
                if ($i === 4) {
                    $ours = (string) $candidates[0]->id;
                    $read['candidates'][$ours] -= 30;
                    $read['total'] -= 30;
                }
                $readout = new TallyReadout(['polling_station_id' => $station->id, 'agent_id' => $tallyAgent->id, 'figures' => $read]);
                $readout->outcome = app(LiveTally::class)->compare($readout);
                $readout->objection_note = $readout->outcome === TallyReadout::OUTCOME_MISMATCH
                    ? 'Returning officer read 30 fewer votes for Amina than the station form. Objection raised with the form photo.'
                    : null;
                $readout->save();
            }
        }

        foreach ([
            [0, 'late_opening', 'Opened at 6:40am, KIEMS kit arrived late.', true],
            [3, 'agent_denied', 'Our agent was kept out until 7am, letter of appointment shown.', true],
            [7, 'disorder', 'Shouting outside the hall after counting. Police present.', false],
        ] as [$s, $type, $note, $resolved]) {
            Incident::create([
                'agent_id' => $agents[$s]->id,
                'polling_station_id' => $stations[$s]->id,
                'type' => $type,
                'note' => $note,
                'resolved_at' => $resolved ? now() : null,
            ]);
        }
    }

    /**
     * A drawn stand-in for the photo of the result form, so the verification
     * room has something to read. It says SAMPLE on it in large letters.
     *
     * @param  array<int, CampaignCandidate>  $candidates
     */
    private function formPhoto(Campaign $campaign, PollingStation $station, array $candidates, array $figures, int $seed): string
    {
        $w = 720;
        $h = 900;
        $img = imagecreatetruecolor($w, $h);
        $paper = imagecolorallocate($img, 247 - $seed % 4, 245 - $seed % 3, 238);
        $ink = imagecolorallocate($img, 30, 34, 60);
        $line = imagecolorallocate($img, 170, 172, 180);
        $faint = imagecolorallocate($img, 226, 210, 210);
        imagefilledrectangle($img, 0, 0, $w, $h, $paper);

        imagestring($img, 5, 40, 40, 'INDEPENDENT ELECTORAL AND BOUNDARIES COMMISSION', $ink);
        imagestring($img, 5, 40, 64, strtoupper($campaign->formName()).'  MEMBER OF COUNTY ASSEMBLY', $ink);
        imagestring($img, 4, 40, 96, 'Ward: '.$campaign->area_name, $ink);
        imagestring($img, 4, 40, 116, 'Polling station: '.$station->centre.', stream '.$station->stream, $ink);
        imagestring($img, 4, 40, 136, 'Station code: '.$station->code.'   Registered voters: '.$station->registered_voters, $ink);

        $y = 190;
        imageline($img, 40, $y - 10, $w - 40, $y - 10, $line);
        foreach ($candidates as $c) {
            imagestring($img, 5, 50, $y, strtoupper($c->name), $ink);
            imagestring($img, 5, 520, $y, (string) $figures['candidates'][(string) $c->id], $ink);
            $y += 44;
            imageline($img, 40, $y - 14, $w - 40, $y - 14, $line);
        }
        imagestring($img, 5, 50, $y, 'REJECTED BALLOTS', $ink);
        imagestring($img, 5, 520, $y, (string) $figures['rejected'], $ink);
        $y += 44;
        imageline($img, 40, $y - 14, $w - 40, $y - 14, $line);
        imagestring($img, 5, 50, $y, 'TOTAL VOTES CAST', $ink);
        imagestring($img, 5, 520, $y, (string) $figures['total'], $ink);

        imagestring($img, 4, 40, 640, 'Presiding officer: ______________________   Stamp:', $ink);
        imagestring($img, 4, 40, 680, 'Agents present: ____________________________', $ink);
        imageellipse($img, 600, 650, 110, 70, $line);

        // Large faint lettering so nobody mistakes the image for a real form.
        for ($i = 0; $i < 6; $i++) {
            imagestring($img, 5, 160 + $i * 70, 760 + ($i % 2) * 10, 'SAMPLE', $faint);
        }
        imagestring($img, 3, 40, 860, 'Demo image, not an IEBC document.', $ink);

        ob_start();
        imagejpeg($img, null, 85);
        $jpeg = (string) ob_get_clean();
        imagedestroy($img);

        $path = 'forms/sample-'.$station->code.'.jpg';
        Storage::disk(config('civic.photos.disk'))->put($path, $jpeg);

        return $path;
    }
}
