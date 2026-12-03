<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionMaterial extends Model
{
    protected $guarded = ['*'];

    protected $hidden = ['storage_path'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function learningSession(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function readableSize(): string
    {
        return match (true) {
            $this->size_bytes >= 1024 * 1024 => number_format($this->size_bytes / (1024 * 1024), 1).' MiB',
            $this->size_bytes >= 1024 => number_format($this->size_bytes / 1024, 1).' KiB',
            default => $this->size_bytes.' B',
        };
    }
}
