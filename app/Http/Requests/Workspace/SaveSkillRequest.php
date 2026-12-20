<?php

namespace App\Http\Requests\Workspace;

use App\Enums\SkillLevel;
use App\Services\MemberImages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSkillRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'skill_category_id' => ['required', 'integer', Rule::exists('skill_categories', 'id')],
            'level' => ['required', Rule::enum(SkillLevel::class)],
            'duration_minutes' => ['required', 'integer', 'between:'.config('timebank.min_session_minutes').','.config('timebank.max_session_minutes')],
            'is_active' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'boolean'],
            'cover' => [...MemberImages::rules(), 'prohibits:remove_cover'],
            'remove_cover' => ['sometimes', 'accepted'],
            'tutor_id' => ['prohibited'],
            'cover_image_path' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return ['skill_category_id' => 'category', 'duration_minutes' => 'session duration', 'cover' => 'cover image'];
    }
}
