<?php

namespace App\Http\Requests\Workspace;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SessionListRequest extends FormRequest
{
    public function rules(): array
    {
        return ['status' => ['nullable', Rule::enum(BookingStatus::class)]];
    }

    protected function getRedirectUrl(): string
    {
        return route($this->route()->getName());
    }
}
