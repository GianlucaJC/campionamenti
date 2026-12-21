<div class="actions" style="margin-top:8px;">
    @if (auth()->user()?->isAdmin() && ! $check->trashed())
        @if ($phaseStatus[0] === 'waiting-responsible-signature')
            <form action="{{ route('monitoraggi.checks.responsible-signature', $check) }}" method="POST">
                @csrf
                <button type="submit" class="btn-small">Chiudi campionamento</button>
            </form>
        @elseif ($phaseStatus[0] === 'complete')
            <form action="{{ route('monitoraggi.checks.reopen', $check) }}" method="POST">
                @csrf
                <label class="hint" for="closure_reason_{{ $check->id }}">Motivazione riapertura</label>
                <input id="closure_reason_{{ $check->id }}" name="reopening_reason" maxlength="1000" required>
                <button type="submit" class="btn-small">Riapri campionamento</button>
            </form>
        @endif
    @endif
</div>
@if (auth()->user()?->isAdmin())
    @php($auditLogCount = $closureChecks->sum(fn ($auditCheck) => $auditCheck->phaseLogs->count()))
    @php($corrections = $closureChecks->flatMap(fn ($auditCheck) => $archiveSamplingCorrectionsByCheck->get($auditCheck->id, collect())))
    @if ($auditLogCount || $corrections->isNotEmpty())
    <details class="archive-audit">
        <summary class="btn-small soft-btn">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
                <path d="M9 5H5v16h14V5h-4M9 3h6v4H9zM8 12h8M8 16h8"/>
            </svg>
            <span>Tracciamenti ({{ $auditLogCount + $corrections->count() }})</span>
        </summary>
        <div class="archive-audit-content">
        @foreach ($closureChecks as $auditCheck)
        @if ($auditCheck->phaseLogs->isNotEmpty())
            <section>
                <h4>{{ $auditCheck->section?->name ?? 'Sezione' }}</h4>
                <div class="archive-audit-entries">
                    @foreach ($auditCheck->phaseLogs as $phaseLog)
                        <span class="hint">
                            {{ $phaseLog->phase === 'archive' ? 'Archivio' : ($phaseLog->phase === 'responsible' ? 'Chiusura' : ($productionPhases[$phaseLog->phase] ?? $phaseLog->phase)) }}: {{ $phaseLog->action === 'partial_migration_open' ? 'sessione lasciata aperta durante la migrazione' : ($phaseLog->action === 'saved_and_signed' ? 'salvata e firmata' : ($phaseLog->action === 'reopened' ? 'riaperta' : ($phaseLog->action === 'soft_deleted' ? 'eliminata' : ($phaseLog->action === 'restored' ? 'ripristinata' : 'salvata')))) }} da {{ $phaseLog->performedBy?->name ?: ($phaseLog->performed_by_user_id ? 'Utente #' . $phaseLog->performed_by_user_id : ($phaseLog->action === 'partial_migration_open' ? 'Sistema' : 'Utente non disponibile')) }} il {{ $phaseLog->logged_at?->format('d-m-Y H:i') ?: '-' }}@if (in_array($phaseLog->action, ['reopened', 'soft_deleted', 'partial_migration_open'], true) && $phaseLog->reason) - Motivazione: {{ $phaseLog->reason }}@endif
                        </span>
                    @endforeach
                </div>
            </section>
        @endif
        @endforeach
        @if ($corrections->isNotEmpty())
            <section>
                <h4>Correzioni campionamento</h4>
                <div class="archive-audit-entries">
                    @foreach ($corrections as $correction)
                        <span class="hint">
                            {{ $correction->point_title }} - {{ ['sampled_at' => 'Ora campionamento', 'exposure_ended_at' => 'Ora chiusura', 'is_operational' => 'Operativo', 'product_lot' => 'Lotto prodotto'][$correction->field] ?? $correction->field }}:
                            {{ $correction->old_value ?? '(vuoto)' }} → {{ $correction->new_value ?? '(vuoto)' }};
                            {{ $correction->user_name ?: ($correction->corrected_by_user_id ? 'Utente #'.$correction->corrected_by_user_id : 'Utente non disponibile') }},
                            {{ \Carbon\Carbon::parse($correction->created_at)->format('d-m-Y H:i') }} - Motivazione: {{ $correction->reason }}
                        </span>
                    @endforeach
                </div>
            </section>
        @endif
        </div>
    </details>
    @endif
@endif
