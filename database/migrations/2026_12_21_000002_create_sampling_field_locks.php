<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sampling_field_locks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('microbiological_check_id')->constrained('microbiological_checks')->cascadeOnDelete();
            $table->foreignId('sampling_point_id')->constrained('sampling_points')->cascadeOnDelete();
            $table->string('field', 40);
            $table->foreignId('saved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['microbiological_check_id', 'sampling_point_id', 'field'], 'sampling_field_lock_unique');
        });

        Schema::create('sampling_field_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sampling_field_lock_id')->constrained('sampling_field_locks')->cascadeOnDelete();
            $table->foreignId('corrected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('reason');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sampling_field_corrections');
        Schema::dropIfExists('sampling_field_locks');
    }
};
