<?php

namespace App\Campaign;

use App\Jobs\SendSms;
use App\Models\Campaign;

/**
 * Africa's Talking sends the whole path of answers on every request, joined
 * with "*", so the menu needs no session storage. A reply starting "CON" keeps
 * the session open, "END" closes it.
 */
class UssdMenu
{
    private const TOPICS = ['water', 'roads', 'security', 'health', 'schools', 'other'];

    public function __construct(
        private readonly IssueIntake $intake,
        private readonly ConsentRecorder $consents,
    ) {}

    public function handle(Campaign $campaign, string $phone, string $text): string
    {
        $path = $text === '' ? [] : explode('*', $text);
        $centres = $campaign->centres();

        return match ($path[0] ?? null) {
            null => $this->con($campaign->candidate_name.', '.config('campaign.offices.'.$campaign->office_type.'.short').' '.$campaign->area_name."\n1. Raise an issue\n2. Join the campaign\n3. Get SMS updates\n4. Stop SMS updates"),
            '1' => $this->issue($campaign, $phone, array_slice($path, 1), $centres),
            '2' => $this->join($campaign, $phone, array_slice($path, 1), $centres),
            '3' => $this->updates($campaign, $phone),
            '4' => $this->stop($campaign, $phone),
            default => $this->invalid($campaign),
        };
    }

    /**
     * @param  list<string>  $answers
     * @param  list<string>  $centres
     */
    private function issue(Campaign $campaign, string $phone, array $answers, array $centres): string
    {
        $count = count($answers);

        if ($count === 0) {
            return $this->con("What is it about?\n1. Water\n2. Roads\n3. Security\n4. Health\n5. Schools\n6. Something else");
        }

        $topic = self::TOPICS[(int) $answers[0] - 1] ?? null;
        if ($topic === null) {
            return $this->invalid($campaign);
        }

        if ($count === 1) {
            return $this->con("Where are you?\n".$this->numbered($centres));
        }

        $centre = $centres[(int) $answers[1] - 1] ?? null;
        if ($centre === null) {
            return $this->invalid($campaign);
        }

        if ($count === 2) {
            return $this->con('Describe the problem in a few words');
        }

        $body = trim($answers[2]);
        if ($body === '') {
            return $this->end('The description was empty. Dial '.$campaign->ussd_code.' to start again.');
        }

        if ($count === 3) {
            return $this->con("If Amina wins, can her office contact you on this number about this issue?\n1. Yes\n2. No");
        }

        if ($count === 4) {
            return $this->con("Join a WhatsApp group of residents on this issue?\n1. Yes\n2. No");
        }

        $issue = $this->intake->raise($campaign, [
            'category' => $topic,
            'centre' => $centre,
            'body' => mb_substr($body, 0, 500),
            'phone' => $phone,
            'office_follow_up' => $answers[3] === '1',
            'join_group' => $answers[4] === '1',
        ], 'ussd');

        // A USSD screen cannot hold a link, so it follows by SMS.
        $group = '';
        if ($issue->join_group && ($found = $this->intake->groupFor($issue))) {
            SendSms::dispatch($phone, 'Join the '.$campaign->candidate_name.' residents group on this issue: '.$found->invite_url.' Text STOP to '.$campaign->sms_shortcode.' at any time.');
            $group = ' We will text you the group link.';
        }

        return $this->end('Thank you. Your issue is recorded.'.$group.' Text STOP to '.$campaign->sms_shortcode.' at any time.');
    }

    /**
     * @param  list<string>  $answers
     * @param  list<string>  $centres
     */
    private function join(Campaign $campaign, string $phone, array $answers, array $centres): string
    {
        $count = count($answers);

        if ($count === 0) {
            return $this->con('Your first name');
        }

        if ($count === 1) {
            return $this->con("Where are you?\n".$this->numbered($centres));
        }

        $centre = $centres[(int) $answers[1] - 1] ?? null;
        if ($centre === null) {
            return $this->invalid($campaign);
        }

        if ($count === 2) {
            return $this->con("Get campaign news by SMS? About two messages a week.\n1. Yes\n2. No");
        }

        $name = mb_substr(trim($answers[0]), 0, 60);
        if ($answers[2] === '1') {
            $this->consents->startMessages($campaign, $phone, 'ussd', $name, $centre);
        } else {
            $this->consents->person($campaign, $phone, 'ussd', $name, $centre);
        }

        return $this->end('Karibu '.$name.'. You are on the campaign list. A volunteer in '.$centre.' may call you.');
    }

    private function updates(Campaign $campaign, string $phone): string
    {
        $this->consents->startMessages($campaign, $phone, 'ussd');

        return $this->end('You will get campaign news by SMS. Text STOP to '.$campaign->sms_shortcode.' at any time.');
    }

    private function stop(Campaign $campaign, string $phone): string
    {
        $this->consents->stopMessages($campaign, $phone, 'ussd');

        return $this->end('Done. You will not get any more campaign SMS.');
    }

    private function invalid(Campaign $campaign): string
    {
        return $this->end('That choice is not on the menu. Dial '.$campaign->ussd_code.' to start again.');
    }

    /**
     * @param  list<string>  $items
     */
    private function numbered(array $items): string
    {
        return collect($items)->map(fn ($item, $i) => ($i + 1).'. '.$item)->implode("\n");
    }

    private function con(string $text): string
    {
        return 'CON '.$text;
    }

    private function end(string $text): string
    {
        return 'END '.$text;
    }
}
