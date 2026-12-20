<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\LearningSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningSession extends Model
{
    /** @use HasFactory<LearningSessionFactory> */
    use HasFactory;

    protected $guarded = ['*'];

    protected $hidden = ['meeting_url'];

    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
            'billed_minutes' => 'integer',
            'learner_rating' => 'integer',
        ];
    }

    public function elapsedMinutes(?CarbonInterface $end = null, ?CarbonInterface $earliestStart = null): ?int
    {
        $end ??= $this->ended_at;
        if (! $this->started_at || ! $end) {
            return null;
        }

        $start = $earliestStart && $this->started_at->lt($earliestStart) ? $earliestStart : $this->started_at;

        return intdiv(max(0, $end->getTimestamp() - $start->getTimestamp()), 60);
    }

    public function billableMinutes(Booking $booking, ?CarbonInterface $end = null): ?int
    {
        $minutes = $this->elapsedMinutes($end, $booking->starts_at);

        return $minutes === null ? null : min($booking->duration_minutes, $minutes);
    }

    public static function elapsedMinutesSql(string $driver): string
    {
        return $driver === 'sqlite'
            ? "CAST((strftime('%s', learning_sessions.ended_at) - strftime('%s', learning_sessions.started_at)) / 60 AS INTEGER)"
            : 'TIMESTAMPDIFF(MINUTE, learning_sessions.started_at, learning_sessions.ended_at)';
    }

    public static function isSafeMeetingUrl(string $url): bool
    {
        if (strlen($url) > 2048 || ! filter_var($url, FILTER_VALIDATE_URL) || str_contains($url, '\\')) {
            return false;
        }

        $parts = parse_url($url);

        return isset($parts['host'], $parts['scheme'])
            && in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            && ! isset($parts['user']) && ! isset($parts['pass']);
    }

    public function meetingLink(): ?string
    {
        return $this->meeting_url !== null && self::isSafeMeetingUrl($this->meeting_url) ? $this->meeting_url : null;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(SessionMaterial::class);
    }
}
