<?php

namespace App\Http\Requests\CampaignSite;

use App\Rules\KenyanPhone;
use App\Rules\Turnstile;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:20', new KenyanPhone],
            'centre' => ['required', Rule::in($this->route('campaign')->centres())],
            'volunteer' => ['boolean'],
            'sms_updates' => ['boolean'],
            'cf-turnstile-response' => [new Turnstile],
        ];
    }

    public function phone(): string
    {
        return (string) PhoneNumber::normalise($this->string('phone')->toString());
    }
}
