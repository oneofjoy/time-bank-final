<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'skill_id' => ['required', 'integer', 'min:1'],
            'availability_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
