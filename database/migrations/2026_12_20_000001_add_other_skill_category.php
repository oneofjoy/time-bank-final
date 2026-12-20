<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categories = DB::table('skill_categories');
        if ((clone $categories)->whereRaw('LOWER(name) = ?', ['other'])->exists()) {
            return;
        }

        $slug = 'other';
        for ($suffix = 2; (clone $categories)->where('slug', $slug)->exists(); $suffix++) {
            $slug = 'other-'.$suffix;
        }

        $categories->insert(['name' => 'Other', 'slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Category data may already be in use by members and admins.
    }
};
