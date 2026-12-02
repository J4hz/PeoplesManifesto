<?php

namespace App\Http\Requests\Agent;

use App\Rules\KenyanPhone;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class AgentPhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['phone' => ['required', 'string', 'max:20', new KenyanPhone]];
    }

    public function phone(): string
    {
        return (string) PhoneNumber::normalise($this->string('phone')->toString());
    }
}
