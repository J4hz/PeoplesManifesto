<?php

namespace App\Campaign;

use App\Models\Campaign;
use App\Models\CampaignConsent;
use App\Models\CampaignIssue;
use App\Models\CampaignSmsState;
use App\Services\IdentityHasher;

/**
 * Texts to the campaign short code. STOP and JOIN work at any point. Any other
 * text is an issue, followed by two questions, one per consent.
 */
class SmsConversation
{
    public function __construct(
        private readonly IssueIntake $intake,
        private readonly ConsentRecorder $consents,
        private readonly IdentityHasher $hasher,
    ) {}

    public function handle(Campaign $campaign, string $phone, string $text): ?string
    {
        $text = trim($text);
        $word = mb_strtoupper(strtok($text, " \n") ?: '');
        $state = CampaignSmsState::firstOrNew(['campaign_id' => $campaign->id, 'phone_hash' => $this->hasher->phone($phone)]);

        if (in_array($word, ['STOP', 'ACHA'], true)) {
            $this->consents->stopMessages($campaign, $phone, 'sms');
            $state->exists && $state->delete();

            return 'You will not get any more SMS from the '.$campaign->candidate_name.' campaign.';
        }

        if (in_array($word, ['JOIN', 'JIUNGE'], true)) {
            $name = trim(mb_substr($text, mb_strlen($word)));
            $this->consents->person($campaign, $phone, 'sms', $name !== '' ? mb_substr($name, 0, 60) : null);
            $this->save($state, 'ask_updates', null);

            return 'Karibu. You are on the '.$campaign->candidate_name.' campaign list. Reply 1 to get campaign news by SMS, about two a week, or 2 for no messages.';
        }

        if ($state->exists && in_array($text, ['1', '2'], true)) {
            return $this->answer($campaign, $phone, $state, $text === '1');
        }

        if ($text === '') {
            return 'Text your issue to '.$campaign->sms_shortcode.', for example: No water in our area for a week. Text JOIN to join the campaign.';
        }

        // A keyword at the start, like the candidate's name, is how most people are told to text.
        $body = $word === mb_strtoupper($campaign->sms_keyword) ? trim(mb_substr($text, mb_strlen($word))) : $text;
        $issue = $this->intake->raise($campaign, [
            'category' => IssueIntake::guessCategory($body),
            'body' => mb_substr($body !== '' ? $body : $text, 0, 500),
        ], 'sms');
        $this->save($state, 'ask_office', $issue->id);

        return 'Thank you, your issue is recorded. If '.$campaign->candidate_name.' wins, can her office contact you on this number about it? Reply 1 for yes, 2 for no.';
    }

    private function answer(Campaign $campaign, string $phone, CampaignSmsState $state, bool $yes): string
    {
        $issue = $state->campaign_issue_id ? CampaignIssue::find($state->campaign_issue_id) : null;

        switch ($state->state) {
            case 'ask_office':
                $this->consents->record($campaign, $phone, CampaignConsent::SCOPE_OFFICE, $yes ? ConsentRecorder::GRANTED : ConsentRecorder::DECLINED, 'sms');
                $issue?->forceFill(['office_follow_up' => $yes])->save();
                $this->keepNumber($issue, $phone);
                $this->save($state, 'ask_group', $issue?->id);

                return 'Would you like to join a WhatsApp group of residents on this issue? Reply 1 for yes, 2 for no.';

            case 'ask_group':
                $this->consents->record($campaign, $phone, CampaignConsent::SCOPE_GROUP, $yes ? ConsentRecorder::GRANTED : ConsentRecorder::DECLINED, 'sms');
                $issue?->forceFill(['join_group' => $yes])->save();
                $this->keepNumber($issue, $phone);
                $state->delete();

                if ($yes && $issue && ($group = $this->intake->groupFor($issue))) {
                    $group->increment('members');

                    return 'Join the group here: '.$group->invite_url.' The group is moderated by the campaign. Text STOP at any time.';
                }

                return 'Thank you. Text STOP at any time and we will not message you again.';

            case 'ask_updates':
                $yes
                    ? $this->consents->startMessages($campaign, $phone, 'sms')
                    : $this->consents->record($campaign, $phone, CampaignConsent::SCOPE_SMS_UPDATES, ConsentRecorder::DECLINED, 'sms');
                $state->delete();

                return $yes ? 'You will get campaign news by SMS. Text STOP at any time.' : 'No problem, we will not send you campaign news.';
        }

        $state->delete();

        return 'Text your issue to '.$campaign->sms_shortcode.' or JOIN to join the campaign.';
    }

    private function keepNumber(?CampaignIssue $issue, string $phone): void
    {
        if ($issue && ($issue->office_follow_up || $issue->join_group) && $issue->phone === null) {
            $issue->forceFill(['phone' => $phone, 'phone_hash' => $this->hasher->phone($phone)])->save();
        }
    }

    private function save(CampaignSmsState $state, string $value, ?int $issueId): void
    {
        $state->fill(['state' => $value, 'campaign_issue_id' => $issueId])->save();
    }
}
