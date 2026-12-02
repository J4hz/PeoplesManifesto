<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Campaign extends Model
{
    protected $fillable = [
        'ward_id', 'slug', 'candidate_name', 'office_type', 'area_name', 'tagline', 'about', 'agenda',
        'sms_shortcode', 'sms_keyword', 'ussd_code', 'election_on', 'handed_over_at',
    ];

    protected function casts(): array
    {
        return ['election_on' => 'date', 'handed_over_at' => 'datetime', 'agenda' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(CampaignCandidate::class)->orderBy('position');
    }

    public function stations(): HasMany
    {
        return $this->hasMany(PollingStation::class)->orderBy('centre')->orderBy('stream');
    }

    public function people(): HasMany
    {
        return $this->hasMany(CampaignPerson::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(CampaignIssue::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(CampaignConsent::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(CampaignGroup::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CampaignMessage::class);
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function forms(): HasManyThrough
    {
        return $this->hasManyThrough(ResultForm::class, PollingStation::class);
    }

    public function officeLabel(): string
    {
        return config('campaign.offices.'.$this->office_type.'.title', 'Candidate');
    }

    public function formName(): string
    {
        return config('campaign.offices.'.$this->office_type.'.form', 'Form 36A');
    }

    /**
     * Centres in the order they appear on forms and drop-downs.
     *
     * @return array<int, string>
     */
    public function centres(): array
    {
        return $this->stations()->pluck('centre')->unique()->values()->all();
    }
}
