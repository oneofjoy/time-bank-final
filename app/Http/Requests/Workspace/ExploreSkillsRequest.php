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
            'duration' => ['nullable', 'integer', 'between:'.config('timebank.min_session_minutes').','.config('timebank.max_session_minutes')],
            'sort' => ['nullable', Rule::in(['recent', 'title'])],
        ];
    }
}
