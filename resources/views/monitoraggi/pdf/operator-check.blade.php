@php
    $formatDate = static fn ($value) => filled($value) ? \Carbon\Carbon::parse($value)->format('d.m.Y') : '';
    $referencePoints = [
        'Mano destra (1)', 'Mano sinistra (2)', 'Mascherina (3)', 'Petto (4)',
        'Avambraccio destro (5)', 'Avambraccio sinistro (6)', 'Ginocchio destro (7)',
        'Ginocchio sinistro (8)', 'Controllo negativo',
    ];
    $rows = $check
        ? $check->section->samplingPoints
            ->filter(fn ($point) => $point->is_active || $check->pointResults->contains('sampling_point_id', $point->id))
            ->flatMap(function ($point) use ($check) {
                $results = $check->pointResults->where('sampling_point_id', $point->id);
                $title = $point->title;
                if (filled($point->legacy_code) && ! str_contains(mb_strtolower($title), 'controllo negativo')) {
                    $title .= ' ('.$point->legacy_code.')';
                }

                return ($results->isEmpty() ? collect([null]) : $results)->map(fn ($result) => ['title' => $title, 'point' => $point, 'result' => $result]);
            })
        : collect($referencePoints)->map(fn ($title) => ['title' => $title, 'point' => null, 'result' => null]);
    $readingValue = static function ($result, int $number) {
        if (! $result) {
            return null;
        }
        return $result->readings->firstWhere('reading_number', $number)?->cfu_count
            ?? ($number === 1 ? $result->first_cfu_count : ($result->second_cfu_count ?? ($result->first_cfu_count === null && $result->readings->isEmpty() ? $result->cfu_count : null)));
    };
    $firstState = $check?->phaseStates->firstWhere('phase', 'reading_1');
    $secondState = $check?->phaseStates->firstWhere('phase', 'reading_2');
    $responsibleState = $check?->phaseStates->firstWhere('phase', 'responsible');
    $closureDate = $session?->closed_at ?? ($check && $check->phaseIsSigned('responsible') ? $responsibleState?->signed_at : null);
    $closureName = $session?->closed_at ? $closedBy?->name : ($check && $check->phaseIsSigned('responsible') ? $responsibleState?->signer?->name : null);
@endphp
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 32mm 14mm 15mm; }
        body { font-family: "DejaVu Serif", serif; font-size: 10px; color: #000; }
        table { border-collapse: collapse; width: 100%; }
        .page-header { position: fixed; top: -17mm; left: 0; right: 0; }
        .document-header td { border: 1.5px solid #000; text-align: center; vertical-align: middle; height: 15mm; }
        .brand { width: 33%; font-size: 24px; font-weight: bold; white-space: nowrap; }
        .title { width: 33%; font-size: 11px; font-weight: bold; }
        .revision { width: 22%; font-size: 9px; vertical-align: top !important; padding-top: 3px; }
        .sop { width: 12%; font-size: 8px; font-style: italic; }
        .session-header { margin-top: 5mm; }
        .session-header td { border: 1px solid #000; padding: 3px; }
        .session-header .label { width: 35%; }
        .results { width: 100%; margin: 6mm auto 0; table-layout: fixed; }
        .results th, .results td { border: 1px solid #000; padding: 4px; overflow-wrap: break-word; }
        .results th { background: #dedede; text-align: center; }
        .results td { height: 5mm; }
        .results .point { width: 32%; }
        .results .value { width: 20%; text-align: center; }
        .results .limit { width: 14%; text-align: center; }
        .results .summary-label { border: 0; text-align: right; font-style: italic; }
        .results .summary-spacer { border: 0; }
        .results tr { page-break-inside: avoid; }
        .notes { margin-top: 7mm; }
        .notes div { min-height: 6mm; border-bottom: 1px solid #000; }
        .signatures { margin-top: 8mm; }
        .signatures td { width: 50%; }
        .footer { position: fixed; bottom: 0; left: 8%; right: 8%; border-top: 1px solid #000; padding-top: 2px; text-align: center; font-size: 8px; }
    </style>
</head>
<body>
    <header class="page-header">
        <table class="document-header">
            <tr>
                <td class="brand">Liofilchem®</td>
                <td class="title">MONITORAGGIO<br>MICROBIOLOGICO<br>OPERATORI</td>
                <td class="revision"><strong>MOD 107/I</strong><br>Rev. {{ $documentRevision['revision'] ?? '1' }} del {{ isset($documentRevision) ? $formatDate($documentRevision['revision_date']) : '30.03.2018' }}</td>
                <td class="sop">SOP 06<br>SOP 75</td>
            </tr>
        </table>
    </header>
    <table class="session-header">
        <tr><td class="label">Lotto Prodotto:</td><td colspan="2">{{ $check?->product_batch }}</td></tr>
        <tr><td>Operatore campionato:</td><td colspan="2">{{ $check?->sampledOperator?->name }}</td></tr>
        <tr><td>Reparto/Divisa Indossata:</td><td>{{ $check ? preg_replace('/^Operatori - /', '', $check->section->name) : '' }}</td><td>{{ $check?->operator_uniform }}</td></tr>
        <tr><td>Data prelievo/Inizio incubazione:</td><td>{{ $formatDate($check?->sampled_on) }}</td><td>{{ $formatDate($check?->incubation_started_on) }}</td></tr>
        <tr><td>Operatore CQ:</td><td colspan="2">{{ $check?->cq_operator_name }}</td></tr>
        <tr><td>Lotto piastre:</td><td colspan="2">{{ $check?->media_lot }}</td></tr>
    </table>
    <table class="results">
        <thead>
            <tr><th class="point">Punto</th><th class="value">I lettura (72 h)<br>Incub. 20-25 °C<br>UFC/piastra</th><th class="value">Lettura finale (48 h)<br>Incub. 30-35 °C<br>UFC/piastra</th><th class="limit">Limite di<br>allerta</th><th class="limit">Limite di<br>azione</th></tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                @php $result = $row['result']; @endphp
                <tr>
                    <td>{{ $row['title'] }}@if (filled($result?->notes))<br><em>Note: {{ $result->notes }}</em>@endif</td>
                    <td class="value">{{ $readingValue($result, 1) }}</td>
                    <td class="value">
                        {{ $readingValue($result, 2) }}
                        @if ($result)
                            @foreach ($result->readings->where('reading_number', '>', 2)->sortBy('reading_number') as $extraReading)
                                <br>Lettura {{ $extraReading->reading_number }}: {{ $extraReading->cfu_count }}
                            @endforeach
                        @endif
                    </td>
                    <td class="limit">{{ $row['point']?->alert_limit }}</td>
                    <td class="limit">{{ $row['point']?->action_limit }}</td>
                </tr>
            @endforeach
            <tr><td class="summary-label">Data lettura:</td><td class="value">{{ $formatDate($check?->first_reading_on) }}</td><td class="value">{{ $formatDate($check?->second_reading_on) }}</td><td class="summary-spacer" colspan="2"></td></tr>
            <tr><td class="summary-label">Firma Operatore:</td><td class="value">{{ $check && $check->phaseIsSigned('reading_1') ? ($firstState?->signer?->name ?? $check->first_reading_completed_signature) : '' }}</td><td class="value">{{ $check && $check->phaseIsSigned('reading_2') ? ($secondState?->signer?->name ?? $check->second_reading_completed_signature) : '' }}</td><td class="summary-spacer" colspan="2"></td></tr>
        </tbody>
    </table>
    <div class="notes"><div><em>Note:</em> {{ $check?->notes }}</div><div></div><div></div><div></div></div>
    <table class="signatures"><tr><td>Data {{ $formatDate($closureDate) ?: '__________________' }}</td><td>Controllo Qualità {{ $closureName ?: '__________________________' }}</td></tr></table>
    <div class="footer">©Questo documento è di proprietà della Liofilchem® s.r.l. che se ne riserva tutti i diritti.</div>
</body>
</html>
