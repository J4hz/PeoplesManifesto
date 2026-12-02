<?php

namespace App\Http\Requests\Webhooks;

use Illuminate\Foundation\Http\FormRequest;

class UssdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return InboundSmsRequest::fromAfricasTalking($this);
    }

    public function rules(): array
    {
        return [
            'sessionId' => ['required', 'string', 'max:100'],
            'serviceCode' => ['required', 'string', 'max:30'],
            'phoneNumber' => ['required', 'string', 'max:20'],
            'text' => ['nullable', 'string', 'max:500'],
        ];
    }
}
