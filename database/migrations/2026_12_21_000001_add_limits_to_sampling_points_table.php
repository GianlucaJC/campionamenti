<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sampling_points', function (Blueprint $table) {
            $table->string('alert_limit')->nullable();
            $table->string('action_limit')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sampling_points', function (Blueprint $table) {
            $table->dropColumn(['alert_limit', 'action_limit']);
        });
    }
};
