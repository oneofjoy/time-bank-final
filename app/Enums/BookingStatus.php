<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::InProgress => 'In progress',
            self::AwaitingConfirmation => 'Awaiting confirmation',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function allowsMeeting(): bool
    {
        return $this === self::Scheduled || $this === self::InProgress;
    }
}
