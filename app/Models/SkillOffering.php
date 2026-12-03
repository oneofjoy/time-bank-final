<?php

namespace App\Models;

use App\Enums\SkillLevel;
use Database\Factories\SkillOfferingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkillOffering extends Model
{
    /** @use HasFactory<SkillOfferingFactory> */
    use HasFactory;

    protected $fillable = [
        'skill_category_id',
        'title',
        'description',
        'level',
        'duration_minutes',
        'is_active',
        'cover_image_path',
    ];

    protected function casts(): array
    {
        return [
            'level' => SkillLevel::class,
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SkillCategory::class, 'skill_category_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
