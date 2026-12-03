<?php

namespace App\Http\Requests\Workspace;

use App\Services\MemberImages;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'avatar' => [...MemberImages::rules(), 'prohibits:remove_avatar'],
            'remove_avatar' => ['sometimes', 'accepted'],
            'user_id' => ['prohibited'],
            'role' => ['prohibited'],
        ];
    }
}
