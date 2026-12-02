<?php

namespace App\Http\Requests\CampaignSite;

use App\Rules\KenyanPhone;
use App\Rules\Turnstile;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RaiseIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $anyConsent = $this->boolean('office_follow_up') || $this->boolean('join_group') || $this->boolean('sms_updates');

        return [
            'category' => ['required', Rule::in(config('civic.categories'))],
            'centre' => ['nullable', Rule::in($this->route('campaign')->centres())],
            'body' => ['required', 'string', 'min:10', 'max:1000'],
            // A number is only needed when the person asked to be contacted.
            'phone' => [$anyConsent ? 'required' : 'nullable', 'string', 'max:20', new KenyanPhone],
            'office_follow_up' => ['boolean'],
            'join_group' => ['boolean'],
            'sms_updates' => ['boolean'],
            'cf-turnstile-response' => [new Turnstile],
        ];
    }

    public function messages(): array
    {
        return ['phone.required' => 'Add your phone number, or untick the boxes that need it.'];
    }

    /**
     * @return array<string, mixed>
     */
    public function issue(): array
    {
        return [
            'category' => $this->string('category')->toString(),
            'centre' => $this->input('centre') ?: null,
            'body' => $this->string('body')->toString(),
            'phone' => $this->filled('phone') ? PhoneNumber::normalise($this->string('phone')->toString()) : null,
            'office_follow_up' => $this->boolean('office_follow_up'),
            'join_group' => $this->boolean('join_group'),
            'sms_updates' => $this->boolean('sms_updates'),
        ];
    }
}
