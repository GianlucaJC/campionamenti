@php
    $header = $session->header ?? [];
    $firstCheck = $checks->first();
    $sampledOn = data_get($header, 'sampled_on', $firstCheck?->sampled_on);
    $incubationStartedOn = data_get($header, 'incubation_started_on', $firstCheck?->incubation_started_on);
    $formatDate = static fn ($value) => filled($value) ? \Carbon\Carbon::parse($value)->format('d.m.Y') : '';
    $formatReading = static function ($result, int $number) {
        $reading = $result->readings->firstWhere('reading_number', $number);

        return $reading?->cfu_count
            ?? ($number === 1 ? $result->first_cfu_count : $result->second_cfu_count);
    };
@endphp
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 37mm 12mm 24mm;
        }

        body {
            color: #111;
            font-family: "Times-Roman", serif;
            font-size: 8px;
        }

        .page-header {
            position: fixed;
            top: -30mm;
            left: 0;
            right: 0;
            height: 25mm;
        }

        .header-table,
        .session-header,
        .results,
        .signatures {
            border-collapse: collapse;
            width: 100%;
        }

        .header-table td {
            border: 1px solid #111;
            padding: 3px;
            text-align: center;
            vertical-align: middle;
        }

        .brand {
            font-family: "Times-Roman", serif;
            font-size: 24px;
            font-weight: bold;
            white-space: nowrap;
        }

        .document-title {
            font-size: 8px;
            font-weight: bold;
            line-height: 1.3;
        }

        .document-subtitle {
            margin-top: 2px;
            font-size: 6px;
            font-weight: normal;
            line-height: 1.2;
        }

        .document-code {
            font-size: 9px;
            line-height: 1.6;
        }

        .sop {
            font-size: 10px;
            white-space: nowrap;
        }

        .session-header {
            margin-bottom: 5mm;
            font-size: 9px;
        }

        .session-header td {
            border: 1px solid #111;
            padding: 4px;
            height: 6mm;
        }

        .session-header .label {
            width: 37%;
        }

        .results {
            font-size: 7px;
            table-layout: fixed;
        }

        .results th,
        .results td {
            border: 1px solid #111;
            padding: 3px 2px;
            text-align: center;
            vertical-align: middle;
        }

        .results thead {
            display: table-header-group;
        }

        .results th {
            background: #e3e3e3;
            font-weight: bold;
        }

        .results .description {
            text-align: left;
        }

        .section-heading {
            background: #f0f0f0;
            font-weight: bold;
            text-align: left !important;
        }

        .results tr {
            page-break-inside: avoid;
        }

        .notes {
            margin-top: 5mm;
            min-height: 12mm;
        }

        .signatures {
            margin-top: 5mm;
        }

        .signatures td {
            padding: 4px;
            text-align: center;
            width: 50%;
        }

        .page-footer {
            position: fixed;
            bottom: -17mm;
            left: 0;
            right: 0;
            border-top: 1px solid #555;
            padding-top: 2mm;
            text-align: center;
            font-family: "Times-Roman", serif;
            font-size: 8px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <header class="page-header">
        <table class="header-table">
            <tr>
                <td style="width: 34%;"><span class="brand">Liofilchem®</span></td>
                <td style="width: 34%;" class="document-title">
                    MONITORAGGIO MICROBIOLOGICO<br>
                    {{ mb_strtoupper($section->name) }}: CAMPIONAMENTO
                    @if (filled($section->description))
                        <div class="document-subtitle">{{ $section->description }}</div>
                    @endif
                </td>
                <td style="width: 25%;" class="document-code">
                    MOD 107 / D<br>
                    Revisione&nbsp; 4 &nbsp;del 30.03.2018
                </td>
                <td style="width: 7%;" class="sop">SOP 06</td>
            </tr>
        </table>
    </header>

    <footer class="page-footer">
        ©Questo documento è di proprietà della Liofilchem® s.r.l. che se ne riserva tutti i diritti.
    </footer>

    <table class="session-header">
        <tbody>
        <tr><td class="label">Operatore:</td><td>{{ data_get($header, 'operator_name', $firstCheck?->operator_name) }}</td></tr>
        <tr><td class="label">Data prelievo/Inizio incubazione:</td><td>{{ $formatDate($sampledOn) }}{{ filled($incubationStartedOn) ? ' / '.$formatDate($incubationStartedOn) : '' }}</td></tr>
        <tr><td class="label">Operatore CQ:</td><td>{{ data_get($header, 'cq_operator_name', $firstCheck?->cq_operator_name) }}</td></tr>
        <tr><td class="label">Lotto piastre:</td><td>{{ data_get($header, 'media_lot', $firstCheck?->media_lot) }}</td></tr>
        </tbody>
    </table>

    <table class="results">
        <thead>
        <tr>
            <th style="width: 5%;">ID</th>
            <th style="width: 31%;">Descrizione</th>
            <th style="width: 8%;">Ora</th>
            <th style="width: 14%;">Reparto</th>
            <th style="width: 12%;">I lettura<br>(72 h)<br>Incub. 20-25°C<br>(UFC/m3)</th>
            <th style="width: 12%;">Lettura finale<br>(48 h)<br>Incub. 30-35°C<br>(UFC/m3)</th>
            <th style="width: 9%;">Limite di<br>allarme<br>UFC/m3</th>
            <th style="width: 9%;">Limite di<br>azione<br>UFC/m3</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($checks as $check)
            <tr><td colspan="8" class="section-heading">{{ $check->section?->name ?? 'Sezione rimossa' }}</td></tr>
            @foreach ($check->pointResults->sortBy(fn ($result) => $result->point?->sort_order ?? 999999) as $result)
                @php
                    $point = $result->point;
                    $department = $point?->department?->name ?? '';
                    $isNegativeControl = str_contains(mb_strtolower($point?->title ?? ''), 'controllo negativo');
                    $isAmbient = str_contains(mb_strtolower($department), 'ambiente');
                    $isLaminar = str_contains(mb_strtolower($department), 'laminar');
                    $alertLimit = $isAmbient ? '50' : ($isLaminar && ! $isNegativeControl ? '<1' : '');
                    $actionLimit = $isAmbient ? '100' : ($isLaminar && ! $isNegativeControl ? '1' : '');
                    $operational = $result->is_operational === null ? '' : ($result->is_operational ? 'Operativo' : 'Non Operativo');
                    $finalReading = $result->readings->sortByDesc('reading_number')->first();
                @endphp
                <tr>
                    <td>{{ $point?->legacy_code }}</td>
                    <td class="description">{{ $point?->title ?? 'Punto rimosso' }}</td>
                    <td>{{ $result->sampled_at ? substr((string) $result->sampled_at, 0, 5) : '' }}</td>
                    <td>{{ $operational }}</td>
                    <td>{{ $formatReading($result, 1) }}</td>
                    <td>{{ $finalReading?->reading_number > 1 ? $finalReading->cfu_count : ($result->second_cfu_count ?? $result->cfu_count) }}</td>
                    <td>{{ $alertLimit }}</td>
                    <td>{{ $actionLimit }}</td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>

    <div class="notes">
        <strong>Note:</strong>
        @foreach ($checks->filter(fn ($check) => filled($check->notes)) as $check)
            <div>{{ $check->section?->name }}: {{ $check->notes }}</div>
        @endforeach
    </div>
    <table class="signatures">
        <tr><td colspan="2">Data lettura</td></tr>
        <tr><td colspan="2">Firma operatore</td></tr>
        <tr><td>Data</td><td>Controllo Qualità</td></tr>
    </table>
</body>
</html>
