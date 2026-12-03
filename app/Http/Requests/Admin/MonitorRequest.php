<?php

namespace App\Http\Requests\Admin;

use App\Enums\AccountRole;
use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Enums\SkillLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MonitorRequest extends FormRequest
{
    public function rules(): array
    {
        $filters = match ($this->route()->getName()) {
            'admin.users.index' => ['filter' => ['nullable', Rule::enum(AccountRole::class)]],
            'admin.offerings.index' => [
                'filter' => ['nullable', Rule::in(['active', 'inactive'])],
                'category' => ['nullable', 'integer', 'exists:skill_categories,id'],
                'level' => ['nullable', Rule::enum(SkillLevel::class)],
            ],
            'admin.bookings.index' => ['filter' => ['nullable', Rule::enum(BookingStatus::class)]] + $this->dateRules(),
            'admin.credits.index' => ['filter' => ['nullable', Rule::enum(CreditMovement::class)]] + $this->dateRules(),
            default => [],
        };

        return ['q' => ['nullable', 'string', 'max:120']] + $filters;
    }

    protected function getRedirectUrl(): string
    {
        return route($this->route()->getName());
    }

    private function dateRules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), ['after_or_equal:from'])],
        ];
    }
}
