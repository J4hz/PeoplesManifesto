<?php

namespace App\Campaign;

use App\Actions\CreateSubmission;
use App\Models\Campaign;
use App\Models\CampaignIssue;
use App\Models\Citizen;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\IdentityHasher;
use RuntimeException;

/**
 * After the win, issues whose raisers said yes to an office follow-up become
 * reports in the office's ward, owned by the resident's own account. Nothing
 * else crosses over: supporters, groups, agents and forms stay with the
 * campaign and are deleted after the petition period.
 */
class Handover
{
    public function __construct(
        private readonly CreateSubmission $create,
        private readonly IdentityHasher $hasher,
        private readonly AuditLogger $audit,
    ) {}

    public function run(Campaign $campaign, User $manager): int
    {
        if ($campaign->ward_id === null) {
            throw new RuntimeException('Link the campaign to its ward before handing over.');
        }

        $carried = 0;

        $campaign->issues()
            ->where('office_follow_up', true)
            ->whereNull('carried_at')
            ->whereNotNull('phone')
            ->orderBy('id')
            ->each(function (CampaignIssue $issue) use ($campaign, &$carried) {
                $citizen = Citizen::firstOrNew(['phone_hash' => $this->hasher->phone($issue->phone)]);
                if (! $citizen->exists) {
                    // Not verified yet: the resident confirms the number by SMS code the first time they sign in.
                    $citizen->forceFill(['phone' => $issue->phone, 'ward_id' => $campaign->ward_id, 'locale' => 'en'])->save();
                }

                $submission = $this->create->handle($citizen, [
                    'body' => $issue->body,
                    'category' => $issue->category,
                    'severity' => null,
                ], null, 'campaign');

                $issue->forceFill(['submission_id' => $submission->id, 'carried_at' => now()])->save();
                $carried++;
            });

        $campaign->forceFill(['handed_over_at' => now()])->save();
        $this->audit->record('campaign.handover', $campaign, null, ['carried' => $carried], $manager);

        return $carried;
    }
}
