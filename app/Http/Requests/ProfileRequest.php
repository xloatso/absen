<?php

namespace App\Http\Requests;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->user())],
            'phone' => ['nullable', 'string', 'regex:/^628[0-9]{7,12}$/'],
            'current_password' => [Rule::requiredIf($this->input('email') !== $this->user()->email), 'nullable', 'current_password'],
            'whatsapp_enabled' => ['required', 'boolean'],
        ];
    }
}
