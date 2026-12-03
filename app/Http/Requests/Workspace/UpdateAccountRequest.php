<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    protected $errorBag = 'account';

    protected function prepareForValidation(): void
    {
        foreach (['username', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Str::lower(trim($this->input($field)))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['bail', 'required', 'string', 'regex:/\A[a-z0-9_]{3,30}\z/', Rule::unique('users')->ignore($this->user())],
            'email' => ['bail', 'required', 'string', 'max:255', 'email', Rule::unique('users')->ignore($this->user())],
            'current_password' => ['nullable', 'string', 'max:72'],
            'role' => ['prohibited'],
            'user_id' => ['prohibited'],
            'password' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['username.regex' => 'Use 3–30 letters, numbers, or underscores for your username.'];
    }
}
