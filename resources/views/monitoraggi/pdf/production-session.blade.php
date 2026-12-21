@php
    $header = $session->header ?? [];
    $firstCheck = $checks->first();
    $formatDate = static fn ($value) => filled($value) ? \Carbon\Carbon::parse($value)->format('d.m.Y') : '';
    $groups = [
        'air_active' => ['title' => 'MONITORAGGIO MICROBIOLOGICO LAMINAR FLOW E AMBIENTI', 'unit' => 'UFC/m³'],
        'surface_swab' => ['title' => 'MONITORAGGIO MICROBIOLOGICO CON SWAB', 'unit' => null],
        'surface_contact' => ['title' => 'MONITORAGGIO MICROBIOLOGICO SUPERFICI', 'unit' => 'UFC/piastra'],
    ];
    $pdfPoints = $sections->flatMap->samplingPoints->reject(fn ($point) => str_contains($point->legacy_code ?? '', '*'));
    if ($pdfPoints->contains('sample_kind', 'air_passive')) {
        $groups['air_passive'] = ['title' => 'MONITORAGGIO MICROBIOLOGICO ARIA PASSIVA', 'unit' => 'UFC/piastra'];
    }
    foreach ($pdfPoints->pluck('sample_kind')->unique() as $kind) {
        if (! isset($groups[$kind])) {
            $groups[$kind] = ['title' => 'MONITORAGGIO MICROBIOLOGICO - '.mb_strtoupper($kind), 'unit' => null];
        }
    }
    $checksBySection = $checks->groupBy('monitoring_section_id');
    $isSporeControl = static fn ($point) => $point->sample_kind === 'air_active' && $point->department?->code === 'controlli_spore';
    $hasSporeControl = $sections->contains(function ($section) use ($checksBySection, $isSporeControl) {
        $results = $checksBySection->get($section->id, collect())->flatMap->pointResults;

        return $section->samplingPoints->contains(fn ($point) => ! str_contains($point->legacy_code ?? '', '*') && $isSporeControl($point) && ($point->is_active || $results->contains('sampling_point_id', $point->id)));
    });
    if ($hasSporeControl) {
        $groups['spore_control'] = ['title' => 'CONTROLLO NEGATIVO SPORIGENI', 'unit' => 'UFC/m³'];
    }
    $belongsToGroup = static fn ($point, $kind) => ! str_contains($point->legacy_code ?? '', '*') && ($kind === 'spore_control'
        ? $isSporeControl($point)
        : $point->sample_kind === $kind && ! $isSporeControl($point));
    $isNegativeControl = static fn ($point) => $isSporeControl($point) || str_contains(mb_strtolower($point->title), 'controllo negativo');
    $readingValue = static function ($result, int $number, bool $swab) {
        if (! $result) {
            return null;
        }
        $reading = $result->readings->firstWhere('reading_number', $number);
        if ($swab) {
            return $reading?->growth_result ?? ($number === 1 ? $result->first_growth_result : $result->second_growth_result);
        }
        return $reading?->cfu_count ?? ($number === 1 ? $result->first_cfu_count : ($result->second_cfu_count ?? ($result->first_cfu_count === null && $result->readings->isEmpty() ? $result->cfu_count : null)));
    };
@endphp
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 24mm 11mm 20mm; }
        body { font-family: "DejaVu Serif", serif; font-size: 9px; color: #000; }
        .page-header { position: fixed; top: -20mm; left: 0; right: 0; }
        table { border-collapse: collapse; width: 100%; }
        .header-table td { border: 1.5px solid #000; text-align: center; vertical-align: middle; height: 15mm; }
        .brand { font-size: 25px; font-weight: bold; white-space: nowrap; }
        .document-title { font-size: 12px; font-weight: bold; }
        .document-code { font-size: 10px; line-height: 1.3; vertical-align: top !important; padding-top: 3px; }
        .sop { font-size: 9px; font-style: italic; }
        .page-footer { position: fixed; bottom: -14mm; left: 12%; right: 12%; border-top: 1px solid #000; text-align: center; font-size: 8px; padding-top: 2px; }
        .session-header { margin-bottom: 5mm; font-size: 10px; }
        .session-header td { border: 1px solid #000; padding: 3px; }
        .session-header .label { width: 34%; }
        .results { table-layout: fixed; margin-top: 5mm; }
        .results thead { display: table-header-group; }
        .results th, .results td { border: 1px solid #000; padding: 3px; text-align: center; vertical-align: middle; overflow-wrap: break-word; }
        .results th { background: #dedede; font-weight: bold; }
        .results .column-widths th { border: 0; padding: 0; height: 0; line-height: 0; font-size: 0; }
        .results .group-title { font-size: 10px; padding: 5px 2px; }
        .results .section-heading { background: #d6d6d6; font-weight: bold; }
        .results .status, .results .growth { text-align: left; }
        .results tr { page-break-inside: avoid; }
        .box { display: inline-block; border: 1px solid #000; width: 6px; height: 6px; line-height: 6px; font-family: sans-serif; font-size: 7px; text-align: center; }
        .reading-summary { table-layout: fixed; margin-bottom: 5mm; }
        .reading-summary td { padding: 4px; text-align: center; border: 1px solid #000; overflow-wrap: break-word; }
        .reading-summary .column-widths th { border: 0; padding: 0; height: 0; line-height: 0; font-size: 0; }
        .reading-summary .summary-label { border: 0; text-align: right; }
        .reading-summary .summary-spacer { border: 0; }
        .notes { margin-top: 5mm; min-height: 15mm; border-bottom: 1px solid #000; }
        .signatures { margin-top: 8mm; }
        .signatures td { width: 50%; }
    </style>
</head>
<body>
    <header class="page-header">
        <table class="header-table">
            <tr>
                <td style="width: 31%;" class="brand">Liofilchem®</td>
                <td style="width: 38%;" class="document-title">MONITORAGGIO<br>MICROBIOLOGICO CAPPE E<br>SUPERFICI</td>
                <td style="width: 22%;" class="document-code"><strong>Da MOD 107/N</strong><br>Rev. {{ $documentRevision['revision'] ?? '6' }} del {{ isset($documentRevision) ? $formatDate($documentRevision['revision_date']) : '17.07.2026' }}</td>
                <td style="width: 9%;" class="sop">SOP 06</td>
            </tr>
        </table>
    </header>
    <footer class="page-footer">©Questo documento è di proprietà della Liofilchem® s.r.l. che se ne riserva tutti i diritti.</footer>

    <table class="session-header">
        <tr><td class="label">Data prelievo/Inizio incubazione:</td><td>{{ $formatDate(data_get($header, 'sampled_on', $firstCheck?->sampled_on)) }}</td><td>{{ $formatDate(data_get($header, 'incubation_started_on', $firstCheck?->incubation_started_on)) }}</td></tr>
        <tr><td>Operatore CQ:</td><td colspan="2">{{ data_get($header, 'cq_operator_name', $firstCheck?->cq_operator_name) }}</td></tr>
        <tr><td>Lotto piastre:</td><td colspan="2">{{ data_get($header, 'media_lot', $firstCheck?->media_lot) }}</td></tr>
        <tr><td>Lotto provette:</td><td colspan="2">{{ data_get($header, 'swab_lot', $firstCheck?->swab_lot) }}</td></tr>
    </table>

    @foreach ($groups as $kind => $group)
        @php $swab = $kind === 'surface_swab'; @endphp
        <table class="results">
            <thead>
                <tr class="column-widths">
                    <th style="width: 6%;"></th><th style="width: {{ $swab ? '22' : '24' }}%;"></th>
                    <th style="width: 7%;"></th><th style="width: 19%;"></th>
                    <th style="width: {{ $swab ? '15' : '14' }}%;"></th><th style="width: {{ $swab ? '15' : '14' }}%;"></th>
                    <th style="width: 8%;"></th><th style="width: 8%;"></th>
                </tr>
                <tr><th colspan="8" class="group-title">{{ $group['title'] }}</th></tr>
                <tr>
                    <th style="width: 6%;">ID</th>
                    <th style="width: {{ $swab ? '22' : '24' }}%;">Descrizione</th>
                    <th style="width: 7%;">Ora</th>
                    <th style="width: 19%;">Reparto</th>
                    <th style="width: {{ $swab ? '15' : '14' }}%;">I lettura<br>(72 h)<br>Incub. 20-25 °C @if ($group['unit'])<br>({{ $group['unit'] }})@endif</th>
                    <th style="width: {{ $swab ? '15' : '14' }}%;">Lettura finale<br>(48 h)<br>Incub. 30-35 °C @if ($group['unit'])<br>({{ $group['unit'] }})@endif</th>
                    <th style="width: 8%;">Limite di<br>allerta<br>{{ $group['unit'] }}</th>
                    <th style="width: 8%;">Limite di<br>azione<br>{{ $group['unit'] }}</th>
                </tr>
            </thead>
            <tbody>
                @php $hasPoints = false; @endphp
                @foreach ($sections as $section)
                    @php
                        $sectionChecks = $checksBySection->get($section->id, collect());
                        $results = $sectionChecks->flatMap->pointResults;
                        $points = $section->samplingPoints->filter(fn ($point) => $belongsToGroup($point, $kind) && ! $isNegativeControl($point) && ($point->is_active || $results->contains('sampling_point_id', $point->id)));
                    @endphp
                    @if ($points->isNotEmpty())
                        @php $hasPoints = true; @endphp
                        <tr><td colspan="8" class="section-heading">{{ $section->name }}</td></tr>
                        @foreach ($points as $point)
                            @php
                                $pointResults = $results->where('sampling_point_id', $point->id);
                                if ($pointResults->isEmpty()) {
                                    $pointResults = collect([null]);
                                }
                            @endphp
                            @foreach ($pointResults as $result)
                                <tr>
                                    <td>{{ $point->legacy_code }}</td>
                                    <td>{{ $point->title }}@if (filled($result?->notes))<br><em>Note: {{ $result->notes }}</em>@endif</td>
                                    <td>{{ $result?->sampled_at ? substr((string) $result->sampled_at, 0, 5) : '' }}</td>
                                    <td class="status">
                                        @if ($point->requires_operational_status)
                                            <span class="box">{{ $result && $result->is_operational !== null && $result->is_operational ? 'X' : '' }}</span> Operativo<br>
                                            (Lotto {{ $result?->product_lot ?: '____________' }})<br>
                                            <span class="box">{{ $result && $result->is_operational !== null && ! $result->is_operational ? 'X' : '' }}</span> Non operativo
                                        @elseif ($point->requires_product_lot)
                                            Lotto {{ $result?->product_lot ?: '____________' }}
                                        @endif
                                    </td>
                                    @foreach ([1, 2] as $number)
                                        @php $value = $readingValue($result, $number, $swab); @endphp
                                        <td class="{{ $swab ? 'growth' : '' }}">
                                            @if ($swab)
                                                <span class="box">{{ $value === 'growth' ? 'X' : '' }}</span> Crescita<br>
                                                <span class="box">{{ $value === 'no_growth' ? 'X' : '' }}</span> Non crescita
                                            @else
                                                {{ $value }}
                                            @endif
                                            @if ($number === 2 && $result)
                                                @foreach ($result->readings->where('reading_number', '>', 2)->sortBy('reading_number') as $extraReading)
                                                    <br>Lettura {{ $extraReading->reading_number }}: {{ $swab ? ($extraReading->growth_result === 'growth' ? 'Crescita' : ($extraReading->growth_result === 'no_growth' ? 'Non crescita' : '')) : $extraReading->cfu_count }}
                                                @endforeach
                                            @endif
                                        </td>
                                    @endforeach
                                    <td>{{ $point->alert_limit }}</td><td>{{ $point->action_limit }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    @endif
                @endforeach
                @unless ($hasPoints)
                    <tr><td colspan="8" style="height: 12mm;"></td></tr>
                @endunless
            </tbody>
        </table>
        @php
            $controlRows = collect();
            foreach ($sections as $section) {
                $results = $checksBySection->get($section->id, collect())->flatMap->pointResults;
                foreach ($section->samplingPoints->filter(fn ($point) => $belongsToGroup($point, $kind) && $isNegativeControl($point) && ($point->is_active || $results->contains('sampling_point_id', $point->id))) as $point) {
                    $pointResults = $results->where('sampling_point_id', $point->id);
                    foreach ($pointResults->isEmpty() ? [null] : $pointResults as $result) {
                        $controlRows->push(['section' => $section, 'point' => $point, 'result' => $result]);
                    }
                }
            }
            $summaryChecks = $checks->filter(fn ($check) => $sections->firstWhere('id', $check->monitoring_section_id)?->samplingPoints->contains(fn ($point) => $belongsToGroup($point, $kind))
                && (filled($check->first_reading_on) || filled($check->second_reading_on)
                    || $check->phaseIsSigned('reading_1') || $check->phaseIsSigned('reading_2')
                    || filled($check->first_reading_completed_signature) || filled($check->second_reading_completed_signature)));
        @endphp
        <table class="reading-summary">
            <tr class="column-widths">
                <th style="width: {{ $swab ? '54' : '56' }}%;"></th>
                <th style="width: {{ $swab ? '15' : '14' }}%;"></th>
                <th style="width: {{ $swab ? '15' : '14' }}%;"></th>
                <th style="width: 8%;"></th><th style="width: 8%;"></th>
            </tr>
            @forelse ($controlRows as $control)
                <tr>
                    <td class="summary-label">{{ $control['section']->name }}<br>{{ $control['point']->title }}</td>
                    @foreach ([1, 2] as $number)
                        @php $value = $readingValue($control['result'], $number, $swab); @endphp
                        <td>
                            @if ($swab)
                                <span class="box">{{ $value === 'growth' ? 'X' : '' }}</span> Crescita<br>
                                <span class="box">{{ $value === 'no_growth' ? 'X' : '' }}</span> Non crescita
                            @else
                                {{ $value }}
                            @endif
                        </td>
                    @endforeach
                    <td @class(['summary-spacer' => ! filled($control['point']->alert_limit)])>{{ $control['point']->alert_limit }}</td>
                    <td @class(['summary-spacer' => ! filled($control['point']->action_limit)])>{{ $control['point']->action_limit }}</td>
                </tr>
            @empty
                <tr><td class="summary-label">Controllo negativo</td><td></td><td></td><td class="summary-spacer"></td><td class="summary-spacer"></td></tr>
            @endforelse
            @forelse ($summaryChecks as $summaryCheck)
                @php
                    $firstState = $summaryCheck->phaseStates->firstWhere('phase', 'reading_1');
                    $secondState = $summaryCheck->phaseStates->firstWhere('phase', 'reading_2');
                @endphp
                <tr><td class="summary-label">{{ $summaryCheck->section?->name }}<br>Data lettura:</td><td>{{ $formatDate($summaryCheck->first_reading_on) }}</td><td>{{ $formatDate($summaryCheck->second_reading_on) }}</td><td class="summary-spacer"></td><td class="summary-spacer"></td></tr>
                <tr><td class="summary-label"><em>Firma operatore:</em></td><td>{{ $summaryCheck->phaseIsSigned('reading_1') ? ($firstState?->signer?->name ?? $summaryCheck->first_reading_completed_signature) : '' }}</td><td>{{ $summaryCheck->phaseIsSigned('reading_2') ? ($secondState?->signer?->name ?? $summaryCheck->second_reading_completed_signature) : '' }}</td><td class="summary-spacer"></td><td class="summary-spacer"></td></tr>
            @empty
                <tr><td class="summary-label">Data lettura:</td><td></td><td></td><td class="summary-spacer"></td><td class="summary-spacer"></td></tr>
                <tr><td class="summary-label"><em>Firma operatore:</em></td><td></td><td></td><td class="summary-spacer"></td><td class="summary-spacer"></td></tr>
            @endforelse
        </table>
    @endforeach

    <div class="notes"><em>Note:</em>
        @foreach ($checks->filter(fn ($check) => filled($check->notes)) as $check)
            <div>{{ $check->section?->name }}: {{ $check->notes }}</div>
        @endforeach
    </div>
    <table class="signatures"><tr><td>Data {{ $formatDate($session?->closed_at) ?: '__________________' }}</td><td>Controllo Qualità {{ $closedBy?->name ?: '__________________________' }}</td></tr></table>
</body>
</html>
