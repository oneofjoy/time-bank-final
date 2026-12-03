<?php

namespace App\Models;

use App\Enums\CreditMovement;
use Database\Factories\CreditTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditTransaction extends Model
{
    /** @use HasFactory<CreditTransactionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected $hidden = [
        'starter_wallet_id',
        'reservation_outcome_booking_id',
        'tutor_outcome_booking_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => CreditMovement::class,
            'available_delta_minutes' => 'integer',
            'reserved_delta_minutes' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
