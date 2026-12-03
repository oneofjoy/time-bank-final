<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (blank($this->input('slug')) && is_string($this->input('name'))) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        $name = Rule::unique('skill_categories', 'name');
        $slug = Rule::unique('skill_categories', 'slug');
        if ($this->route('category')) {
            $name->ignore($this->route('category'));
            $slug->ignore($this->route('category'));
        }

        return [
            'name' => ['required', 'string', 'max:100', $name],
            'slug' => ['required', 'string', 'max:120', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug],
        ];
    }
}
