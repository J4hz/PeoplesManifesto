<?php

namespace App\Http\Requests\CampaignBackend;

use Illuminate\Foundation\Http\FormRequest;

class HandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('campaign') ?? false;
    }

    public function rules(): array
    {
        return ['confirm' => ['accepted']];
    }

    public function messages(): array
    {
        return ['confirm.accepted' => 'Tick the box to confirm the candidate has been sworn in.'];
    }
}
