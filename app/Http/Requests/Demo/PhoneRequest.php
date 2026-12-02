<?php

namespace App\Http\Requests\Demo;

use App\Rules\KenyanPhone;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class PhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) config('civic.demo.enabled');
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:20', new KenyanPhone],
            'text' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function phone(): string
    {
        return (string) PhoneNumber::normalise($this->string('phone')->toString());
    }
}
