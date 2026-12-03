<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\AvailabilityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Availability extends Model
{
    /** @use HasFactory<AvailabilityFactory> */
    use HasFactory;

    protected $fillable = ['starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('availabilities.starts_at', '>', now())
            ->whereDoesntHave('bookings', fn (Builder $bookings) => $bookings->where('status', '!=', BookingStatus::Cancelled))
            ->whereNotExists(
                Booking::query()->select('bookings.id')->blocking()
                    ->where(fn (Builder $bookings) => $bookings->whereColumn('bookings.learner_id', 'availabilities.tutor_id')
                        ->orWhereColumn('bookings.tutor_id', 'availabilities.tutor_id'))
                    ->whereColumn('bookings.starts_at', '<', 'availabilities.ends_at')
                    ->whereColumn('bookings.ends_at', '>', 'availabilities.starts_at')
            );
    }

    public function scopeForDuration(Builder $query, int $minutes): Builder
    {
        $seconds = $query->getModel()->getConnection()->getDriverName() === 'sqlite'
            ? "(strftime('%s', ends_at) - strftime('%s', starts_at))"
            : 'TIMESTAMPDIFF(SECOND, starts_at, ends_at)';

        return $query->whereRaw($seconds.' = ?', [$minutes * 60]);
    }
}
