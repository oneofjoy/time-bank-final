<?php

namespace App\Http\Requests\Workspace;

use App\Rules\SessionMaterialContent;
use Illuminate\Foundation\Http\FormRequest;

class SaveSessionMaterialRequest extends FormRequest
{
    protected $errorBag = 'materials';

    public function rules(): array
    {
        return [
            'material_file' => ['bail', 'required', 'file', 'max:'.intdiv(config('timebank.materials.max_size_bytes'), 1024), new SessionMaterialContent],
        ];
    }

    public function attributes(): array
    {
        return ['material_file' => 'learning material'];
    }

    protected function getRedirectUrl(): string
    {
        return route('workspace.bookings.show', $this->route('booking')).'#learning-materials';
    }
}
