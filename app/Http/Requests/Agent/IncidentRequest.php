<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(config('campaign.incident_types')))],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
