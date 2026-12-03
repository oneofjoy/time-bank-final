<?php

use Database\Migrations\Support\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/Support/CheckedTable.php';

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->timestamps();
        });

        Schema::create('skill_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->timestamps();
        });

        CheckedTable::create('skill_offerings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users');
            $table->foreignId('skill_category_id')->constrained();
            $table->string('title', 150);
            $table->text('description');
            $table->enum('level', ['beginner', 'intermediate', 'advanced']);
            $table->unsignedSmallInteger('duration_minutes');
            $table->boolean('is_active')->default(true);
            $table->string('cover_image_path')->nullable();
            $table->timestamps();

            $table->unique(['id', 'tutor_id']);
            $table->index(['skill_category_id', 'is_active', 'level'], 'offerings_catalog_index');
            $table->index(['tutor_id', 'is_active']);
        }, [
            'offerings_supported_duration' => 'duration_minutes in (30, 60, 90, 120)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_offerings');
        Schema::dropIfExists('skill_categories');
        Schema::dropIfExists('user_profiles');
    }
};
