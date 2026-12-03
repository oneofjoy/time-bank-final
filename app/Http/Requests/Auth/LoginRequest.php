<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $input = $this->only(['identifier', 'password']);
        if (is_string($input['identifier'] ?? null)) {
            $input['identifier'] = Str::lower(trim($input['identifier']));
        }

        $this->replace($input);
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }

    public function attributes(): array
    {
        return ['identifier' => 'email or username'];
    }
}
