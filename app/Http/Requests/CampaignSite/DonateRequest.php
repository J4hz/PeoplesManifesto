<?php

namespace App\Http\Requests\CampaignSite;

use App\Rules\KenyanPhone;
use App\Rules\Turnstile;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class DonateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:10', 'max:150000'],
            'phone' => ['required', 'string', 'max:20', new KenyanPhone],
            'cf-turnstile-response' => [new Turnstile],
        ];
    }

    public function phone(): string
    {
        return (string) PhoneNumber::normalise($this->string('phone')->toString());
    }
}
