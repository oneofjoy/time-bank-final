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
        CheckedTable::create('session_materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_session_id')->index()->constrained();
            $table->foreignId('uploaded_by')->index()->constrained('users');
            $table->string('original_name');
            $table->string('storage_path')->unique();
            $table->string('mime_type', 127);
            $table->string('extension', 8);
            $table->unsignedInteger('size_bytes');
            $table->timestamps();
        }, [
            'session_materials_positive_size' => 'size_bytes > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('session_materials');
    }
};
