<?php

namespace App\Http\Requests\Workspace;

use App\Enums\SkillLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExploreSkillsRequest extends FormRequest
{
    protected $redirectRoute = 'workspace.explore';

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', Rule::exists('skill_categories', 'id')],
            'level' => ['nullable', Rule::enum(SkillLevel::class)],
            'duration' => ['nullable', 'integer', Rule::in(config('timebank.session_durations'))],
            'sort' => ['nullable', Rule::in(['recent', 'title'])],
        ];
    }
}
