<?php

namespace App\Http\Requests\Workspace;

use App\Models\LearningSession;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class MeetingLinkRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'meeting_url' => ['bail', 'present', 'nullable', 'string', 'max:2048', function (string $field, string $url, Closure $fail): void {
                if (! LearningSession::isSafeMeetingUrl($url)) {
                    $fail('Enter an HTTP or HTTPS meeting link without embedded credentials.');
                }
            }],
        ];
    }
}
