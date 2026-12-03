<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class SaveAvailabilityRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'skill_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'tutor_id' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return ['skill_id' => 'skill', 'starts_at' => 'start time', 'ends_at' => 'end time'];
    }
}
