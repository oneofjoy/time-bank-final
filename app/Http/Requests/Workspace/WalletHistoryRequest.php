<?php

namespace App\Http\Requests\Workspace;

use App\Enums\CreditMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WalletHistoryRequest extends FormRequest
{
    protected $redirectRoute = 'workspace.wallet';

    public function rules(): array
    {
        return ['type' => ['nullable', Rule::enum(CreditMovement::class)]];
    }
}
