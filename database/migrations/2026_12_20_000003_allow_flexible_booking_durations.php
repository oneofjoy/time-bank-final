<?php

use Database\Migrations\Support\ReplaceTableCheck;
use Illuminate\Database\Migrations\Migration;

require_once __DIR__.'/Support/ReplaceTableCheck.php';

return new class extends Migration
{
    public $withinTransaction = false;

    private const ORIGINAL = 'duration_minutes in (30, 60, 90, 120)';

    private const FLEXIBLE = 'duration_minutes between 15 and 120 and duration_minutes = cast(duration_minutes as signed integer)';

    public function up(): void
    {
        ReplaceTableCheck::run('bookings', 'bookings_supported_duration', self::ORIGINAL, 'bookings_flexible_duration', self::FLEXIBLE);
    }

    public function down(): void
    {
        ReplaceTableCheck::run('bookings', 'bookings_flexible_duration', self::FLEXIBLE, 'bookings_supported_duration', self::ORIGINAL);
    }
};
