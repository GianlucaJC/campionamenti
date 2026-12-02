<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $sessionIds = DB::table('microbiological_checks as checks')
            ->join('microbiological_check_phase_states as states', 'states.microbiological_check_id', '=', 'checks.id')
            ->whereNotNull('checks.sampling_session_id')
            ->where('states.phase', 'responsible')
            ->whereNull('states.reopened_at')
            ->where(function ($query): void {
                $query->whereNotNull('states.signed_at')->orWhereNotNull('states.signed_by_user_id');
            })
            ->distinct()->pluck('checks.sampling_session_id');

        $closures = [];
        $partialChecks = [];
        foreach ($sessionIds as $sessionId) {
            if (! DB::table('sampling_sessions')->where('id', $sessionId)->exists()) {
                throw new RuntimeException("La sessione {$sessionId} associata a una firma non esiste.");
            }
            $checks = DB::table('microbiological_checks')->where('sampling_session_id', $sessionId)
                ->whereNull('deleted_at')->orderBy('id')->pluck('id');
            if ($checks->isEmpty()) {
                $checks = DB::table('microbiological_checks')->where('sampling_session_id', $sessionId)->orderBy('id')->pluck('id');
            }
            $states = DB::table('microbiological_check_phase_states')
                ->whereIn('microbiological_check_id', $checks)
                ->where('phase', 'responsible')->whereNull('reopened_at')
                ->where(function ($query): void {
                    $query->whereNotNull('signed_at')->orWhereNotNull('signed_by_user_id');
                })->orderByDesc('signed_at')->orderByDesc('id')->get();
            if ($states->count() !== $checks->count()) {
                $partialChecks[] = $checks->first();
                continue;
            }
            $closures[$sessionId] = $states->first();
        }

        Schema::table('sampling_sessions', function (Blueprint $table): void {
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        foreach ($closures as $sessionId => $state) {
            DB::table('sampling_sessions')->where('id', $sessionId)->update([
                'closed_at' => $state->signed_at ?? $state->updated_at,
                'closed_by_user_id' => $state->signed_by_user_id,
            ]);
        }

        foreach ($partialChecks as $checkId) {
            DB::table('microbiological_check_phase_logs')->insert([
                'microbiological_check_id' => $checkId,
                'phase' => 'responsible',
                'action' => 'partial_migration_open',
                'reason' => 'Firma precedente parziale conservata; sessione lasciata aperta durante la migrazione.',
                'performed_by_user_id' => null,
                'logged_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('sampling_sessions', function (Blueprint $table): void {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['closed_by_user_id']);
            }
            $table->dropColumn('closed_by_user_id');
            $table->dropColumn('closed_at');
        });
    }
};
