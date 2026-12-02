<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    use Positioned;

    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    public function rules(): array
    {
        return $this->positionRules();
    }
}
