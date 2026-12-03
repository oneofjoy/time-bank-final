<?php

namespace App\Http\Requests\Workspace;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    protected $errorBag = 'password';

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:72'],
            'password' => [
                'bail', 'required', 'string', 'confirmed', 'different:current_password', Password::min(12), 'max:72',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('The password must be no longer than 72 bytes.');
                    }
                },
            ],
            'password_confirmation' => ['required', 'string'],
            'role' => ['prohibited'],
            'user_id' => ['prohibited'],
        ];
    }
}
