<?php

namespace App\Http\Requests\CampaignBackend;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('campaign') ?? false;
    }

    public function rules(): array
    {
        return [
            'audience' => ['required', Rule::in(array_merge(['all'], $this->user()->campaign->centres()))],
            // Leaves room for the STOP line in one 160 character SMS.
            'body' => ['required', 'string', 'min:10', 'max:120'],
        ];
    }

    /**
     * Every message ends with how to stop, so nobody has to ask.
     */
    public function bodyWithStop(string $shortcode): string
    {
        $body = trim($this->string('body')->toString());

        return str_contains(mb_strtoupper($body), 'STOP') ? $body : $body.' Text STOP to '.$shortcode.' to stop.';
    }
}
