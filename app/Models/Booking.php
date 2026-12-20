<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $guarded = ['*'];

    protected $attributes = ['status' => 'scheduled'];

    protected $hidden = ['active_availability_id'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'duration_minutes' => 'integer',
        ];
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    public static function blockingStatuses(): array
    {
        return [BookingStatus::Scheduled, BookingStatus::InProgress, BookingStatus::AwaitingConfirmation];
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', self::blockingStatuses());
    }

    public function scopeForMembers(Builder $query, array $memberIds): Builder
    {
        return $query->where(fn (Builder $participants) => $participants->whereIn('learner_id', $memberIds)
            ->orWhereIn('tutor_id', $memberIds));
    }

    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->where('ends_at', '>', $start)
            ->where(fn (Builder $overlap) => $overlap->where('starts_at', '<', $end)
                ->orWhere(fn (Builder $early) => $early->where('status', BookingStatus::InProgress)
                    ->whereHas('learningSession', fn (Builder $session) => $session->where('started_at', '<', $end))));
    }

    public function isCancellable(?CarbonInterface $at = null): bool
    {
        return $this->status === BookingStatus::Scheduled && $this->starts_at->gt($at ?? now());
    }

    public function billedMinutes(): ?int
    {
        $session = $this->learningSession;
        if ($this->status === BookingStatus::Completed) {
            return $session?->billed_minutes ?? $this->duration_minutes;
        }

        return $session?->billed_minutes ?? $session?->billableMinutes($this);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function skillOffering(): BelongsTo
    {
        return $this->belongsTo(SkillOffering::class);
    }

    public function availability(): BelongsTo
    {
        return $this->belongsTo(Availability::class);
    }

    public function learningSession(): HasOne
    {
        return $this->hasOne(LearningSession::class);
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }
}
