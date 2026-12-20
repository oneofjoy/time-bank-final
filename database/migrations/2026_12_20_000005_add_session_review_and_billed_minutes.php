<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_sessions', function (Blueprint $table): void {
            $table->unsignedSmallInteger('billed_minutes')->nullable();
            $table->unsignedTinyInteger('learner_rating')->nullable();
            $table->string('learner_comment', 1000)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('learning_sessions')->whereNotNull('learner_rating')->orWhereNotNull('billed_minutes')->exists()) {
            throw new LogicException('Rolling back would discard session billing or reviews.');
        }

        Schema::table('learning_sessions', fn (Blueprint $table) => $table->dropColumn(['billed_minutes', 'learner_rating', 'learner_comment']));
    }
};
