<?php

namespace App\Campaign;

use App\Models\Campaign;
use App\Models\CampaignConsent;
use App\Models\CampaignGroup;
use App\Models\CampaignIssue;
use App\Services\IdentityHasher;
use Illuminate\Support\Facades\DB;

/**
 * One way in for issues from the website, SMS and USSD, so the three consents
 * are handled the same on every channel. Each consent is separate and none is
 * a condition for raising the issue.
 */
class IssueIntake
{
    public function __construct(
        private readonly ConsentRecorder $consents,
        private readonly IdentityHasher $hasher,
    ) {}

    /**
     * @param  array{category: string, body: string, centre?: ?string, name?: ?string, phone?: ?string, sms_updates?: bool, join_group?: bool, office_follow_up?: bool}  $data
     */
    public function raise(Campaign $campaign, array $data, string $channel): CampaignIssue
    {
        $phone = $data['phone'] ?? null;
        $followUp = $phone !== null && ($data['office_follow_up'] ?? false);
        $group = $phone !== null && ($data['join_group'] ?? false);
        $updates = $phone !== null && ($data['sms_updates'] ?? false);

        return DB::transaction(function () use ($campaign, $data, $channel, $phone, $followUp, $group, $updates) {
            $issue = CampaignIssue::create([
                'campaign_id' => $campaign->id,
                'centre' => $data['centre'] ?? null,
                'category' => $data['category'],
                'body' => trim($data['body']),
                'channel' => $channel,
                // The number is kept only when someone asked to be contacted about this issue.
                'phone' => $followUp || $group ? $phone : null,
                'phone_hash' => $followUp || $group ? $this->hasher->phone($phone) : null,
                'office_follow_up' => $followUp,
                'join_group' => $group,
            ]);

            if ($phone !== null) {
                $this->consents->record($campaign, $phone, CampaignConsent::SCOPE_OFFICE, $followUp ? ConsentRecorder::GRANTED : ConsentRecorder::DECLINED, $channel);
                $this->consents->record($campaign, $phone, CampaignConsent::SCOPE_GROUP, $group ? ConsentRecorder::GRANTED : ConsentRecorder::DECLINED, $channel);

                if ($updates) {
                    $this->consents->startMessages($campaign, $phone, $channel, $data['name'] ?? null, $data['centre'] ?? null);
                }
            }

            if ($group) {
                $this->groupFor($issue)?->increment('members');
            }

            return $issue;
        });
    }

    public function groupFor(CampaignIssue $issue): ?CampaignGroup
    {
        return CampaignGroup::where('campaign_id', $issue->campaign_id)
            ->where('category', $issue->category)
            ->when($issue->centre, fn ($q) => $q->where('centre', $issue->centre))
            ->orderByDesc('members')
            ->first();
    }

    /**
     * SMS and USSD have no category chips, so a few common words decide it.
     */
    public static function guessCategory(string $text): string
    {
        $text = mb_strtolower($text);
        $words = [
            'water' => ['water', 'maji', 'tap', 'borehole'],
            'roads' => ['road', 'barabara', 'pothole', 'murram', 'bridge'],
            'security' => ['security', 'thief', 'wezi', 'mugged', 'police', 'usalama'],
            'health' => ['health', 'hospital', 'dispensary', 'clinic', 'drugs', 'afya'],
            'schools' => ['school', 'shule', 'teacher', 'bursary', 'fees'],
            'sanitation' => ['garbage', 'takataka', 'sewer', 'toilet', 'waste'],
        ];

        foreach ($words as $category => $list) {
            foreach ($list as $word) {
                if (str_contains($text, $word)) {
                    return $category;
                }
            }
        }

        return 'other';
    }
}
