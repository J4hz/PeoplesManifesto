<?php

namespace App\Campaign;

use App\Models\Campaign;
use App\Models\CampaignConsent;
use App\Models\CampaignPerson;
use App\Services\IdentityHasher;

/**
 * Every yes, no and withdrawal goes through here so the consent log is complete.
 */
class ConsentRecorder
{
    public const GRANTED = 'granted';

    public const DECLINED = 'declined';

    public const WITHDRAWN = 'withdrawn';

    public function __construct(private readonly IdentityHasher $hasher) {}

    public function record(Campaign $campaign, string $phone, string $scope, string $status, string $channel): void
    {
        CampaignConsent::create([
            'campaign_id' => $campaign->id,
            'phone_hash' => $this->hasher->phone($phone),
            'scope' => $scope,
            'channel' => $channel,
            'wording_version' => config('campaign.consent_version'),
            'status' => $status,
            'created_at' => now(),
        ]);
    }

    public function stopMessages(Campaign $campaign, string $phone, string $channel): void
    {
        CampaignPerson::where('campaign_id', $campaign->id)
            ->where('phone_hash', $this->hasher->phone($phone))
            ->update(['sms_updates' => false]);

        $this->record($campaign, $phone, CampaignConsent::SCOPE_SMS_UPDATES, self::WITHDRAWN, $channel);
    }

    public function startMessages(Campaign $campaign, string $phone, string $channel, ?string $name = null, ?string $centre = null): CampaignPerson
    {
        $person = $this->person($campaign, $phone, $channel, $name, $centre);
        $person->forceFill(['sms_updates' => true])->save();
        $this->record($campaign, $phone, CampaignConsent::SCOPE_SMS_UPDATES, self::GRANTED, $channel);

        return $person;
    }

    public function person(Campaign $campaign, string $phone, string $channel, ?string $name = null, ?string $centre = null, string $role = CampaignPerson::ROLE_SUPPORTER): CampaignPerson
    {
        $person = CampaignPerson::firstOrNew([
            'campaign_id' => $campaign->id,
            'phone_hash' => $this->hasher->phone($phone),
        ]);

        $person->fill([
            'phone' => $phone,
            'name' => $name ?? $person->name,
            'centre' => $centre ?? $person->centre,
            'channel' => $person->channel ?? $channel,
            // A volunteer who later texts JOIN stays a volunteer.
            'role' => $person->role === CampaignPerson::ROLE_VOLUNTEER ? CampaignPerson::ROLE_VOLUNTEER : $role,
        ])->save();

        return $person;
    }
}
