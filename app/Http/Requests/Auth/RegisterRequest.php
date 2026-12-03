<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $input = $this->only(['name', 'username', 'email', 'password', 'password_confirmation']);
        foreach (['username', 'email'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = Str::lower(trim($input[$field]));
            }
        }

        $this->replace($input);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['bail', 'required', 'string', 'regex:/\A[a-z0-9_]{3,30}\z/', 'unique:users,username'],
            'email' => ['bail', 'required', 'string', 'max:255', 'email', 'unique:users,email'],
            'password' => [
                'bail', 'required', 'string', 'confirmed', Password::min(12), 'max:72',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('The password must be no longer than 72 bytes.');
                    }
                },
            ],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return ['username.regex' => 'Use 3–30 letters, numbers, or underscores for your username.'];
    }
}
