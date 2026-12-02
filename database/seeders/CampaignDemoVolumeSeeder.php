<?php

namespace Database\Seeders;

use App\Actions\CreateSubmission;
use App\Campaign\ConsentRecorder;
use App\Campaign\IssueIntake;
use App\Models\Campaign;
use App\Models\Citizen;
use App\Models\IssueCluster;
use App\Models\Submission;
use App\Services\ClusterRanker;
use App\Services\IdentityHasher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Enough sample issues and supporters for the campaign site to look like a
 * ward a few months into a campaign. Safe to run twice: it stops once the
 * sample campaign already has this many issues.
 */
class CampaignDemoVolumeSeeder extends Seeder
{
    // Topic weights per centre, so each area has its own top concern.
    private const MIX = [
        'Bondeni Secondary School' => ['water' => 14, 'roads' => 4, 'schools' => 5, 'security' => 3, 'health' => 2, 'sanitation' => 3],
        'Kijani Primary School' => ['security' => 11, 'water' => 6, 'health' => 6, 'markets' => 2, 'roads' => 4, 'electricity' => 3],
        'Mlimani Primary School' => ['water' => 16, 'sanitation' => 7, 'roads' => 6, 'schools' => 3, 'security' => 3],
        'Mto Mweupe Social Hall' => ['health' => 9, 'security' => 6, 'water' => 5, 'roads' => 3, 'environment' => 3],
        'Soko Mpya Primary School' => ['roads' => 13, 'markets' => 9, 'water' => 5, 'sanitation' => 4, 'electricity' => 3],
    ];

    private const TEXT = [
        'water' => ['No water in the taps since Monday.', 'Maji haitoki, tunanunua mkokoteni.', 'The water point near the stage is broken.', 'Rationing schedule is never followed.'],
        'roads' => ['The road floods every time it rains.', 'Barabara ina mashimo makubwa.', 'Matatus refuse to come in when it rains.', 'No drainage, the road turns to mud.'],
        'security' => ['People are mugged at the footbridge at night.', 'No street lights on our road.', 'Wezi wanavunja nyumba usiku.', 'No police patrols after 9pm.'],
        'health' => ['The dispensary has no drugs.', 'Dispensary closes at 4pm.', 'Hakuna dawa kwa zahanati.', 'Long queues at the clinic every morning.'],
        'schools' => ['Bursary list was never published.', 'Classrooms are overcrowded.', 'The school has no water for the children.'],
        'sanitation' => ['Garbage not collected for weeks.', 'Takataka zimejaa kando ya barabara.', 'Blocked drains near the shops.'],
        'markets' => ['The market has no toilets.', 'No lights at the market after 6pm.', 'Traders pay cess but nothing is fixed.'],
        'electricity' => ['Transformer has been down for a week.', 'Frequent blackouts on our street.'],
        'environment' => ['Trees cut along the river.', 'River smells, waste dumped upstream.'],
    ];

    public function run(): void
    {
        // Reports must be sorted and grouped now, not left for a queue worker.
        config(['queue.default' => 'sync']);

        $campaign = Campaign::where('slug', 'amina-wekesa')->first();
        if ($campaign === null || $campaign->issues()->count() >= 120) {
            return;
        }

        mt_srand(2028);
        $intake = app(IssueIntake::class);
        $consents = app(ConsentRecorder::class);

        foreach (self::MIX as $centre => $topics) {
            foreach ($topics as $category => $count) {
                for ($i = 0; $i < $count; $i++) {
                    $lines = self::TEXT[$category];
                    Carbon::setTestNow(now()->subDays(mt_rand(1, 110))->setTime(mt_rand(7, 20), mt_rand(0, 59)));
                    $intake->raise($campaign, [
                        'category' => $category,
                        'centre' => $centre,
                        'body' => $lines[$i % count($lines)],
                    ], ['web', 'sms', 'ussd'][mt_rand(0, 2)]);
                    Carbon::setTestNow();
                }
            }
        }

        $centres = array_keys(self::MIX);
        for ($i = 1; $i <= 180; $i++) {
            $consents->person($campaign, '+254700001'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), ['web', 'sms', 'ussd'][$i % 3], null, $centres[$i % 5]);
        }

        $this->officeReports($campaign);
    }

    /**
     * Reports residents send to the office after the win, worded alike so they
     * group into a handful of issues with many residents each.
     */
    private function officeReports(Campaign $campaign): void
    {
        $ward = $campaign->ward;
        if ($ward === null || Submission::where('ward_id', $ward->id)->count() >= 40) {
            return;
        }

        $reports = [
            ['water', 'urgent', 'No water in Mlimani for two weeks, the taps are dry.', 14],
            ['security', 'serious', 'No street lights at the footbridge, people are mugged at night.', 9],
            ['roads', 'serious', 'The road from Soko Mpya to the school floods every time it rains.', 8],
            ['sanitation', 'annoying', 'Garbage has not been collected near the stage for a month.', 6],
            ['markets', 'serious', 'Soko Mpya market has no toilets and no lights after 6pm.', 5],
            ['electricity', 'serious', 'Transformer at Bondeni has been down for a week.', 4],
        ];

        $create = app(CreateSubmission::class);
        $hasher = app(IdentityHasher::class);
        $n = 0;

        foreach ($reports as [$category, $severity, $body, $count]) {
            for ($i = 0; $i < $count; $i++) {
                $n++;
                $phone = '+254700002'.str_pad((string) $n, 3, '0', STR_PAD_LEFT);
                $citizen = Citizen::firstOrNew(['phone_hash' => $hasher->phone($phone)]);
                $citizen->forceFill(['phone' => $phone, 'ward_id' => $ward->id, 'locale' => 'en', 'verified_at' => now(), 'created_at' => now()->subDays(60 + $n)])->save();

                Carbon::setTestNow(now()->subDays(mt_rand(1, 30))->setTime(mt_rand(7, 20), mt_rand(0, 59)));
                $create->handle($citizen, ['body' => $body, 'category' => $category, 'severity' => $severity], null, $n % 3 === 0 ? 'sms' : 'app');
                Carbon::setTestNow();
            }
        }

        $ranker = app(ClusterRanker::class);
        IssueCluster::where('ward_id', $ward->id)->get()->each(fn (IssueCluster $cluster) => $ranker->recalculate($cluster));
    }
}
