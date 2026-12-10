<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_pdf_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('revision')->unique();
            $table->date('revision_date');
            $table->longText('pdf_base64');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('created_by_name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_pdf_revisions');
    }
};
