<?php

namespace App\Http\Controllers;

use App\Models\MicrobiologicalCheck;
use App\Models\MicrobiologicalCheckPhaseLog;
use App\Models\MicrobiologicalCheckPhaseState;
use App\Models\MicrobiologicalCheckPoint;
use App\Models\MonitoringDepartment;
use App\Models\MonitoringSection;
use App\Models\SamplingOperator;
use App\Models\SamplingPoint;
use App\Models\SamplingSession;
use App\Models\SamplingUniform;
use App\Models\User;
use App\Services\OperatorPdf;
use App\Services\ProductionPdf;
use App\Services\WaterPdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    private const WATER_SESSION_FIELDS = [
        'sampled_on', 'incubation_started_on', 'incubation_finished_on', 'operator_name', 'cq_operator_name',
        'membrane_lot', 'bottle_sterilization_lot',
        'r2a_agar_lot', 'r2a_agar_expires_on',
        'coliform_agar_lot', 'coliform_agar_expires_on',
        'pseudomonas_cn_lot', 'pseudomonas_cn_expires_on',
        'slanetz_bartley_lot', 'slanetz_bartley_expires_on',
    ];

    private function sessionHeaderForSection(SamplingSession $session, MonitoringSection $section): array
    {
        return $section->environment === 'acque'
            ? array_intersect_key($session->header, array_flip(self::WATER_SESSION_FIELDS))
            : $session->header;
    }

    /**
     * Show all monitoring sections and their dynamic points.
     */
    public function index(Request $request): View
    {
        $menuItems = [
            ['key' => 'nuovo', 'label' => 'Nuovo campionamento'],
            ['key' => 'archivio', 'label' => 'Archivio campionamenti'],
        ];

        $adminMenuItems = [];

        if ($request->user()?->isAdmin()) {
            $adminMenuItems = [
                ['key' => 'gestione-sezioni', 'label' => 'Gestione reparti'],
                ['key' => 'gestione-reparti', 'label' => 'Gestione tipo di campionamento'],
                ['key' => 'gestione-punti', 'label' => 'Gestione punti campionamento'],
                ['key' => 'gestione-operatori', 'label' => 'Anagrafiche operatori'],
                ['key' => 'template-produzione', 'label' => 'Template PDF produzione'],
                ['key' => 'template-operatori', 'label' => 'Template PDF operatori'],
                ['key' => 'trend', 'label' => 'Trend'],
            ];
        }

        $allowedViews = collect(array_merge($menuItems, $adminMenuItems))->pluck('key')->all();
        $currentView = (string) $request->query('view', 'nuovo');

        if (! in_array($currentView, $allowedViews, true)) {
            $currentView = 'nuovo';
        }

        $samplingSessionId = null;
        if ($currentView === 'nuovo' && $request->user()?->isOperatore()) {
            $requestedSessionId = (string) $request->query('session', '');
            $samplingSessionId = Str::isUuid($requestedSessionId)
                ? $requestedSessionId
                : (string) Str::uuid();
        }

        $environmentLabels = [
            'produzione' => 'Produzione',
            'clean_room' => 'Clean room',
            'acque' => 'Acque',
            'operatori' => 'Operatori',
        ];

        $subEnvironmentLabels = [
            'clean_room' => [
                's1' => 'S1',
                's2' => 'S2',
                's3' => 'S3',
            ],
        ];

        $sampleKindLabels = [
            'air_active' => 'Aria attiva',
            'air_passive' => 'Aria passiva',
            'surface_contact' => 'Superficie contact plate',
            'surface_swab' => 'Superficie swab',
            'water' => 'Acqua',
        ];

        $includeInactivePoints = $request->user()?->isAdmin() && $currentView === 'gestione-punti';
        $includeInactiveSections = $request->user()?->isAdmin() && in_array($currentView, ['gestione-sezioni', 'gestione-reparti', 'gestione-operatori'], true);
        $includeDeletedDepartments = $request->user()?->isAdmin() && $currentView === 'gestione-reparti';

        $sections = MonitoringSection::query()
            ->when(! $includeInactiveSections, fn ($query) => $query->where('is_active', true))
            ->with('images')
            ->with(['departments' => function ($query) use ($includeDeletedDepartments) {
                if ($includeDeletedDepartments) {
                    $query->withTrashed();
                }

                $query->orderBy('sort_order')->orderBy('name');
            }])
            ->with(['samplingPoints' => function ($query) use ($includeInactivePoints) {
                if (! $includeInactivePoints) {
                    $query->where('is_active', true);
                }

                $query
                    ->with('department')
                    ->orderBy('sort_order');
            }])
            ->orderBy('sort_order')
            ->get();

        $availableEnvironments = collect(array_keys($environmentLabels));

        $currentEnvironment = (string) $request->query('env', 'produzione');
        if (! $availableEnvironments->contains($currentEnvironment)) {
            $currentEnvironment = (string) $availableEnvironments->first();
        }
        $samplingOperators = $currentEnvironment === 'operatori' && in_array($currentView, ['nuovo', 'gestione-operatori'], true)
            ? SamplingOperator::query()->orderBy('name')->get()
            : collect();
        $samplingUniforms = $currentEnvironment === 'operatori' && in_array($currentView, ['nuovo', 'gestione-operatori'], true)
            ? SamplingUniform::query()->orderBy('name')->get()
            : collect();

        $availableSubEnvironments = collect($subEnvironmentLabels[$currentEnvironment] ?? []);
        $currentSubEnvironment = null;
        $productionPhase = (string) $request->query('phase', 'sampling');

        if (! preg_match('/^(sampling|reading_[1-9][0-9]*)$/', $productionPhase)) {
            $productionPhase = 'sampling';
        }

        if ($availableSubEnvironments->isNotEmpty()) {
            $currentSubEnvironment = (string) $request->query('sub', (string) $availableSubEnvironments->keys()->first());

            if (! $availableSubEnvironments->has($currentSubEnvironment)) {
                $currentSubEnvironment = (string) $availableSubEnvironments->keys()->first();
            }
        }

        $filteredSections = $sections
            ->filter(function (MonitoringSection $section) use ($currentEnvironment, $currentSubEnvironment, $availableSubEnvironments): bool {
                $matchesEnvironment = (($section->environment ?: 'produzione') === $currentEnvironment);

                if (! $matchesEnvironment) {
                    return false;
                }

                if ($availableSubEnvironments->isEmpty()) {
                    return true;
                }

                return ($section->sub_environment ?: null) === $currentSubEnvironment;
            })
            ->values();

        $maximumReadings = max(1, (int) $filteredSections
            ->flatMap(fn (MonitoringSection $section) => $section->departments)
            ->max('readings_count'));
        $productionPhases = ['sampling' => 'Fase campionamento'];

        foreach (range(1, $maximumReadings) as $readingNumber) {
            $productionPhases["reading_{$readingNumber}"] = "Lettura {$readingNumber}";
        }

        if (! array_key_exists($productionPhase, $productionPhases)) {
            $productionPhase = 'sampling';
        }

        $samplingSession = null;
        if ($samplingSessionId) {
            $samplingSession = SamplingSession::query()
                ->whereKey($samplingSessionId)
                ->where('environment', $currentEnvironment)
                ->where('sub_environment', $currentSubEnvironment)
                ->first();
        }

        $archiveFrom = $request->query('archive_from');
        $archiveTo = $request->query('archive_to');
        $archivePerPage = (int) $request->query('archive_per_page', 20);
        $archiveStatus = $request->user()?->isAdmin() && $request->query('archive_status') === 'deleted'
            ? 'deleted'
            : 'active';
        $archiveReadingsOnly = $currentEnvironment === 'produzione'
            && $request->boolean('archive_readings_only');

        if (! in_array($archivePerPage, [10, 20, 50, 100], true)) {
            $archivePerPage = 20;
        }

        $archiveChecks = collect();
        $archiveChecksBySession = collect();
        $archiveSessionChecks = collect();
        $archiveSamplingCorrectionsByCheck = collect();
        $archiveSessions = collect();
        $editingCheck = null;
        if ($currentView === 'archivio') {
            $archiveQuery = MicrobiologicalCheck::query()
                ->with([
                    'section:id,name,environment,sub_environment',
                    'section.departments:id,monitoring_section_id,readings_count',
                    'author:id,name',
                    'phaseStates',
                ])
                ->withCount('pointResults')
                ->whereHas('section', function ($query) use ($currentEnvironment, $currentSubEnvironment, $availableSubEnvironments): void {
                    $query
                        ->where('is_active', true)
                        ->where(function ($envQuery) use ($currentEnvironment): void {
                            $envQuery
                                ->where('environment', $currentEnvironment)
                                ->orWhere(function ($legacyQuery) use ($currentEnvironment): void {
                                    if ($currentEnvironment === 'produzione') {
                                        $legacyQuery->whereNull('environment');
                                    }
                                });
                        });

                    if ($availableSubEnvironments->isNotEmpty()) {
                        $query->where('sub_environment', $currentSubEnvironment);
                    }
                })
                ->orderByDesc('sampled_on')
                ->orderByDesc('id');

            if ($request->user()?->isAdmin()) {
                $archiveQuery
                    ->withTrashed()
                    ->with(['phaseLogs.performedBy:id,name', 'deletedBy:id,name']);

                if ($archiveStatus === 'deleted') {
                    $archiveQuery->onlyTrashed();
                } else {
                    $archiveQuery->withoutTrashed();
                }
            }

            if ($currentEnvironment === 'acque') {
                $archiveQuery->with(['pointResults.point']);
            }

            if ($archiveReadingsOnly) {
                $archiveQuery->where(function ($query): void {
                    foreach ([
                        ['sampling', 'sampling_completed_signature', 'sampling_completed_by_user_id'],
                        ['reading_1', 'first_reading_completed_signature', 'first_reading_completed_by_user_id'],
                        ['reading_2', 'second_reading_completed_signature', 'second_reading_completed_by_user_id'],
                    ] as [$phase, $signatureColumn, $signerColumn]) {
                        $query->orWhere(function ($missingPhaseQuery) use ($phase, $signatureColumn, $signerColumn): void {
                            $missingPhaseQuery
                                ->whereNull($signatureColumn)
                                ->whereNull($signerColumn)
                                ->whereDoesntHave('phaseStates', function ($phaseQuery) use ($phase): void {
                                    $phaseQuery
                                        ->where('phase', $phase)
                                        ->where(function ($signedQuery): void {
                                            $signedQuery
                                                ->whereNotNull('signed_at')
                                                ->orWhereNotNull('signed_by_user_id');
                                        });
                                });
                        });
                    }
                });
            }

            if (filled($archiveFrom)) {
                $archiveQuery->whereDate('sampled_on', '>=', $archiveFrom);
            }

            if (filled($archiveTo)) {
                $archiveQuery->whereDate('sampled_on', '<=', $archiveTo);
            }

            $archiveDateQuery = (clone $archiveQuery)
                ->reorder()
                ->select('sampled_on')
                ->groupBy('sampled_on')
                ->orderByDesc('sampled_on');

            $archiveCurrentPage = LengthAwarePaginator::resolveCurrentPage();
            $archiveDates = (clone $archiveDateQuery)
                ->forPage($archiveCurrentPage, $archivePerPage)
                ->pluck('sampled_on');
            $archiveChecks = new LengthAwarePaginator(
                $archiveDates,
                (clone $archiveDateQuery)->get()->count(),
                $archivePerPage,
                $archiveCurrentPage,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );

            $archiveChecksBySession = (clone $archiveQuery)
                ->whereIn('sampled_on', $archiveDates)
                ->get()
                ->groupBy(fn (MicrobiologicalCheck $check) => (string) $check->sampled_on);

            $sessionIds = $archiveChecksBySession->flatten()->pluck('sampling_session_id')->filter()->unique();
            $archiveSessions = SamplingSession::query()->whereIn('id', $sessionIds)->get()->keyBy('id');
            $allSessionChecks = MicrobiologicalCheck::withTrashed()
                ->whereIn('sampling_session_id', $sessionIds)
                ->with(['section.departments', 'phaseStates'])
                ->when($request->user()?->isAdmin(), fn ($query) => $query->with('phaseLogs.performedBy'))
                ->orderBy('id')->get();
            $archiveSessionChecks = $allSessionChecks->groupBy('sampling_session_id');
            if ($request->user()?->isAdmin()) {
                $checkIds = $archiveChecksBySession->flatten()->pluck('id')->merge($allSessionChecks->pluck('id'))->unique();
                $archiveSamplingCorrectionsByCheck = DB::table('sampling_field_corrections as corrections')
                    ->join('sampling_field_locks as locks', 'locks.id', '=', 'corrections.sampling_field_lock_id')
                    ->join('sampling_points as points', 'points.id', '=', 'locks.sampling_point_id')
                    ->leftJoin('users', 'users.id', '=', 'corrections.corrected_by_user_id')
                    ->whereIn('locks.microbiological_check_id', $checkIds)
                    ->select('locks.microbiological_check_id', 'locks.field', 'points.title as point_title',
                        'users.name as user_name', 'corrections.corrected_by_user_id', 'corrections.old_value',
                        'corrections.new_value', 'corrections.reason', 'corrections.created_at')
                    ->orderByDesc('corrections.created_at')
                    ->orderByDesc('corrections.id')
                    ->get()->groupBy('microbiological_check_id');
            }
        }

        $editingCheckId = $request->query('edit_check');
        if ($currentView === 'nuovo' && filled($editingCheckId)) {
            $editingCheck = MicrobiologicalCheck::query()
                ->with(['pointResults.readings', 'phaseStates.signer:id,name'])
                ->whereKey($editingCheckId)
                ->first();

            if ($editingCheck) {
                $editingSection = $sections->firstWhere('id', $editingCheck->monitoring_section_id);

                $matchesEnvironment = $editingSection
                    && (($editingSection->environment ?: 'produzione') === $currentEnvironment)
                    && ($availableSubEnvironments->isEmpty() || (($editingSection->sub_environment ?: null) === $currentSubEnvironment));

                if (! $matchesEnvironment) {
                    $editingCheck = null;
                } else {
                    $samplingSessionId = $editingCheck->sampling_session_id;
                    $samplingSession = SamplingSession::query()->find($samplingSessionId);
                }
            }
        }

        $sessionChecksBySection = collect();
        $samplingFieldLocksByCheck = collect();
        $hasDeletedSessionSections = false;
        if ($currentView === 'nuovo' && $samplingSessionId && $samplingSession) {
            $sessionChecksBySection = MicrobiologicalCheck::query()
                ->with(['pointResults.readings', 'phaseStates.signer:id,name'])
                ->where('sampling_session_id', $samplingSessionId)
                ->get()
                ->keyBy('monitoring_section_id');
            $samplingFieldLocksByCheck = DB::table('sampling_field_locks')
                ->whereIn('microbiological_check_id', $sessionChecksBySection->pluck('id'))
                ->get()
                ->groupBy('microbiological_check_id');

            if ($sessionChecksBySection->isEmpty() && $this->sessionHasOnlyDeletedChecks($samplingSessionId)) {
                $hasDeletedSessionSections = true;
                $filteredSections = collect();
            } elseif (in_array($currentEnvironment, ['produzione', 'clean_room', 'operatori'], true)) {
                $deletedSectionIds = $this->deletedSessionSectionIds($samplingSessionId);
                $hasDeletedSessionSections = $deletedSectionIds !== [];
                $filteredSections = $filteredSections->reject(fn (MonitoringSection $section) => in_array($section->id, $deletedSectionIds, true))->values();
            }
        }
        $samplingSessionHeaderLocked = $samplingSessionId
            && $this->samplingSessionHeaderIsLocked($samplingSessionId);

        $trendEnvironments = collect($request->query('trend_environments', [$currentEnvironment]))
            ->filter(fn ($environment) => is_string($environment) && array_key_exists($environment, $environmentLabels))
            ->unique()
            ->values();
        if ($trendEnvironments->isEmpty()) {
            $trendEnvironments = collect([$currentEnvironment]);
        }

        $trendFrom = $request->query('trend_from', Carbon::now()->subDays(90)->toDateString());
        $trendTo = $request->query('trend_to', Carbon::now()->toDateString());
        if (! filled($trendFrom) || ! filled($trendTo) || $trendFrom > $trendTo) {
            $trendFrom = Carbon::now()->subDays(90)->toDateString();
            $trendTo = Carbon::now()->toDateString();
        }

        $trendAvailablePoints = collect();
        $trendPointIds = collect($request->query('trend_points', []))
            ->map(fn ($pointId) => (int) $pointId)
            ->filter()
            ->unique()
            ->values();
        $loadedTrendEnvironments = collect($request->query('trend_loaded_environments', []))
            ->filter(fn ($environment) => is_string($environment) && array_key_exists($environment, $environmentLabels))
            ->unique()
            ->values();
        $trendSeries = ['labels' => [], 'datasets' => []];

        if ($currentView === 'trend' && $request->user()?->isAdmin()) {
            $trendAvailablePoints = SamplingPoint::query()
                ->with('section:id,name,environment')
                ->where('is_active', true)
                ->whereHas('section', function ($query) use ($trendEnvironments): void {
                    $query->where('is_active', true)
                        ->whereIn('environment', $trendEnvironments);
                })
                ->orderBy('monitoring_section_id')
                ->orderBy('sort_order')
                ->get();

            $trendPointIds = $trendPointIds
                ->intersect($trendAvailablePoints->pluck('id'))
                ->values();

            $newlySelectedEnvironments = $trendEnvironments->diff($loadedTrendEnvironments);
            if ($newlySelectedEnvironments->isNotEmpty()) {
                $trendPointIds = $trendPointIds
                    ->merge($trendAvailablePoints
                        ->filter(fn (SamplingPoint $point) => $newlySelectedEnvironments->contains($point->section?->environment ?: 'produzione'))
                        ->pluck('id'))
                    ->unique()
                    ->values();
            }

            if ($trendPointIds->isNotEmpty()) {
                $trendResults = MicrobiologicalCheckPoint::query()
                    ->with([
                        'check:id,sampled_on,deleted_at',
                        'point:id,title,sample_kind,monitoring_section_id',
                        'point.section:id,name,environment',
                        'readings:id,microbiological_check_point_id,reading_number,cfu_count',
                    ])
                    ->whereIn('sampling_point_id', $trendPointIds)
                    ->whereHas('check', function ($query) use ($trendFrom, $trendTo): void {
                        $query->whereBetween('sampled_on', [$trendFrom, $trendTo]);
                    })
                    ->get()
                    ->filter(fn (MicrobiologicalCheckPoint $result) => $result->check && ! $result->check->trashed())
                    ->sortBy(fn (MicrobiologicalCheckPoint $result) => $result->check->sampled_on);

                $measurements = [
                    'cfu_count' => 'UFC',
                    'first_cfu_count' => 'Lettura 1',
                    'second_cfu_count' => 'Lettura 2',
                    'aerobic_plate_cfu' => 'Aerobi UFC/piastra',
                    'aerobic_cfu_per_ml' => 'Aerobi UFC/ml',
                    'r2a_cfu_per_ml' => 'R2A UFC/ml',
                    'coliform_plate_cfu' => 'Coliformi UFC/piastra',
                    'coliform_confirmed_cfu' => 'Coliformi UFC confermate',
                    'coliform_cfu_per_100ml' => 'Coliformi UFC/100 ml',
                    'coliform_cfu_per_ml' => 'Coliformi UFC/ml',
                    'pseudomonas_plate_cfu' => 'Pseudomonas UFC/piastra',
                    'pseudomonas_confirmed_cfu' => 'Pseudomonas UFC confermate',
                    'pseudomonas_cfu_per_100ml' => 'Pseudomonas UFC/100 ml',
                    'pseudomonas_cfu_per_ml' => 'Pseudomonas UFC/ml',
                    'enterococci_plate_cfu' => 'Enterococchi UFC/piastra',
                    'enterococci_confirmed_cfu' => 'Enterococchi UFC confermate',
                    'enterococci_cfu_per_100ml' => 'Enterococchi UFC/100 ml',
                    'enterococci_cfu_per_ml' => 'Enterococchi UFC/ml',
                    'ph_value' => 'pH',
                ];
                $seriesByLabel = [];

                foreach ($trendResults as $result) {
                    $date = Carbon::parse($result->check->sampled_on)->toDateString();
                    $pointLabel = ($result->point->section?->name ?: 'Sezione').' - '.$result->point->title;

                    foreach ($result->readings as $reading) {
                        if ($reading->cfu_count === null) {
                            continue;
                        }

                        $seriesByLabel["{$pointLabel} - Lettura {$reading->reading_number}"][$date] = (float) $reading->cfu_count;
                    }

                    foreach ($measurements as $column => $label) {
                        $value = $result->{$column};
                        if ($value === null || $value === '' || ! is_numeric($value)) {
                            continue;
                        }

                        $seriesByLabel["{$pointLabel} - {$label}"][$date] = (float) $value;
                    }
                }

                $labels = collect($seriesByLabel)
                    ->flatMap(fn (array $series) => array_keys($series))
                    ->unique()
                    ->sort()
                    ->values();
                $palette = ['#12706b', '#d8702f', '#426f94', '#8b4f2f', '#6c8f3f', '#a33e65', '#6b5c98', '#1f7a75'];

                $trendSeries = [
                    'labels' => $labels->map(fn ($date) => Carbon::parse($date)->format('d/m/Y'))->all(),
                    'datasets' => collect($seriesByLabel)->values()->map(function (array $series, int $index) use ($seriesByLabel, $labels, $palette): array {
                        $label = array_keys($seriesByLabel)[$index];

                        return [
                            'label' => $label,
                            'data' => $labels->map(fn ($date) => $series[$date] ?? null)->all(),
                            'borderColor' => $palette[$index % count($palette)],
                            'backgroundColor' => $palette[$index % count($palette)],
                        ];
                    })->all(),
                ];
            }
        }

        return view('monitoraggi.index', [
            'menuItems' => $menuItems,
            'adminMenuItems' => $adminMenuItems,
            'currentView' => $currentView,
            'environmentLabels' => $environmentLabels,
            'availableEnvironments' => $availableEnvironments,
            'currentEnvironment' => $currentEnvironment,
            'availableSubEnvironments' => $availableSubEnvironments,
            'currentSubEnvironment' => $currentSubEnvironment,
            'productionPhases' => $productionPhases,
            'productionPhase' => $productionPhase,
            'sampleKindLabels' => $sampleKindLabels,
            'sections' => $sections,
            'filteredSections' => $filteredSections,
            'archiveChecks' => $archiveChecks,
            'archiveChecksBySession' => $archiveChecksBySession,
            'archiveSessionChecks' => $archiveSessionChecks,
            'archiveSamplingCorrectionsByCheck' => $archiveSamplingCorrectionsByCheck,
            'archiveSessions' => $archiveSessions,
            'archiveFrom' => $archiveFrom,
            'archiveTo' => $archiveTo,
            'archivePerPage' => $archivePerPage,
            'archiveStatus' => $archiveStatus,
            'archiveReadingsOnly' => $archiveReadingsOnly,
            'editingCheck' => $editingCheck,
            'sessionChecksBySection' => $sessionChecksBySection,
            'samplingFieldLocksByCheck' => $samplingFieldLocksByCheck,
            'hasDeletedSessionSections' => $hasDeletedSessionSections,
            'samplingSessionId' => $samplingSessionId,
            'samplingSession' => $samplingSession,
            'samplingSessionHeaderLocked' => $samplingSessionHeaderLocked,
            'trendEnvironments' => $trendEnvironments,
            'trendFrom' => $trendFrom,
            'trendTo' => $trendTo,
            'trendAvailablePoints' => $trendAvailablePoints,
            'trendPointIds' => $trendPointIds,
            'trendSeries' => $trendSeries,
            'samplingOperators' => $samplingOperators,
            'samplingUniforms' => $samplingUniforms,
            'productionPdfRevisions' => $currentView === 'template-produzione'
                ? DB::table('production_pdf_revisions')->select('id', 'revision', 'revision_date', 'created_by_name', 'created_at')->orderByDesc('id')->get()
                : collect(),
            'operatorPdfRevisions' => $currentView === 'template-operatori'
                ? DB::table('operator_pdf_revisions')->select('id', 'revision', 'revision_date', 'created_by_name', 'created_at')->orderByDesc('id')->get()
                : collect(),
        ]);
    }

    public function downloadWaterCheckPdf(MicrobiologicalCheck $check, WaterPdf $pdf): Response
    {
        $check->load(['section', 'pointResults.point', 'phaseStates']);
        abort_unless($check->section?->environment === 'acque', 404);

        $session = $check->sampling_session_id
            ? SamplingSession::query()->where('environment', 'acque')->find($check->sampling_session_id)
            : null;

        return response($pdf->render($check, $session), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="monitoraggio-acque-'.$check->id.'.pdf"',
        ]);
    }

    public function downloadOperatorCheckPdf(MicrobiologicalCheck $check, OperatorPdf $pdf): Response
    {
        $check->load(['section.samplingPoints', 'sampledOperator', 'pointResults.readings', 'phaseStates.signer']);
        abort_unless($check->section?->environment === 'operatori', 404);

        $session = $check->sampling_session_id
            ? SamplingSession::query()->where('environment', 'operatori')->find($check->sampling_session_id)
            : null;
        $contents = $pdf->render([
            'check' => $check,
            'session' => $session,
            'closedBy' => $session?->closed_by_user_id ? User::query()->find($session->closed_by_user_id) : null,
        ]);

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="monitoraggio-operatori-'.$check->id.'.pdf"',
        ]);
    }

    public function downloadProductionSessionPdf(SamplingSession $session, ProductionPdf $pdf): Response
    {
        abort_unless($session->environment === 'produzione', 404);

        $checks = MicrobiologicalCheck::query()
            ->where('sampling_session_id', $session->id)
            ->whereHas('section', fn ($query) => $query
                ->where(function ($environmentQuery): void {
                    $environmentQuery
                        ->where('environment', 'produzione')
                        ->orWhereNull('environment');
                }))
            ->with([
                'section',
                'pointResults.point.department',
                'pointResults.readings',
                'phaseStates.signer',
            ])
            ->orderBy('monitoring_section_id')
            ->get();

        abort_if($checks->isEmpty(), 404);

        $sections = MonitoringSection::query()
            ->where(fn ($query) => $query->where('environment', 'produzione')->orWhereNull('environment'))
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $checks->pluck('monitoring_section_id')))
            ->with('samplingPoints.department')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $contents = $pdf->render([
            'session' => $session,
            'checks' => $checks,
            'sections' => $sections,
            'closedBy' => $session->closed_by_user_id ? User::query()->find($session->closed_by_user_id) : null,
        ]);

        $sampledOn = data_get($session->header, 'sampled_on') ?: $checks->first()->sampled_on;

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="monitoraggio-produzione-'.Carbon::parse($sampledOn)->format('Y-m-d').'.pdf"',
        ]);
    }

    /**
     * Store one section form submission.
     */
    public function store(Request $request, MonitoringSection $section): RedirectResponse
    {
        if (! $request->user() || ! $request->user()->isOperatore()) {
            abort(403, 'Solo un operatore puo compilare e salvare il campionamento.');
        }

        $samplingSession = $this->sessionForSection($request, $section);
        $request->merge(array_merge($request->all(), $this->sessionHeaderForSection($samplingSession, $section)));

        $pointCollection = $section->samplingPoints()
            ->with('department')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $this->normalizeTimeInputs($request, $pointCollection);
        $data = $request->validate($this->buildCheckRules($pointCollection, $section->environment === 'acque'));
        $userId = (int) Auth::id();
        $isPhasedEnvironment = $this->isPhasedEnvironment($section);
        $samplingSessionId = $samplingSession->id;

        if ($isPhasedEnvironment) {
            $this->ensureProductionPhaseCanBeAccessed($data, $section);
        }

        $checkId = DB::transaction(function () use ($data, $pointCollection, $section, $userId, $isPhasedEnvironment, $samplingSessionId): int {
            $this->lockAndEnsureSessionOpen($samplingSessionId);
            $existingChecks = MicrobiologicalCheck::query()
                ->where('sampling_session_id', $samplingSessionId)
                ->where('monitoring_section_id', $section->id)
                ->lockForUpdate()->get();
            foreach ($existingChecks as $existingCheck) {
                $this->ensureCheckIsOpen($existingCheck);
            }
            if ($isPhasedEnvironment && $existingChecks->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'sampling_session_id' => 'Esiste già un campionamento per questa sezione nella sessione.',
                ]);
            }
            $check = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id,
                'sampling_session_id' => $samplingSessionId,
                'sampled_on' => $data['sampled_on'],
                'product_batch' => in_array($section->environment, ['clean_room', 'operatori'], true) ? ($data['product_batch'] ?? null) : null,
                'media_lot' => $section->environment === 'operatori' ? ($data['media_lot'] ?? null) : null,
                'cq_operator_name' => $section->environment === 'operatori' ? ($data['cq_operator_name'] ?? null) : null,
                'sampled_operator_id' => $section->environment === 'operatori' ? ($data['sampled_operator_id'] ?? null) : null,
                'operator_uniform' => $section->environment === 'operatori' ? ($data['operator_uniform'] ?? null) : null,
                'created_by_user_id' => $userId,
            ]);

            $this->persistCheck($check, $data, $pointCollection);
            if ($isPhasedEnvironment) {
                $this->signProductionPhase($check, $data, $userId);
                $this->recordProductionPhaseLog($check, $data, $userId);
            }

            return $check->id;
        });

        return redirect()
            ->route('monitoraggi.index', array_filter([
                'view' => 'nuovo',
                'env' => $section->environment ?: 'produzione',
                'sub' => $section->sub_environment ?: null,
                'phase' => $data['entry_phase'] ?? null,
                'edit_check' => $checkId,
                'session' => $samplingSessionId,
            ]))
            ->with('status', "Sezione '{$section->name}' salvata con successo.");
    }

    public function updateSamplingSession(Request $request, string $session): RedirectResponse
    {
        if (! $request->user() || ! $request->user()->isOperatore()) {
            abort(403, 'Solo un operatore puo compilare il campionamento.');
        }

        $rules = $this->buildCheckRules(collect());
        unset($rules['points']);
        $rules['sampling_session_id'] = ['required', 'uuid'];
        $environment = (string) $request->input('environment');
        if ($environment === 'operatori') {
            $rules['operator_section'] = [
                'required',
                'integer',
                Rule::exists('monitoring_sections', 'id')->where('environment', 'operatori')->where('is_active', true),
            ];
        }
        $data = $request->validate($rules);

        if ($data['sampling_session_id'] !== $session) {
            abort(404);
        }

        if ($this->sessionHasOnlyDeletedChecks($session)) {
            return redirect()->back()->withErrors([
                'sampling_session_id' => 'La sessione eliminata deve essere ripristinata da un admin prima di essere modificata.',
            ]);
        }

        return DB::transaction(fn () => $this->saveSamplingSessionHeader($request, $session, $environment, $data));
    }

    private function saveSamplingSessionHeader(Request $request, string $session, string $environment, array $data): RedirectResponse
    {
        SamplingSession::query()->whereKey($session)->lockForUpdate()->first();
        MicrobiologicalCheck::query()->where('sampling_session_id', $session)->lockForUpdate()->get();
        if ($this->samplingSessionHeaderIsLocked($session)) {
            return redirect()->back()->withErrors([
                'sampling_session_id' => $environment === 'operatori'
                    ? 'L’intestazione non puo essere modificata dopo il salvataggio della fase di campionamento.'
                    : 'L’intestazione non puo essere modificata dopo la firma del campionamento o la chiusura di una sezione.',
            ]);
        }

        $subEnvironment = $request->input('sub_environment') ?: null;

        $header = $this->checkHeaderPayload($data);
        $sessionHeader = $header;
        if ($environment === 'acque') {
            $header = array_intersect_key($header, array_flip(self::WATER_SESSION_FIELDS));
            $existingSession = SamplingSession::query()->find($session);
            $sessionHeader = array_merge($existingSession?->header ?? [], $header);
        } elseif ($environment === 'operatori') {
            $operatorHeaderFields = [
                'sampled_on',
                'cq_operator_name',
                'product_batch',
                'media_lot',
                'sampled_operator_id',
                'operator_uniform',
            ];
            $header = array_intersect_key($header, array_flip($operatorHeaderFields));
            $existingSession = SamplingSession::query()->find($session);
            $sessionHeader = array_merge($existingSession?->header ?? [], $header, [
                'operator_section' => (int) $data['operator_section'],
            ]);
        }

        SamplingSession::query()->updateOrCreate(
            ['id' => $session],
            [
                'environment' => $environment,
                'sub_environment' => $subEnvironment,
                'header' => $sessionHeader,
                'created_by_user_id' => $request->user()->id,
            ]
        );

        MicrobiologicalCheck::query()
            ->where('sampling_session_id', $session)
            ->update($header);

        return redirect()->route('monitoraggi.index', array_filter([
            'view' => 'nuovo',
            'env' => $environment,
            'sub' => $subEnvironment,
            'session' => $session,
            'operator_section' => $environment === 'operatori' ? $request->input('operator_section') : null,
        ]))->with('status', 'Intestazione della sessione salvata.');
    }

    /**
     * Save a sampling phase for a session, scoped to one section for operators.
     */
    public function updateSamplingSessionPhase(Request $request, SamplingSession $session): RedirectResponse
    {
        if (! $request->user() || ! $request->user()->isOperatore()) {
            abort(403, 'Solo un operatore puo compilare il campionamento.');
        }
        if ($session->closed_at) {
            throw ValidationException::withMessages(['check' => 'La sessione è chiusa: deve essere riaperta da un admin.']);
        }

        if ($this->sessionHasOnlyDeletedChecks($session->id)) {
            throw ValidationException::withMessages([
                'sampling_session_id' => 'La sessione eliminata deve essere ripristinata da un admin prima di essere modificata.',
            ]);
        }

        $operatorSectionId = null;
        if ($session->environment === 'operatori') {
            $operatorSectionId = (int) ($session->header['operator_section'] ?? 0);
            if (! $operatorSectionId) {
                throw ValidationException::withMessages([
                    'operator_section' => 'Salva l’intestazione e seleziona un reparto prima di compilare la fase.',
                ]);
            }

            $request->validate([
                'operator_section' => ['required', 'integer', Rule::in([$operatorSectionId])],
            ]);

            if (MicrobiologicalCheck::query()
                ->where('sampling_session_id', $session->id)
                ->where('monitoring_section_id', '!=', $operatorSectionId)
                ->exists()) {
                throw ValidationException::withMessages([
                    'checks' => 'Questa registrazione contiene già dati di più reparti e non può essere modificata come una singola registrazione.',
                ]);
            }
        }

        $phase = (string) $request->validate([
            'entry_phase' => ['required', 'regex:/^(sampling|reading_[1-9][0-9]*)$/'],
            'checks' => ['required', 'array'],
            'sign_phase' => ['nullable', 'boolean'],
            'reopen_phase' => ['nullable', 'boolean'],
            'reopening_reason' => ['required_if:reopen_phase,1', 'nullable', 'string', 'max:1000'],
            'correction_reason' => ['nullable', 'string', 'max:1000'],
        ])['entry_phase'];
        $checksInput = $request->input('checks');
        $isReopening = $request->boolean('reopen_phase');
        $deletedSectionIds = $this->deletedSessionSectionIds($session->id);
        if (array_intersect(array_map('intval', array_keys($checksInput)), $deletedSectionIds)) {
            throw ValidationException::withMessages([
                'checks' => 'Una sezione eliminata deve essere ripristinata da un admin prima di essere modificata.',
            ]);
        }
        if ($operatorSectionId && array_diff(array_map('intval', array_keys($checksInput)), [$operatorSectionId])) {
            throw ValidationException::withMessages([
                'checks' => 'Ogni registrazione Operatori può contenere dati di un solo reparto.',
            ]);
        }

        $sections = MonitoringSection::query()
            ->where('is_active', true)
            ->whereNotIn('id', $deletedSectionIds)
            ->when($operatorSectionId, fn ($query) => $query->whereKey($operatorSectionId))
            ->where(function ($query) use ($session): void {
                $query->where('environment', $session->environment);

                if ($session->environment === 'produzione') {
                    $query->orWhereNull('environment');
                }
            })
            ->where('sub_environment', $session->sub_environment)
            ->with(['samplingPoints' => function ($query) {
                $query->with('department')->where('is_active', true)->orderBy('sort_order');
            }])
            ->orderBy('sort_order')
            ->get();

        $readingNumber = $this->readingNumber($phase);
        if ($readingNumber) {
            $sections = $sections->filter(
                fn (MonitoringSection $section) => $readingNumber <= max(1, (int) $section->departments->max('readings_count'))
            )->values();
        }

        $lockedChecks = MicrobiologicalCheck::query()
            ->where('sampling_session_id', $session->id)
            ->whereHas('phaseStates', function ($query) use ($phase): void {
                $query
                    ->where('phase', $phase)
                    ->whereNotNull('signed_by_user_id')
                    ->whereNull('reopened_at');
            })
            ->with(['phaseStates' => function ($query) use ($phase): void {
                $query->where('phase', $phase);
            }])
            ->get();

        $lockedSectionIds = $lockedChecks->pluck('monitoring_section_id');
        $reopenableSectionIds = $lockedChecks
            ->filter(fn (MicrobiologicalCheck $check) => (int) $check->phaseStates->first()?->signed_by_user_id === (int) $request->user()->id)
            ->pluck('monitoring_section_id');

        $sections = $isReopening
            ? $sections->filter(fn (MonitoringSection $section) => $reopenableSectionIds->contains($section->id))->values()
            : $sections->reject(fn (MonitoringSection $section) => $lockedSectionIds->contains($section->id))->values();

        if ($sections->isEmpty()) {
            return redirect()->back()->withErrors([
                'entry_phase' => $isReopening
                    ? ($operatorSectionId
                        ? 'Non ci sono firme tue per il reparto selezionato da riaprire.'
                        : 'Non ci sono sezioni firmate da te da riaprire per la fase selezionata.')
                    : ($operatorSectionId
                        ? 'La fase selezionata è già firmata per il reparto. Riaprilo per modificarlo.'
                        : 'La fase selezionata è già firmata per tutte le sezioni della sessione. Riapri la sezione da modificare.'),
            ]);
        }

        foreach ($sections as $section) {
            if (! array_key_exists($section->id, $checksInput)) {
                throw ValidationException::withMessages([
                    'checks' => "Mancano i dati per la sezione '{$section->name}'.",
                ]);
            }
        }

        $userId = (int) Auth::id();
        $firstCheckId = DB::transaction(function () use ($sections, $checksInput, $session, $phase, $request, $userId, $isReopening): int {
            $this->lockAndEnsureSessionOpen($session->id);
            $firstCheckId = 0;

            foreach ($sections as $section) {
                $sectionRequest = Request::create('/', 'POST', array_merge(
                    $checksInput[$section->id],
                    [
                        'sampling_session_id' => $session->id,
                        'entry_phase' => $phase,
                        'sign_phase' => $request->boolean('sign_phase'),
                        'reopen_phase' => $isReopening,
                        'reopening_reason' => $request->input('reopening_reason'),
                        'correction_reason' => $request->input('correction_reason'),
                    ],
                    $session->header
                ));
                $pointCollection = $section->samplingPoints;
                $this->normalizeTimeInputs($sectionRequest, $pointCollection);
                $data = $sectionRequest->validate($this->buildCheckRules($pointCollection));
                $check = MicrobiologicalCheck::query()
                    ->where('sampling_session_id', $session->id)
                    ->where('monitoring_section_id', $section->id)
                    ->lockForUpdate()
                    ->first();

                if ($check) {
                    $this->ensureCheckIsOpen($check);
                }
                $this->ensureProductionPhaseCanBeAccessed($data, $section, $check);

                if (! $check) {
                    $check = MicrobiologicalCheck::query()->create([
                        'monitoring_section_id' => $section->id,
                        'sampling_session_id' => $session->id,
                        'sampled_on' => $data['sampled_on'],
                        'product_batch' => in_array($section->environment, ['clean_room', 'operatori'], true) ? ($data['product_batch'] ?? null) : null,
                        'media_lot' => $section->environment === 'operatori' ? ($data['media_lot'] ?? null) : null,
                        'cq_operator_name' => $section->environment === 'operatori' ? ($data['cq_operator_name'] ?? null) : null,
                        'sampled_operator_id' => $section->environment === 'operatori' ? ($data['sampled_operator_id'] ?? null) : null,
                        'operator_uniform' => $section->environment === 'operatori' ? ($data['operator_uniform'] ?? null) : null,
                        'created_by_user_id' => $userId,
                    ]);
                }

                $shouldReopenPhase = $this->ensureProductionPhaseCanBeWritten($data, $check, $userId);
                if ($shouldReopenPhase) {
                    $this->reopenProductionPhase($check, $data, $userId);
                    $this->recordProductionPhaseLog($check, $data, $userId, 'reopened');
                } else {
                    $this->persistCheck($check, $data, $pointCollection);
                    $this->signProductionPhase($check, $data, $userId);
                    $this->recordProductionPhaseLog($check, $data, $userId);
                }

                $firstCheckId = $firstCheckId ?: $check->id;
            }

            return $firstCheckId;
        });

        return redirect()->route('monitoraggi.index', array_filter([
            'view' => 'nuovo',
            'env' => $session->environment,
            'sub' => $session->sub_environment,
            'phase' => $phase,
            'edit_check' => $firstCheckId,
            'session' => $session->id,
            'operator_section' => $operatorSectionId,
        ]))->with('status', $operatorSectionId
            ? 'Fase salvata per il reparto selezionato.'
            : 'Fase salvata per tutti i reparti della sessione.');
    }

    /**
     * Update an existing saved check.
     */
    public function updateCheck(
        Request $request,
        MonitoringSection $section,
        MicrobiologicalCheck $check
    ): RedirectResponse {
        if (! $request->user() || ! $request->user()->isOperatore()) {
            abort(403, 'Solo un operatore puo modificare il campionamento.');
        }

        if ((int) $check->monitoring_section_id !== (int) $section->id) {
            abort(404, 'Campionamento non coerente con la sezione richiesta.');
        }

        return DB::transaction(fn () => $this->updateOpenCheck($request, $section, $check));
    }

    private function updateOpenCheck(Request $request, MonitoringSection $section, MicrobiologicalCheck $check): RedirectResponse
    {
        if ($check->sampling_session_id) {
            $this->lockAndEnsureSessionOpen($check->sampling_session_id);
        }
        $check = MicrobiologicalCheck::query()->whereKey($check->id)->lockForUpdate()->firstOrFail();
        $this->ensureCheckIsOpen($check);

        $samplingSession = SamplingSession::query()->find($check->sampling_session_id);
        if ($samplingSession) {
            $request->merge(array_merge($request->all(), $this->sessionHeaderForSection($samplingSession, $section)));
        }

        $pointCollection = $section->samplingPoints()
            ->with('department')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $this->normalizeTimeInputs($request, $pointCollection);
        $data = $request->validate($this->buildCheckRules($pointCollection, $section->environment === 'acque'));

        $isPhasedEnvironment = $this->isPhasedEnvironment($section);

        if ($isPhasedEnvironment && ! empty($data['save_header']) && ! empty($data['entry_phase'])) {
            $this->persistCheckHeader($check, $data);

            return redirect()
                ->route('monitoraggi.index', array_filter([
                    'view' => 'nuovo',
                    'env' => $section->environment ?: 'produzione',
                    'sub' => $section->sub_environment ?: null,
                    'edit_check' => $check->id,
                    'phase' => $data['entry_phase'],
                    'session' => $check->sampling_session_id,
                ]))
                ->with('status', "Intestazione della sezione '{$section->name}' aggiornata con successo.");
        }

        $userId = (int) Auth::id();
        if (! $isPhasedEnvironment) {
            DB::transaction(function () use ($check, $data, $pointCollection): void {
                $this->persistCheck($check, $data, $pointCollection);
            });

            return redirect()
                ->route('monitoraggi.index', array_filter([
                    'view' => 'nuovo',
                    'env' => $section->environment ?: 'produzione',
                    'sub' => $section->sub_environment ?: null,
                    'edit_check' => $check->id,
                    'session' => $check->sampling_session_id,
                ]))
                ->with('status', "Sezione '{$section->name}' aggiornata con successo.");
        }

        $this->ensureProductionPhaseCanBeAccessed($data, $section, $check);
        $isReopening = $this->ensureProductionPhaseCanBeWritten($data, $check, $userId);

        if ($isReopening) {
            DB::transaction(function () use ($check, $data, $userId): void {
                $this->reopenProductionPhase($check, $data, $userId);
                $this->recordProductionPhaseLog($check, $data, $userId, 'reopened');
            });

            return redirect()
                ->route('monitoraggi.index', array_filter([
                    'view' => 'nuovo',
                    'env' => $section->environment ?: 'produzione',
                    'sub' => $section->sub_environment ?: null,
                    'edit_check' => $check->id,
                    'phase' => $data['entry_phase'] ?? null,
                    'session' => $check->sampling_session_id,
                ]))
                ->with('status', "Fase della sezione '{$section->name}' riaperta in scrittura.");
        }

        DB::transaction(function () use ($check, $data, $pointCollection, $userId): void {
            $this->persistCheck($check, $data, $pointCollection);
            $this->signProductionPhase($check, $data, $userId);
            $this->recordProductionPhaseLog($check, $data, $userId);
        });

        return redirect()
            ->route('monitoraggi.index', array_filter([
                'view' => 'nuovo',
                'env' => $section->environment ?: 'produzione',
                'sub' => $section->sub_environment ?: null,
                'edit_check' => $check->id,
                'phase' => $data['entry_phase'] ?? null,
                'session' => $check->sampling_session_id,
            ]))
            ->with('status', "Sezione '{$section->name}' aggiornata con successo.");
    }

    /**
     * Soft-delete the whole session, requiring a justification if any check is signed.
     */
    public function deleteCheck(Request $request, MicrobiologicalCheck $check): RedirectResponse
    {
        DB::transaction(function () use ($check, $request): void {
            $session = null;
            if ($check->sampling_session_id) {
                $session = SamplingSession::query()->whereKey($check->sampling_session_id)->lockForUpdate()->firstOrFail();
            }
            $checks = MicrobiologicalCheck::query()
                ->when($check->sampling_session_id,
                    fn ($query) => $query->where('sampling_session_id', $check->sampling_session_id),
                    fn ($query) => $query->whereKey($check->id))
                ->lockForUpdate()
                ->get();

            if ($checks->isEmpty()) {
                throw ValidationException::withMessages(['check' => 'La sessione è già stata eliminata.']);
            }

            $hasSignature = $session?->closed_at || $checks->contains(fn (MicrobiologicalCheck $sessionCheck) => $this->checkHasSignature($sessionCheck));
            $data = $request->validate([
                'deletion_reason' => [$hasSignature ? 'required' : 'nullable', 'string', 'max:1000'],
            ]);
            $reason = filled($data['deletion_reason'] ?? null) ? trim($data['deletion_reason']) : null;

            foreach ($checks as $sessionCheck) {
                $sessionCheck->phaseLogs()->create([
                    'phase' => 'archive',
                    'action' => 'soft_deleted',
                    'reason' => $reason,
                    'performed_by_user_id' => $request->user()->id,
                    'logged_at' => now(),
                ]);
                $sessionCheck->update(['deleted_by_user_id' => $request->user()->id]);
                $sessionCheck->delete();
            }
        });

        return $this->redirectToArchive($check)
            ->with('status', 'Sessione eliminata. Un admin puo ripristinare le sezioni dall\'archivio eliminati.');
    }

    /**
     * Restore a soft-deleted check and record the administrative action.
     */
    public function restoreCheck(Request $request, MicrobiologicalCheck $check): RedirectResponse
    {
        if (! $check->trashed()) {
            return $this->redirectToArchive($check)
                ->withErrors(['check' => 'Il campionamento selezionato non e eliminato.']);
        }

        if ($check->sampling_session_id && $this->isPhasedEnvironment($check->section)
            && MicrobiologicalCheck::query()
                ->where('sampling_session_id', $check->sampling_session_id)
                ->where('monitoring_section_id', $check->monitoring_section_id)
                ->exists()) {
            return $this->redirectToArchive($check)
                ->withErrors(['check' => 'Esiste già una registrazione attiva per questa sezione nella sessione.']);
        }

        DB::transaction(function () use ($check, $request): void {
            if ($check->sampling_session_id) {
                $session = SamplingSession::query()->whereKey($check->sampling_session_id)->lockForUpdate()->firstOrFail();
                if ($session->closed_at && $check->archivePhaseStatus(false)[0] !== 'waiting-responsible-signature') {
                    throw ValidationException::withMessages(['check' => 'Riapri la sessione prima di ripristinare una sezione non completata.']);
                }
            }
            $check->restore();
            $check->update(['deleted_by_user_id' => null]);
            $check->phaseLogs()->create([
                'phase' => 'archive',
                'action' => 'restored',
                'performed_by_user_id' => $request->user()->id,
                'logged_at' => now(),
            ]);
        });

        return $this->redirectToArchive($check)
            ->with('status', 'Campionamento ripristinato correttamente.');
    }

    public function permanentlyDeleteSession(MicrobiologicalCheck $check): RedirectResponse
    {
        if (! $check->trashed()) {
            return $this->redirectToArchive($check)
                ->withErrors(['check' => 'Elimina prima la sessione dall’archivio attivo.']);
        }

        DB::transaction(function () use ($check): void {
            if ($check->sampling_session_id) {
                SamplingSession::query()->whereKey($check->sampling_session_id)->lockForUpdate()->firstOrFail();
            }
            $query = MicrobiologicalCheck::withTrashed()
                ->when($check->sampling_session_id,
                    fn ($query) => $query->where('sampling_session_id', $check->sampling_session_id),
                    fn ($query) => $query->whereKey($check->id));
            $checks = $query->lockForUpdate()->get();
            if ($checks->contains(fn (MicrobiologicalCheck $sessionCheck) => ! $sessionCheck->trashed())) {
                throw ValidationException::withMessages([
                    'check' => 'La sessione contiene sezioni attive: eliminale prima di procedere definitivamente.',
                ]);
            }

            foreach ($checks as $sessionCheck) {
                $sessionCheck->forceDelete();
            }
            if ($check->sampling_session_id) {
                SamplingSession::query()->whereKey($check->sampling_session_id)->delete();
            }
        });

        return $this->redirectToArchive($check)
            ->with('status', 'Sessione eliminata definitivamente, inclusi risultati, firme e tracciamenti.');
    }

    public function signResponsible(Request $request, MicrobiologicalCheck $check): RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Solo un admin puo firmare il completamento del campionamento.');
        }

        DB::transaction(function () use ($check, $request): void {
            if ($check->sampling_session_id) {
                $session = SamplingSession::query()->whereKey($check->sampling_session_id)->lockForUpdate()->firstOrFail();
                if ($session->closed_at) {
                    throw ValidationException::withMessages(['check' => 'La sessione è già chiusa.']);
                }
                $checks = MicrobiologicalCheck::query()->where('sampling_session_id', $session->id)
                    ->with(['phaseStates', 'section.departments'])->orderBy('id')->lockForUpdate()->get();
                if ($checks->isEmpty() || $checks->contains(fn (MicrobiologicalCheck $item) => $item->archivePhaseStatus(false)[0] !== 'waiting-responsible-signature')) {
                    throw ValidationException::withMessages(['check' => 'Tutte le sezioni della sessione devono essere pronte prima della chiusura.']);
                }
                $session->update(['closed_at' => now(), 'closed_by_user_id' => $request->user()->id]);
                $checks->first()->phaseLogs()->create([
                    'phase' => 'responsible', 'action' => 'saved_and_signed',
                    'performed_by_user_id' => $request->user()->id, 'logged_at' => now(),
                ]);

                return;
            }
            $check = MicrobiologicalCheck::query()->whereKey($check->id)->lockForUpdate()->firstOrFail();
            if ($check->archivePhaseStatus()[0] !== 'waiting-responsible-signature') {
                throw ValidationException::withMessages(['check' => 'La sezione deve essere pronta e non già chiusa.']);
            }
            $check->phaseStates()->updateOrCreate(
                ['phase' => 'responsible'],
                [
                    'signed_by_user_id' => $request->user()->id,
                    'signed_at' => now(),
                    'reopened_by_user_id' => null,
                    'reopened_at' => null,
                    'reopening_reason' => null,
                ]
            );
            $check->phaseLogs()->create([
                'phase' => 'responsible',
                'action' => 'saved_and_signed',
                'performed_by_user_id' => $request->user()->id,
                'logged_at' => now(),
            ]);
        });

        return $this->redirectToArchive($check)
            ->with('status', 'Campionamento chiuso dal responsabile.');
    }

    public function reopenResponsible(Request $request, MicrobiologicalCheck $check): RedirectResponse
    {
        $data = $request->validate([
            'reopening_reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($check, $request, $data): void {
            if ($check->sampling_session_id) {
                $session = SamplingSession::query()->whereKey($check->sampling_session_id)->lockForUpdate()->firstOrFail();
                if (! $session->closed_at) {
                    throw ValidationException::withMessages(['check' => 'La sessione non è chiusa.']);
                }
                $anchor = MicrobiologicalCheck::query()->where('sampling_session_id', $session->id)
                    ->orderBy('id')->lockForUpdate()->firstOrFail();
                $session->update(['closed_at' => null, 'closed_by_user_id' => null]);
                $anchor->phaseLogs()->create([
                    'phase' => 'responsible', 'action' => 'reopened',
                    'reason' => trim($data['reopening_reason']),
                    'performed_by_user_id' => $request->user()->id, 'logged_at' => now(),
                ]);

                return;
            }
            $check = MicrobiologicalCheck::query()->whereKey($check->id)->lockForUpdate()->firstOrFail();
            $state = $check->phaseStates()->where('phase', 'responsible')->first();
            if (! $check->phaseIsSigned('responsible')) {
                throw ValidationException::withMessages(['check' => 'La sezione non è chiusa.']);
            }
            $state->update([
                'reopened_by_user_id' => $request->user()->id,
                'reopened_at' => now(),
                'reopening_reason' => trim($data['reopening_reason']),
            ]);
            $check->phaseLogs()->create([
                'phase' => 'responsible',
                'action' => 'reopened',
                'reason' => trim($data['reopening_reason']),
                'performed_by_user_id' => $request->user()->id,
                'logged_at' => now(),
            ]);
        });

        return $this->redirectToArchive($check)->with('status', 'Campionamento riaperto.');
    }

    /**
     * Build validation rules for a check payload.
     */
    private function buildCheckRules($pointCollection, bool $isWater = false): array
    {
        $rules = [
            'entry_phase' => ['nullable', 'regex:/^(sampling|reading_[1-9][0-9]*)$/'],
            'sign_phase' => ['nullable', 'boolean'],
            'save_header' => ['nullable', 'boolean'],
            'reopen_phase' => ['nullable', 'boolean'],
            'reopening_reason' => ['nullable', 'string', 'max:1000'],
            'correction_reason' => ['nullable', 'string', 'max:1000'],
            'sampling_session_id' => ['nullable', 'uuid'],
            'facility_name' => ['nullable', 'string', 'max:120'],
            'sampled_on' => ['required', 'date'],
            'sampled_time' => ['nullable', 'date_format:H:i'],
            'incubation_started_on' => ['nullable', 'date'],
            'incubation_finished_on' => ['nullable', 'date'],
            'first_reading_on' => ['nullable', 'date'],
            'second_reading_on' => ['nullable', 'date'],
            'operator_name' => ['nullable', 'string', 'max:120'],
            'sampled_operator_id' => ['nullable', 'integer', Rule::exists('sampling_operators', 'id')],
            'operator_uniform' => ['nullable', 'string', Rule::exists('sampling_uniforms', 'name')],
            'incubation_started_signature' => ['nullable', 'string', 'max:120'],
            'incubation_finished_signature' => ['nullable', 'string', 'max:120'],
            'cq_operator_name' => ['nullable', 'string', 'max:120'],
            'product_batch' => ['nullable', 'string', 'max:120'],
            'media_lot' => ['nullable', 'string', 'max:120'],
            'swab_lot' => ['nullable', 'string', 'max:120'],
            'membrane_lot' => ['nullable', 'string', 'max:120'],
            'bottle_sterilization_lot' => ['nullable', 'string', 'max:120'],
            'r2a_agar_lot' => ['nullable', 'string', 'max:120'],
            'r2a_agar_expires_on' => ['nullable', 'date'],
            'r2a_incubator_code' => ['nullable', 'string', 'max:120'],
            'r2a_incubation_started_on' => ['nullable', 'date'],
            'r2a_incubation_finished_on' => ['nullable', 'date'],
            'coliform_agar_lot' => ['nullable', 'string', 'max:120'],
            'coliform_agar_expires_on' => ['nullable', 'date'],
            'coliform_incubator_code' => ['nullable', 'string', 'max:120'],
            'coliform_incubation_started_on' => ['nullable', 'date'],
            'coliform_incubation_finished_on' => ['nullable', 'date'],
            'pseudomonas_cn_lot' => ['nullable', 'string', 'max:120'],
            'pseudomonas_cn_expires_on' => ['nullable', 'date'],
            'pseudomonas_incubator_code' => ['nullable', 'string', 'max:120'],
            'pseudomonas_incubation_started_on' => ['nullable', 'date'],
            'pseudomonas_incubation_finished_on' => ['nullable', 'date'],
            'slanetz_bartley_lot' => ['nullable', 'string', 'max:120'],
            'slanetz_bartley_expires_on' => ['nullable', 'date'],
            'enterococci_incubator_code' => ['nullable', 'string', 'max:120'],
            'enterococci_incubation_started_on' => ['nullable', 'date'],
            'enterococci_incubation_finished_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'points' => ['nullable', 'array'],
        ];

        foreach ($pointCollection as $point) {
            $prefix = "points.{$point->id}";
            $rules["{$prefix}.sampled_at"] = ['nullable', 'date_format:H:i'];
            $rules["{$prefix}.cfu_count"] = ['nullable', 'integer', 'min:0'];
            $rules["{$prefix}.first_cfu_count"] = ['nullable', 'integer', 'min:0'];
            $rules["{$prefix}.second_cfu_count"] = ['nullable', 'integer', 'min:0'];
            $rules["{$prefix}.reading_cfu_count"] = ['nullable', 'integer', 'min:0'];
            $rules["{$prefix}.reading_growth_result"] = ['nullable', 'in:growth,no_growth'];
            $rules["{$prefix}.notes"] = ['nullable', 'string', 'max:500'];

            if ($point->sample_kind === 'air_passive') {
                $rules["{$prefix}.exposure_ended_at"] = ['nullable', 'date_format:H:i'];
                $rules["{$prefix}.first_cfu_count"] = ['nullable', 'integer', 'min:0'];
                $rules["{$prefix}.second_cfu_count"] = ['nullable', 'integer', 'min:0'];
            }

            if (in_array($point->sample_kind, ['air_active', 'surface_contact'], true)) {
                $rules["{$prefix}.first_cfu_count"] = ['nullable', 'integer', 'min:0'];
                $rules["{$prefix}.second_cfu_count"] = ['nullable', 'integer', 'min:0'];
            }

            if ($point->sample_kind === 'surface_swab') {
                $rules["{$prefix}.first_growth_result"] = ['nullable', 'in:growth,no_growth'];
                $rules["{$prefix}.second_growth_result"] = ['nullable', 'in:growth,no_growth'];
            }

            if ($isWater) {
                foreach (SamplingPoint::WATER_MICROBIOLOGY as $analysis => $fields) {
                    if (! in_array($analysis, $point->waterAnalyses(), true)) {
                        continue;
                    }

                    $rules["{$prefix}.{$fields['plate']}"] = ['nullable', 'integer', 'min:0', 'max:4294967295'];
                    if ($fields['confirmed']) {
                        $rules["{$prefix}.{$fields['confirmed']}"] = ['nullable', 'integer', 'min:0', 'max:4294967295'];
                    }
                    $rules["{$prefix}.{$fields['date']}"] = ['nullable', 'date_format:Y-m-d'];
                }
                if (in_array('ph', $point->waterAnalyses(), true)) {
                    $rules["{$prefix}.ph_value"] = ['nullable', 'numeric', 'regex:/^\d{1,18}(?:\.\d)?$/'];
                }
                if (in_array('appearance', $point->waterAnalyses(), true)) {
                    $rules["{$prefix}.appearance_present"] = ['nullable', 'in:1'];
                    $rules["{$prefix}.appearance_result"] = ['nullable', 'array', 'max:1'];
                    $rules["{$prefix}.appearance_result.*"] = ['in:conforme,non_conforme'];
                }
                $rules["{$prefix}.final_result"] = ['nullable', 'in:conforme,non_conforme'];
            } elseif ($point->sample_kind === 'water') {
                foreach ([
                    'aerobic_plate_cfu', 'aerobic_cfu_per_ml',
                    'coliform_plate_cfu', 'coliform_confirmed_cfu', 'coliform_cfu_per_100ml',
                    'pseudomonas_plate_cfu', 'pseudomonas_confirmed_cfu', 'pseudomonas_cfu_per_100ml',
                    'enterococci_plate_cfu', 'enterococci_confirmed_cfu', 'enterococci_cfu_per_100ml',
                ] as $field) {
                    $rules["{$prefix}.{$field}"] = ['nullable', 'integer', 'min:0'];
                }
                $rules["{$prefix}.ph_value"] = ['nullable', 'string', 'max:20'];
                $rules["{$prefix}.appearance_result"] = ['nullable', 'in:conforme,non_conforme'];
                $rules["{$prefix}.final_result"] = ['nullable', 'in:conforme,non_conforme'];
            }

            if ($point->requires_operational_status) {
                $rules["{$prefix}.is_operational"] = ['nullable', 'boolean'];
            }

            if ($point->requires_product_lot) {
                $rules["{$prefix}.product_lot"] = ['nullable', 'string', 'max:120'];
            }
        }

        return $rules;
    }

    private function sessionForSection(Request $request, MonitoringSection $section): SamplingSession
    {
        $sessionId = $request->validate(['sampling_session_id' => ['required', 'uuid']])['sampling_session_id'];
        $samplingSession = SamplingSession::query()
            ->whereKey($sessionId)
            ->where('environment', $section->environment ?: 'produzione')
            ->where('sub_environment', $section->sub_environment)
            ->first();

        if (! $samplingSession) {
            throw ValidationException::withMessages([
                'sampling_session_id' => 'Salva prima l\'intestazione della sessione.',
            ]);
        }

        if ($this->sessionHasOnlyDeletedChecks($samplingSession->id)) {
            throw ValidationException::withMessages([
                'sampling_session_id' => 'La sessione eliminata deve essere ripristinata da un admin prima di essere modificata.',
            ]);
        }

        $deletedSectionIds = $this->isPhasedEnvironment($section)
            ? $this->deletedSessionSectionIds($samplingSession->id)
            : [];
        if (in_array($section->id, $deletedSectionIds, true)
            || ($section->environment === 'operatori' && $deletedSectionIds !== [])) {
            throw ValidationException::withMessages([
                'sampling_session_id' => 'La registrazione eliminata deve essere ripristinata da un admin prima di essere modificata.',
            ]);
        }

        if ($section->environment === 'operatori') {
            if ((int) ($samplingSession->header['operator_section'] ?? 0) !== (int) $section->id) {
                throw ValidationException::withMessages([
                    'sampling_session_id' => 'Il reparto della registrazione non corrisponde al reparto selezionato nell’intestazione.',
                ]);
            }

            if (MicrobiologicalCheck::query()->where('sampling_session_id', $samplingSession->id)->exists()) {
                throw ValidationException::withMessages([
                    'sampling_session_id' => 'Per questo reparto esiste già una registrazione associata alla sessione.',
                ]);
            }
        }

        return $samplingSession;
    }

    private function isPhasedEnvironment(MonitoringSection $section): bool
    {
        return in_array($section->environment ?: 'produzione', ['produzione', 'clean_room', 'operatori'], true);
    }

    private function checkHasSignature(MicrobiologicalCheck $check): bool
    {
        if ($check->phaseStates()->whereNotNull('signed_at')->exists()) {
            return true;
        }

        return collect([
            $check->sampling_completed_signature,
            $check->first_reading_completed_signature,
            $check->second_reading_completed_signature,
            $check->incubation_started_signature,
            $check->incubation_finished_signature,
            $check->sampling_completed_by_user_id,
            $check->first_reading_completed_by_user_id,
            $check->second_reading_completed_by_user_id,
        ])->contains(fn ($value) => filled($value));
    }

    private function redirectToArchive(MicrobiologicalCheck $check): RedirectResponse
    {
        $section = $check->section;

        return redirect()->route('monitoraggi.index', array_filter([
            'view' => 'archivio',
            'env' => $section?->environment ?: 'produzione',
            'sub' => $section?->sub_environment ?: null,
        ]));
    }

    /**
     * HTML time controls submit hours and minutes while existing MySQL TIME values include seconds.
     */
    private function normalizeTimeInputs(Request $request, $pointCollection): void
    {
        $points = $request->input('points', []);

        foreach ($pointCollection as $point) {
            $pointInput = $points[$point->id] ?? null;

            if (! is_array($pointInput)) {
                continue;
            }

            foreach (['sampled_at', 'exposure_ended_at'] as $field) {
                if (isset($pointInput[$field]) && is_string($pointInput[$field])) {
                    $points[$point->id][$field] = substr($pointInput[$field], 0, 5);
                }
            }
        }

        $sampledTime = $request->input('sampled_time');

        $request->merge([
            'sampled_time' => is_string($sampledTime) ? substr($sampledTime, 0, 5) : $sampledTime,
            'points' => $points,
        ]);
    }

    /**
     * Prevent access to production reading phases before their preceding phase is signed.
     */
    private function ensureProductionPhaseCanBeAccessed(
        array $data,
        MonitoringSection $section,
        ?MicrobiologicalCheck $check = null
    ): void {
        $phase = $data['entry_phase'] ?? null;

        if (! $phase) {
            return;
        }

        $readingNumber = $this->readingNumber($phase);
        $maximumReadings = max(1, (int) $section->departments()->max('readings_count'));

        if ($readingNumber && $readingNumber > $maximumReadings) {
            throw ValidationException::withMessages([
                'entry_phase' => 'La lettura selezionata non e configurata per questa sezione.',
            ]);
        }

        $previousPhase = $this->previousProductionPhase($phase);

        if ($previousPhase && ! $this->isProductionPhaseSigned($check, $previousPhase)) {
            throw ValidationException::withMessages([
                'entry_phase' => "Completa e firma prima {$this->productionPhaseLabel($previousPhase)}.",
            ]);
        }
    }

    private function signProductionPhase(MicrobiologicalCheck $check, array $data, int $userId): void
    {
        if (empty($data['sign_phase']) || empty($data['entry_phase'])) {
            return;
        }

        $check->phaseStates()->updateOrCreate(
            ['phase' => $data['entry_phase']],
            [
                'signed_by_user_id' => $userId,
                'signed_at' => now(),
                'reopened_by_user_id' => null,
                'reopened_at' => null,
                'reopening_reason' => null,
            ]
        );
    }

    /**
     * Enforce that signed phases remain read-only until their signer reopens them with a reason.
     */
    private function ensureProductionPhaseCanBeWritten(array $data, MicrobiologicalCheck $check, int $userId): bool
    {
        $phase = $data['entry_phase'] ?? null;

        if (! $phase) {
            return false;
        }

        $state = $this->productionPhaseState($check, $phase);
        $signerId = $state?->signed_by_user_id;

        if (! $signerId) {
            return false;
        }

        if ((int) $signerId !== $userId) {
            throw ValidationException::withMessages([
                'entry_phase' => 'Solo l\'operatore che ha firmato questa fase puo modificarla o riaprirla.',
            ]);
        }

        if (filled($state?->reopened_at)) {
            return false;
        }

        if (empty($data['reopen_phase'])) {
            throw ValidationException::withMessages([
                'entry_phase' => 'La fase e firmata e bloccata. Riaprila indicando una motivazione per poterla modificare.',
            ]);
        }

        if (blank($data['reopening_reason'] ?? null)) {
            throw ValidationException::withMessages([
                'reopening_reason' => 'Indica la motivazione della riapertura.',
            ]);
        }

        return true;
    }

    /**
     * Mark a signed phase writable again while preserving the signing operator and audit reason.
     */
    private function reopenProductionPhase(MicrobiologicalCheck $check, array $data, int $userId): void
    {
        $this->productionPhaseState($check, $data['entry_phase'])?->update([
            'reopened_by_user_id' => $userId,
            'reopened_at' => now(),
            'reopening_reason' => $data['reopening_reason'],
        ]);
    }

    /**
     * Keep an immutable audit row for every production-phase submission.
     */
    private function recordProductionPhaseLog(MicrobiologicalCheck $check, array $data, int $userId, ?string $action = null): void
    {
        $phase = $data['entry_phase'] ?? null;

        if (! $phase) {
            return;
        }

        MicrobiologicalCheckPhaseLog::query()->create([
            'microbiological_check_id' => $check->id,
            'phase' => $phase,
            'action' => $action ?? (empty($data['sign_phase']) ? 'saved' : 'saved_and_signed'),
            'reason' => $action === 'reopened' ? $data['reopening_reason'] : null,
            'performed_by_user_id' => $userId,
            'logged_at' => now(),
        ]);
    }

    /**
     * Persist only section-header fields, independently from production-phase locks.
     */
    private function persistCheckHeader(MicrobiologicalCheck $check, array $data): void
    {
        $check->update($this->checkHeaderPayload($data));
    }

    /**
     * @return array<string, mixed>
     */
    private function checkHeaderPayload(array $data): array
    {
        $payload = [
            'facility_name' => $data['facility_name'] ?? null,
            'sampled_on' => $data['sampled_on'],
            'sampled_time' => $data['sampled_time'] ?? null,
            'incubation_started_on' => $data['incubation_started_on'] ?? null,
            'incubation_finished_on' => $data['incubation_finished_on'] ?? null,
            'operator_name' => $data['operator_name'] ?? null,
            'sampled_operator_id' => $data['sampled_operator_id'] ?? null,
            'operator_uniform' => $data['operator_uniform'] ?? null,
            'incubation_started_signature' => $data['incubation_started_signature'] ?? null,
            'incubation_finished_signature' => $data['incubation_finished_signature'] ?? null,
            'cq_operator_name' => $data['cq_operator_name'] ?? null,
            'product_batch' => $data['product_batch'] ?? null,
            'media_lot' => $data['media_lot'] ?? null,
            'swab_lot' => $data['swab_lot'] ?? null,
            'membrane_lot' => $data['membrane_lot'] ?? null,
            'bottle_sterilization_lot' => $data['bottle_sterilization_lot'] ?? null,
            'r2a_agar_lot' => $data['r2a_agar_lot'] ?? null,
            'r2a_agar_expires_on' => $data['r2a_agar_expires_on'] ?? null,
            'r2a_incubator_code' => $data['r2a_incubator_code'] ?? null,
            'r2a_incubation_started_on' => $data['r2a_incubation_started_on'] ?? null,
            'r2a_incubation_finished_on' => $data['r2a_incubation_finished_on'] ?? null,
            'coliform_agar_lot' => $data['coliform_agar_lot'] ?? null,
            'coliform_agar_expires_on' => $data['coliform_agar_expires_on'] ?? null,
            'coliform_incubator_code' => $data['coliform_incubator_code'] ?? null,
            'coliform_incubation_started_on' => $data['coliform_incubation_started_on'] ?? null,
            'coliform_incubation_finished_on' => $data['coliform_incubation_finished_on'] ?? null,
            'pseudomonas_cn_lot' => $data['pseudomonas_cn_lot'] ?? null,
            'pseudomonas_cn_expires_on' => $data['pseudomonas_cn_expires_on'] ?? null,
            'pseudomonas_incubator_code' => $data['pseudomonas_incubator_code'] ?? null,
            'pseudomonas_incubation_started_on' => $data['pseudomonas_incubation_started_on'] ?? null,
            'pseudomonas_incubation_finished_on' => $data['pseudomonas_incubation_finished_on'] ?? null,
            'slanetz_bartley_lot' => $data['slanetz_bartley_lot'] ?? null,
            'slanetz_bartley_expires_on' => $data['slanetz_bartley_expires_on'] ?? null,
            'enterococci_incubator_code' => $data['enterococci_incubator_code'] ?? null,
            'enterococci_incubation_started_on' => $data['enterococci_incubation_started_on'] ?? null,
            'enterococci_incubation_finished_on' => $data['enterococci_incubation_finished_on'] ?? null,
        ];

        foreach (['first_reading_on', 'second_reading_on'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        return $payload;
    }

    /**
     * Persist header and point-level data for a check.
     */
    private function persistCheck(MicrobiologicalCheck $check, array $data, $pointCollection): void
    {
        if ($this->isPhasedEnvironment($check->section) && empty($data['entry_phase'])) {
            throw ValidationException::withMessages(['entry_phase' => 'Seleziona la fase di campionamento o lettura.']);
        }
        $protectSampling = ($data['entry_phase'] ?? null) === 'sampling'
            && $this->isPhasedEnvironment($check->section);
        $previousSamplingValues = $protectSampling ? $this->samplingFieldValues($check) : [];
        $checkPayload = array_merge($this->checkHeaderPayload($data), [
            'notes' => $data['notes'] ?? null,
        ]);

        if ($check->section?->environment === 'acque') {
            $checkPayload = array_intersect_key($checkPayload, array_flip(array_merge(array_keys($data), ['notes'])));
        }

        $phase = $data['entry_phase'] ?? null;
        if ($phase) {
            $phasePayloadFields = ['sampled_on'];

            $checkPayload = array_intersect_key($checkPayload, array_flip($phasePayloadFields));
        }

        $check->update($checkPayload);

        $existingResults = $check->pointResults()->get()->keyBy('sampling_point_id');
        $touchedPointIds = [];

        foreach ($pointCollection as $point) {
            $pointInput = $data['points'][$point->id] ?? [];
            $isWater = $check->section?->environment === 'acque';
            if ($isWater) {
                $allowedFields = ['final_result'];
                foreach (SamplingPoint::WATER_MICROBIOLOGY as $analysis => $fields) {
                    if (in_array($analysis, $point->waterAnalyses(), true)) {
                        $allowedFields[] = $fields['plate'];
                        $allowedFields[] = $fields['date'];
                        if ($fields['confirmed']) {
                            $allowedFields[] = $fields['confirmed'];
                        }
                    }
                }
                if (in_array('ph', $point->waterAnalyses(), true)) {
                    $allowedFields[] = 'ph_value';
                }
                if (in_array('appearance', $point->waterAnalyses(), true)) {
                    $allowedFields[] = 'appearance_result';
                    $allowedFields[] = 'appearance_present';
                }
                $pointInput = array_intersect_key($pointInput, array_flip($allowedFields));
                if (array_key_exists('appearance_present', $pointInput)) {
                    $pointInput['appearance_result'] = $pointInput['appearance_result'][0] ?? null;
                    unset($pointInput['appearance_present']);
                } else {
                    unset($pointInput['appearance_result']);
                }
            }
            $readingNumber = $this->readingNumber($data['entry_phase'] ?? null);

            if ($readingNumber && $readingNumber > (int) ($point->department?->readings_count ?? 2)) {
                continue;
            }

            $hasValue = collect($pointInput)
                ->filter(fn ($value) => $value !== null && $value !== '')
                ->isNotEmpty();
            $isOperatorSampling = $check->section?->environment === 'operatori'
                && ($data['entry_phase'] ?? null) === 'sampling';

            /** @var MicrobiologicalCheckPoint|null $existingResult */
            $existingResult = $existingResults->get($point->id);

            if ($readingNumber && ! $existingResult) {
                continue;
            }

            if ($isOperatorSampling && $existingResult && $pointInput === []) {
                continue;
            }

            if (! $hasValue && ! $isOperatorSampling && ! ($protectSampling && $existingResult && $pointInput !== []) && (! $isWater || ! $existingResult || $pointInput === [])) {
                if ($existingResult && empty($data['entry_phase']) && ! $isWater) {
                    $existingResult->delete();
                }

                continue;
            }

            $payload = [
                'sampled_at' => $pointInput['sampled_at'] ?? null,
                'exposure_ended_at' => $pointInput['exposure_ended_at'] ?? null,
                'is_operational' => $pointInput['is_operational'] ?? null,
                'product_lot' => $pointInput['product_lot'] ?? null,
                'cfu_count' => $pointInput['second_cfu_count']
                    ?? $pointInput['cfu_count']
                    ?? $pointInput['aerobic_cfu_per_ml']
                    ?? $pointInput['first_cfu_count']
                    ?? null,
                'aerobic_plate_cfu' => $pointInput['aerobic_plate_cfu'] ?? null,
                'aerobic_cfu_per_ml' => $pointInput['aerobic_cfu_per_ml'] ?? null,
                'first_cfu_count' => $pointInput['first_cfu_count'] ?? null,
                'second_cfu_count' => $pointInput['second_cfu_count'] ?? null,
                'first_growth_result' => $pointInput['first_growth_result'] ?? null,
                'second_growth_result' => $pointInput['second_growth_result'] ?? null,
                'coliform_result' => $pointInput['coliform_result'] ?? null,
                'coliform_plate_cfu' => $pointInput['coliform_plate_cfu'] ?? null,
                'coliform_confirmed_cfu' => $pointInput['coliform_confirmed_cfu'] ?? null,
                'coliform_cfu_per_100ml' => $pointInput['coliform_cfu_per_100ml'] ?? null,
                'pseudomonas_result' => $pointInput['pseudomonas_result'] ?? null,
                'pseudomonas_plate_cfu' => $pointInput['pseudomonas_plate_cfu'] ?? null,
                'pseudomonas_confirmed_cfu' => $pointInput['pseudomonas_confirmed_cfu'] ?? null,
                'pseudomonas_cfu_per_100ml' => $pointInput['pseudomonas_cfu_per_100ml'] ?? null,
                'enterococci_result' => $pointInput['enterococci_result'] ?? null,
                'enterococci_plate_cfu' => $pointInput['enterococci_plate_cfu'] ?? null,
                'enterococci_confirmed_cfu' => $pointInput['enterococci_confirmed_cfu'] ?? null,
                'enterococci_cfu_per_100ml' => $pointInput['enterococci_cfu_per_100ml'] ?? null,
                'ph_value' => $pointInput['ph_value'] ?? null,
                'appearance_result' => $pointInput['appearance_result'] ?? null,
                'final_result' => $pointInput['final_result'] ?? null,
                'notes' => $pointInput['notes'] ?? null,
            ];

            if ($isWater) {
                $payload = $pointInput;
                foreach (SamplingPoint::WATER_MICROBIOLOGY as $analysis => $fields) {
                    $source = $fields['confirmed'] ?: $fields['plate'];
                    if (in_array($analysis, $point->waterAnalyses(), true) && array_key_exists($source, $pointInput)) {
                        $value = $pointInput[$source];
                        $payload[$fields['per_ml']] = $value === null || $value === '' ? null : ((int) $value / 100);
                    }
                }
            }

            if (($data['entry_phase'] ?? null) === 'sampling') {
                $phaseFields = [
                    'sampled_at',
                    'is_operational',
                    'product_lot',
                ];

                if (($check->section?->environment ?: 'produzione') === 'clean_room') {
                    $phaseFields[] = 'exposure_ended_at';
                }

                $payload = array_intersect_key($payload, array_flip($phaseFields));

                if (($pointInput['is_operational'] ?? null) !== '1' && ($pointInput['is_operational'] ?? null) !== 1) {
                    $payload['product_lot'] = null;
                }
            }

            if ($readingNumber === 1) {
                $payload = array_intersect_key($payload, array_flip([
                    'first_cfu_count',
                    'first_growth_result',
                ]));
                $payload['first_cfu_count'] = $pointInput['reading_cfu_count'] ?? null;
                $payload['first_growth_result'] = $pointInput['reading_growth_result'] ?? null;
            }

            if ($readingNumber === 2) {
                $payload = array_intersect_key($payload, array_flip([
                    'second_cfu_count',
                    'second_growth_result',
                    'cfu_count',
                ]));

                if (array_key_exists('second_cfu_count', $pointInput)) {
                    $payload['cfu_count'] = $pointInput['second_cfu_count'];
                }
                $payload['second_cfu_count'] = $pointInput['reading_cfu_count'] ?? null;
                $payload['second_growth_result'] = $pointInput['reading_growth_result'] ?? null;
                $payload['cfu_count'] = $pointInput['reading_cfu_count'] ?? null;
            }

            if ($readingNumber && $readingNumber > 2) {
                $payload = [];
            }

            if ($existingResult) {
                $payload = array_merge(
                    array_intersect_key($existingResult->getAttributes(), array_flip(array_keys($payload))),
                    $payload
                );
            }

            if ($existingResult) {
                $existingResult->update($payload);
            } else {
                $existingResult = $check->pointResults()->create(array_merge($payload, [
                    'sampling_point_id' => $point->id,
                ]));
            }

            if ($readingNumber) {
                $readingPayload = [
                    'cfu_count' => $pointInput['reading_cfu_count'] ?? null,
                    'growth_result' => $pointInput['reading_growth_result'] ?? null,
                ];

                if (collect($readingPayload)->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty()) {
                    $existingResult->readings()->updateOrCreate(
                        ['reading_number' => $readingNumber],
                        $readingPayload
                    );
                }
            }

            $touchedPointIds[] = $point->id;
        }

        if ($protectSampling) {
            $this->protectSamplingChanges($check, $previousSamplingValues, $data, $pointCollection);
        }
    }

    private function samplingFieldValues(MicrobiologicalCheck $check): array
    {
        $values = [];
        foreach ($check->pointResults()->get() as $result) {
            foreach (['sampled_at', 'exposure_ended_at', 'is_operational', 'product_lot'] as $field) {
                $value = $result->getRawOriginal($field);
                if ($value !== null && in_array($field, ['sampled_at', 'exposure_ended_at'], true)) {
                    $value = substr((string) $value, 0, 5);
                }
                $values[$result->sampling_point_id][$field] = $value === null ? null : (string) $value;
            }
        }

        return $values;
    }

    private function protectSamplingChanges(MicrobiologicalCheck $check, array $previous, array $data, $pointCollection): void
    {
        $current = $this->samplingFieldValues($check);
        $locks = DB::table('sampling_field_locks')->where('microbiological_check_id', $check->id)->get()
            ->keyBy(fn ($lock) => $lock->sampling_point_id.':'.$lock->field);
        $userId = (int) Auth::id();

        foreach ($current as $pointId => $fields) {
            foreach ($fields as $field => $newValue) {
                $oldValue = $previous[$pointId][$field] ?? null;
                if ($oldValue === $newValue) {
                    continue;
                }

                $lock = $locks->get($pointId.':'.$field);
                if ($lock) {
                    if ((int) $lock->saved_by_user_id !== $userId) {
                        $pointName = $pointCollection->firstWhere('id', $pointId)?->title ?? "Punto #{$pointId}";
                        $fieldName = [
                            'sampled_at' => 'ora campionamento',
                            'exposure_ended_at' => 'ora chiusura',
                            'is_operational' => 'stato operativo',
                            'product_lot' => 'lotto prodotto',
                        ][$field];
                        throw ValidationException::withMessages([
                            'correction_reason' => "{$pointName} ({$fieldName}): solo l’operatore che ha salvato il dato può modificarlo.",
                        ]);
                    }
                    $reason = trim($data['correction_reason'] ?? '');
                    if ($reason === '') {
                        throw ValidationException::withMessages(['correction_reason' => 'Indica la motivazione della modifica dei dati salvati.']);
                    }
                    DB::table('sampling_field_corrections')->insert([
                        'sampling_field_lock_id' => $lock->id,
                        'corrected_by_user_id' => $userId,
                        'old_value' => $oldValue,
                        'new_value' => $newValue,
                        'reason' => $reason,
                        'created_at' => now(),
                    ]);
                } elseif ($newValue !== null && $newValue !== '') {
                    DB::table('sampling_field_locks')->insert([
                        'microbiological_check_id' => $check->id,
                        'sampling_point_id' => $pointId,
                        'field' => $field,
                        'saved_by_user_id' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    private function previousProductionPhase(string $phase): ?string
    {
        $readingNumber = $this->readingNumber($phase);

        if (! $readingNumber) {
            return null;
        }

        return $readingNumber === 1 ? 'sampling' : 'reading_'.($readingNumber - 1);
    }

    private function sessionHasOnlyDeletedChecks(string $sessionId): bool
    {
        return MicrobiologicalCheck::onlyTrashed()->where('sampling_session_id', $sessionId)->exists()
            && ! MicrobiologicalCheck::query()->where('sampling_session_id', $sessionId)->exists();
    }

    private function deletedSessionSectionIds(string $sessionId): array
    {
        $checks = MicrobiologicalCheck::withTrashed()
            ->where('sampling_session_id', $sessionId)
            ->get(['monitoring_section_id', 'deleted_at']);

        return $checks->whereNotNull('deleted_at')->pluck('monitoring_section_id')
            ->diff($checks->whereNull('deleted_at')->pluck('monitoring_section_id'))
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function samplingSessionHeaderIsLocked(string $sessionId): bool
    {
        if (SamplingSession::query()->whereKey($sessionId)->whereNotNull('closed_at')->exists()) {
            return true;
        }

        if (SamplingSession::query()->whereKey($sessionId)->value('environment') === 'operatori') {
            return MicrobiologicalCheck::withTrashed()
                ->where('sampling_session_id', $sessionId)
                ->exists();
        }

        return MicrobiologicalCheck::query()
            ->where('sampling_session_id', $sessionId)
            ->whereHas('phaseStates', function ($query): void {
                $query
                    ->where('phase', 'sampling')
                    ->whereNotNull('signed_by_user_id')
                    ->whereNull('reopened_at');
            })
            ->exists();
    }

    private function readingNumber(?string $phase): ?int
    {
        if (! $phase || ! preg_match('/^reading_([1-9][0-9]*)$/', $phase, $matches)) {
            return null;
        }

        return (int) $matches[1];
    }

    private function productionPhaseLabel(string $phase): string
    {
        $readingNumber = $this->readingNumber($phase);

        return $readingNumber ? "la lettura {$readingNumber}" : 'la fase di campionamento';
    }

    private function productionPhaseState(MicrobiologicalCheck $check, string $phase): ?MicrobiologicalCheckPhaseState
    {
        if ($check->relationLoaded('phaseStates')) {
            return $check->phaseStates->firstWhere('phase', $phase);
        }

        return $check->phaseStates()->where('phase', $phase)->first();
    }

    private function isProductionPhaseSigned(?MicrobiologicalCheck $check, string $phase): bool
    {
        return $check && filled($this->productionPhaseState($check, $phase)?->signed_by_user_id);
    }

    private function ensureCheckIsOpen(MicrobiologicalCheck $check): void
    {
        if (! $check->sampling_session_id && $check->phaseIsSigned('responsible')) {
            throw ValidationException::withMessages(['check' => 'La sezione è chiusa: deve essere riaperta da un admin.']);
        }
    }

    private function lockAndEnsureSessionOpen(string $sessionId): void
    {
        $session = SamplingSession::query()->whereKey($sessionId)->lockForUpdate()->firstOrFail();
        if ($session->closed_at) {
            throw ValidationException::withMessages(['check' => 'La sessione è chiusa: deve essere riaperta da un admin.']);
        }
    }

    /**
     * Store a new sampling point in a section for demo purposes.
     */
    public function storePoint(Request $request, MonitoringSection $section): RedirectResponse
    {
        if (! $request->user() || ! $request->user()->isAdmin()) {
            abort(403, 'Solo un admin puo definire un nuovo punto campionamento.');
        }

        $isWater = $section->environment === 'acque';
        $data = $request->validate([
            'legacy_code' => ['nullable', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'monitoring_department_id' => ['nullable', 'integer', 'exists:monitoring_departments,id'],
            'area_label' => ['nullable', 'string', 'max:255'],
            'sample_kind' => [$isWater ? 'nullable' : 'required', 'string', 'max:50'],
            'default_volume_liters' => ['nullable', 'integer', 'min:0'],
            'default_exposure_hours' => ['nullable', 'integer', 'in:3,4'],
            'alert_limit' => ['nullable', 'string', 'max:255'],
            'action_limit' => ['nullable', 'string', 'max:255'],
            'requires_operational_status' => [$isWater ? 'nullable' : 'required', 'boolean'],
            'requires_product_lot' => [$isWater ? 'nullable' : 'required', 'boolean'],
            'water_analyses' => ['sometimes', 'array'],
            'water_analyses.*' => ['string', 'distinct', Rule::in(array_keys(SamplingPoint::WATER_ANALYSES))],
            'anchor_point_id' => ['nullable', 'integer'],
            'insert_position' => ['required', 'in:before,after,end'],
        ]);

        $points = $section->samplingPoints()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'sort_order']);

        $sortOrder = $this->resolveSortOrder(
            $points,
            $data['insert_position'],
            $data['anchor_point_id'] ?? null
        );

        $departmentId = $data['monitoring_department_id'] ?? null;
        if ($departmentId && ! $section->departments()->whereKey($departmentId)->exists()) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-punti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['monitoring_department_id' => 'Il tipo di campionamento selezionato non appartiene alla sezione scelta.']);
        }

        $section->samplingPoints()->create([
            'monitoring_department_id' => $departmentId,
            'legacy_code' => $data['legacy_code'] ?? null,
            'title' => $data['title'],
            'area_label' => $data['area_label'] ?? null,
            'sample_kind' => $isWater ? 'water' : $data['sample_kind'],
            'default_volume_liters' => ! $isWater && $data['sample_kind'] === 'air_active'
                ? ($data['default_volume_liters'] ?? null)
                : null,
            'default_exposure_hours' => ! $isWater && $data['sample_kind'] === 'air_passive'
                ? ($data['default_exposure_hours'] ?? null)
                : null,
            'alert_limit' => $data['alert_limit'] ?? null,
            'action_limit' => $data['action_limit'] ?? null,
            'requires_operational_status' => $isWater ? false : (bool) $data['requires_operational_status'],
            'requires_product_lot' => $isWater ? false : (bool) $data['requires_product_lot'],
            'water_analyses' => $isWater ? ($data['water_analyses'] ?? []) : null,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]);

        return redirect()
            ->route('monitoraggi.index', [
                'view' => 'gestione-punti',
                'env' => $section->environment ?: 'produzione',
            ])
            ->with('status', "Nuovo punto campionamento aggiunto in '{$section->name}'.");
    }

    /**
     * Update an existing sampling point in a section.
     */
    public function updatePoint(
        Request $request,
        MonitoringSection $section,
        SamplingPoint $point
    ): RedirectResponse {
        if ((int) $point->monitoring_section_id !== (int) $section->id) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-punti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['point' => 'Il punto selezionato non appartiene alla sezione scelta.']);
        }

        $quickAction = $request->input('quick_action');
        if (in_array($quickAction, ['hide', 'show', 'delete'], true)) {
            if ($quickAction === 'delete') {
                if ($point->checkPoints()->exists()) {
                    $point->update(['is_active' => false]);

                    return redirect()
                        ->route('monitoraggi.index', [
                            'view' => 'gestione-punti',
                            'env' => $section->environment ?: 'produzione',
                        ])
                        ->with('status', "Punto '{$point->title}' oscurato: e gia usato nello storico e non puo essere eliminato.");
                }

                $pointTitle = $point->title;
                $point->delete();

                return redirect()
                    ->route('monitoraggi.index', [
                        'view' => 'gestione-punti',
                        'env' => $section->environment ?: 'produzione',
                    ])
                    ->with('status', "Punto '{$pointTitle}' eliminato da '{$section->name}'.");
            }

            $targetActive = $quickAction === 'show';

            $point->update([
                'is_active' => $targetActive,
            ]);

            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-punti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->with('status', $targetActive
                    ? "Punto '{$point->title}' riattivato in '{$section->name}'."
                    : "Punto '{$point->title}' oscurato in '{$section->name}'.");
        }

        $isWater = $section->environment === 'acque';
        $data = $request->validate([
            'legacy_code' => ['nullable', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'monitoring_department_id' => ['nullable', 'integer', 'exists:monitoring_departments,id'],
            'area_label' => ['nullable', 'string', 'max:255'],
            'sample_kind' => ['required', 'string', 'max:50'],
            'default_volume_liters' => ['nullable', 'integer', 'min:0'],
            'default_exposure_hours' => ['nullable', 'integer', 'in:3,4'],
            'alert_limit' => ['nullable', 'string', 'max:255'],
            'action_limit' => ['nullable', 'string', 'max:255'],
            'requires_operational_status' => [$isWater ? 'nullable' : 'required', 'boolean'],
            'requires_product_lot' => [$isWater ? 'nullable' : 'required', 'boolean'],
            'water_analyses' => ['sometimes', 'array'],
            'water_analyses.*' => ['string', 'distinct', Rule::in(array_keys(SamplingPoint::WATER_ANALYSES))],
            'is_active' => ['required', 'boolean'],
        ]);

        $departmentId = $data['monitoring_department_id'] ?? null;
        if ($departmentId && ! $section->departments()->whereKey($departmentId)->exists()) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-punti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['monitoring_department_id' => 'Il tipo di campionamento selezionato non appartiene alla sezione scelta.']);
        }

        $point->update([
            'monitoring_department_id' => $departmentId,
            'legacy_code' => $data['legacy_code'] ?? null,
            'title' => $data['title'],
            'area_label' => $data['area_label'] ?? null,
            'sample_kind' => $data['sample_kind'],
            'default_volume_liters' => $data['sample_kind'] === 'air_active'
                ? ($data['default_volume_liters'] ?? null)
                : null,
            'default_exposure_hours' => $data['sample_kind'] === 'air_passive'
                ? ($data['default_exposure_hours'] ?? null)
                : null,
            'alert_limit' => array_key_exists('alert_limit', $data) ? $data['alert_limit'] : $point->alert_limit,
            'action_limit' => array_key_exists('action_limit', $data) ? $data['action_limit'] : $point->action_limit,
            'requires_operational_status' => $isWater ? $point->requires_operational_status : (bool) $data['requires_operational_status'],
            'requires_product_lot' => $isWater ? $point->requires_product_lot : (bool) $data['requires_product_lot'],
            'water_analyses' => $isWater ? ($data['water_analyses'] ?? []) : $point->water_analyses,
            'is_active' => (bool) $data['is_active'],
        ]);

        return redirect()
            ->route('monitoraggi.index', [
                'view' => 'gestione-punti',
                'env' => $section->environment ?: 'produzione',
            ])
            ->with('status', "Punto '{$point->title}' aggiornato in '{$section->name}'.");
    }

    /**
     * Create a new department for a section.
     */
    public function storeDepartment(Request $request, MonitoringSection $section): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:50'],
            'readings_count' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $name = trim($data['name']);

        $exists = $section->departments()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-reparti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['name' => 'Esiste gia un reparto con questo nome nella sezione selezionata.']);
        }

        $lastSortOrder = (float) ($section->departments()->max('sort_order') ?? 0);

        $section->departments()->create([
            'name' => $name,
            'code' => filled($data['code'] ?? null) ? trim((string) $data['code']) : null,
            'readings_count' => $data['readings_count'],
            'sort_order' => $lastSortOrder + 10,
            'is_active' => true,
        ]);

        return redirect()
            ->route('monitoraggi.index', [
                'view' => 'gestione-reparti',
                'env' => $section->environment ?: 'produzione',
            ])
            ->with('status', "Nuovo reparto aggiunto in '{$section->name}'.");
    }

    /**
     * Update an existing department in a section.
     */
    public function updateDepartment(
        Request $request,
        MonitoringSection $section,
        MonitoringDepartment $department
    ): RedirectResponse {
        if ((int) $department->monitoring_section_id !== (int) $section->id) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-reparti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['department' => 'Il tipo di campionamento selezionato non appartiene alla sezione scelta.']);
        }

        $quickAction = $request->input('quick_action');
        if (in_array($quickAction, ['hide', 'show', 'delete'], true)) {
            if ($quickAction === 'delete') {
                $departmentName = $department->name;
                $department->delete();

                return redirect()
                    ->route('monitoraggi.index', [
                        'view' => 'gestione-reparti',
                        'env' => $section->environment ?: 'produzione',
                    ])
                    ->with('status', "Reparto '{$departmentName}' eliminato da '{$section->name}'.");
            }

            $targetActive = $quickAction === 'show';

            $department->update([
                'is_active' => $targetActive,
            ]);

            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-reparti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->with('status', $targetActive
                    ? "Reparto '{$department->name}' riattivato in '{$section->name}'."
                    : "Reparto '{$department->name}' oscurato in '{$section->name}'.");
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:50'],
            'readings_count' => ['required', 'integer', 'min:1', 'max:10'],
            'is_active' => ['required', 'boolean'],
        ]);

        $name = trim($data['name']);

        $duplicate = $section->departments()
            ->where('id', '!=', $department->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($duplicate) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-reparti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['name' => 'Esiste gia un reparto con questo nome nella sezione selezionata.']);
        }

        $department->update([
            'name' => $name,
            'code' => filled($data['code'] ?? null) ? trim((string) $data['code']) : null,
            'readings_count' => $data['readings_count'],
            'is_active' => (bool) $data['is_active'],
        ]);

        return redirect()
            ->route('monitoraggi.index', [
                'view' => 'gestione-reparti',
                'env' => $section->environment ?: 'produzione',
            ])
            ->with('status', "Reparto aggiornato in '{$section->name}'.");
    }

    /**
     * Restore a soft-deleted department and make it available again.
     */
    public function restoreDepartment(
        MonitoringSection $section,
        MonitoringDepartment $department
    ): RedirectResponse {
        if ((int) $department->monitoring_section_id !== (int) $section->id || ! $department->trashed()) {
            abort(404, 'Reparto non disponibile per il ripristino.');
        }

        $department->restore();
        $department->update(['is_active' => true]);

        return redirect()
            ->route('monitoraggi.index', [
                'view' => 'gestione-reparti',
                'env' => $section->environment ?: 'produzione',
            ])
            ->with('status', "Reparto '{$department->name}' ripristinato in '{$section->name}'.");
    }

    /**
     * Create a monitoring section in the selected environment.
     */
    public function storeSection(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'environment' => ['required', 'in:produzione,clean_room,acque,operatori'],
            'sub_environment' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255'],
        ]);

        $name = trim($data['name']);
        $environment = $data['environment'];
        $subEnvironment = filled($data['sub_environment'] ?? null) ? trim($data['sub_environment']) : null;
        $sections = MonitoringSection::query()
            ->where('environment', $environment)
            ->when($subEnvironment, fn ($query) => $query->where('sub_environment', $subEnvironment), fn ($query) => $query->whereNull('sub_environment'));

        if ((clone $sections)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            return redirect()
                ->route('monitoraggi.index', array_filter([
                    'view' => 'gestione-sezioni',
                    'env' => $environment,
                    'sub' => $subEnvironment,
                ]))
                ->withErrors(['name' => 'Esiste gia una sezione con questo nome nell\'ambiente selezionato.']);
        }

        $baseCode = Str::slug(filled($data['code'] ?? null) ? $data['code'] : $name) ?: 'sezione';
        $code = $baseCode;
        $suffix = 2;

        while (MonitoringSection::query()->where('code', $code)->exists()) {
            $code = "{$baseCode}-{$suffix}";
            $suffix++;
        }

        MonitoringSection::query()->create([
            'code' => $code,
            'environment' => $environment,
            'sub_environment' => $subEnvironment,
            'name' => $name,
            'sort_order' => ((float) ((clone $sections)->max('sort_order') ?? 0)) + 10,
            'is_active' => true,
        ]);

        return redirect()
            ->route('monitoraggi.index', array_filter([
                'view' => 'gestione-sezioni',
                'env' => $environment,
                'sub' => $subEnvironment,
            ]))
            ->with('status', "Nuova sezione '{$name}' aggiunta.");
    }

    /**
     * Rename a monitoring section and optionally update its code.
     */
    public function updateSection(Request $request, MonitoringSection $section): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => [
                'integer',
                Rule::exists('monitoring_section_images', 'id')
                    ->where('monitoring_section_id', $section->id),
            ],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        if (
            ! in_array($section->environment, ['produzione', 'clean_room', 'acque'], true)
            && ($request->hasFile('image') || ! empty($data['images'] ?? []) || $request->boolean('remove_image') || ! empty($data['remove_images'] ?? []))
        ) {
            return back()->withErrors([
                'images' => 'Le immagini sono disponibili solo per Produzione, Clean room e Acque.',
            ]);
        }

        $name = trim($data['name']);
        $matchingSections = MonitoringSection::query()
            ->where('environment', $section->environment)
            ->where('id', '!=', $section->id)
            ->when($section->sub_environment, fn ($query) => $query->where('sub_environment', $section->sub_environment), fn ($query) => $query->whereNull('sub_environment'));

        if ((clone $matchingSections)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            return redirect()
                ->route('monitoraggi.index', array_filter([
                    'view' => 'gestione-sezioni',
                    'env' => $section->environment,
                    'sub' => $section->sub_environment,
                ]))
                ->withErrors(['name' => 'Esiste gia una sezione con questo nome nell\'ambiente selezionato.']);
        }

        $attributes = ['name' => $name];
        if (filled($data['code'] ?? null)) {
            $code = Str::slug($data['code']);

            if ($code === '') {
                return back()->withErrors(['code' => 'Il codice sezione non e valido.']);
            }

            if (MonitoringSection::query()->where('code', $code)->whereKeyNot($section->id)->exists()) {
                return back()->withErrors(['code' => 'Il codice sezione e gia utilizzato.']);
            }

            $attributes['code'] = $code;
        }

        $previousImagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('monitoring-sections', 'public');

            if ($imagePath === false) {
                return back()->withErrors([
                    'image' => 'Non è stato possibile salvare l’immagine della sezione.',
                ]);
            }

            $attributes['image_path'] = $imagePath;
            $previousImagePath = $section->image_path;
        } elseif ($request->boolean('remove_image') && $section->image_path) {
            $attributes['image_path'] = null;
            $previousImagePath = $section->image_path;
        }

        $section->update($attributes);

        if ($previousImagePath) {
            Storage::disk('public')->delete($previousImagePath);
        }

        foreach ($request->file('images', []) as $image) {
            $imagePath = $image->store('monitoring-sections', 'public');

            if ($imagePath === false) {
                return back()->withErrors([
                    'images' => 'Non è stato possibile salvare una delle immagini della sezione.',
                ]);
            }

            $section->images()->create(['image_path' => $imagePath]);
        }

        $imagesToRemove = $section->images()
            ->whereIn('id', $data['remove_images'] ?? [])
            ->get();

        foreach ($imagesToRemove as $image) {
            if (! Storage::disk('public')->delete($image->image_path)) {
                return back()->withErrors([
                    'remove_images' => 'Non è stato possibile rimuovere una delle immagini della sezione.',
                ]);
            }

            $image->delete();
        }

        return redirect()
            ->route('monitoraggi.index', array_filter([
                'view' => 'gestione-sezioni',
                'env' => $section->environment,
                'sub' => $section->sub_environment,
            ]))
            ->with('status', "Sezione '{$section->name}' aggiornata.");
    }

    /**
     * Move a section up or down within its environment.
     */
    public function moveSection(Request $request, MonitoringSection $section): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $sections = MonitoringSection::query()
            ->where('environment', $section->environment)
            ->when($section->sub_environment, fn ($query) => $query->where('sub_environment', $section->sub_environment), fn ($query) => $query->whereNull('sub_environment'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'sort_order']);
        $index = $sections->search(fn ($item) => (int) $item->id === (int) $section->id);
        $targetIndex = $index === false ? null : ($data['direction'] === 'up' ? $index - 1 : $index + 1);

        if ($targetIndex === null || ! isset($sections[$targetIndex])) {
            return redirect()
                ->route('monitoraggi.index', array_filter([
                    'view' => 'gestione-sezioni',
                    'env' => $section->environment,
                    'sub' => $section->sub_environment,
                ]))
                ->with('status', 'La sezione e gia alla posizione limite.');
        }

        $targetSection = $sections[$targetIndex];

        DB::transaction(function () use ($section, $targetSection): void {
            $currentOrder = (float) $section->sort_order;

            $section->update(['sort_order' => $targetSection->sort_order]);
            MonitoringSection::query()->whereKey($targetSection->id)->update(['sort_order' => $currentOrder]);
        });

        return redirect()
            ->route('monitoraggi.index', array_filter([
                'view' => 'gestione-sezioni',
                'env' => $section->environment,
                'sub' => $section->sub_environment,
            ]))
            ->with('status', 'Ordine sezioni aggiornato.');
    }

    /**
     * Hide or restore an entire monitoring section without changing its departments or points.
     */
    public function updateSectionVisibility(Request $request, MonitoringSection $section): RedirectResponse
    {
        $data = $request->validate([
            'visibility_action' => ['required', 'in:hide,show'],
        ]);

        $isActive = $data['visibility_action'] === 'show';

        $section->update(['is_active' => $isActive]);

        return redirect()
            ->route('monitoraggi.index', array_filter([
                'view' => 'gestione-reparti',
                'env' => $section->environment ?: 'produzione',
                'sub' => $section->sub_environment ?: null,
            ]))
            ->with('status', $isActive
                ? "Sezione '{$section->name}' riattivata."
                : "Sezione '{$section->name}' oscurata per gli operatori.");
    }

    /**
     * Move department up or down inside a section.
     */
    public function moveDepartment(
        Request $request,
        MonitoringSection $section,
        MonitoringDepartment $department
    ): RedirectResponse {
        if ((int) $department->monitoring_section_id !== (int) $section->id) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-reparti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['department' => 'Il tipo di campionamento selezionato non appartiene alla sezione scelta.']);
        }

        $data = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $departments = $section->departments()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'sort_order']);

        $index = $departments->search(fn ($item) => (int) $item->id === (int) $department->id);
        if ($index === false) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-reparti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['department' => 'Reparto non trovato in elenco.']);
        }

        $targetIndex = $data['direction'] === 'up' ? $index - 1 : $index + 1;

        if (! isset($departments[$targetIndex])) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-reparti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->with('status', 'Il reparto e gia alla posizione limite.');
        }

        $targetDepartment = $departments[$targetIndex];

        DB::transaction(function () use ($department, $targetDepartment): void {
            $currentOrder = (float) $department->sort_order;
            $targetOrder = (float) $targetDepartment->sort_order;

            $department->update(['sort_order' => $targetOrder]);

            MonitoringDepartment::query()
                ->whereKey($targetDepartment->id)
                ->update(['sort_order' => $currentOrder]);
        });

        return redirect()
            ->route('monitoraggi.index', [
                'view' => 'gestione-reparti',
                'env' => $section->environment ?: 'produzione',
            ])
            ->with('status', "Ordine reparti aggiornato in '{$section->name}'.");
    }

    /**
     * Move a sampling point up or down inside a section.
     */
    public function movePoint(
        Request $request,
        MonitoringSection $section,
        SamplingPoint $point
    ): RedirectResponse {
        if ((int) $point->monitoring_section_id !== (int) $section->id) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-punti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['point' => 'Il punto selezionato non appartiene alla sezione scelta.']);
        }

        $data = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $points = $section->samplingPoints()
            ->orderBy('sort_order')
            ->get(['id', 'sort_order']);

        $index = $points->search(fn ($item) => (int) $item->id === (int) $point->id);
        if ($index === false) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-punti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->withErrors(['point' => 'Punto non trovato in elenco.']);
        }

        $targetIndex = $data['direction'] === 'up' ? $index - 1 : $index + 1;

        if (! isset($points[$targetIndex])) {
            return redirect()
                ->route('monitoraggi.index', [
                    'view' => 'gestione-punti',
                    'env' => $section->environment ?: 'produzione',
                ])
                ->with('status', 'Il punto e gia alla posizione limite.');
        }

        $targetPoint = $points[$targetIndex];

        DB::transaction(function () use ($point, $targetPoint): void {
            $currentOrder = (float) $point->sort_order;
            $targetOrder = (float) $targetPoint->sort_order;

            $point->update(['sort_order' => $targetOrder]);

            SamplingPoint::query()
                ->whereKey($targetPoint->id)
                ->update(['sort_order' => $currentOrder]);
        });

        return redirect()
            ->route('monitoraggi.index', [
                'view' => 'gestione-punti',
                'env' => $section->environment ?: 'produzione',
            ])
            ->with('status', "Ordine punti aggiornato in '{$section->name}'.");
    }

    /**
     * Resolve decimal ordering to place a point before/after another one.
     */
    private function resolveSortOrder($points, string $position, ?int $anchorPointId): float
    {
        if ($points->isEmpty()) {
            return 100.000;
        }

        if ($position === 'end' || ! $anchorPointId) {
            return round((float) $points->last()->sort_order + 10, 3);
        }

        $index = $points->search(fn ($point) => (int) $point->id === (int) $anchorPointId);
        if ($index === false) {
            return round((float) $points->last()->sort_order + 10, 3);
        }

        $anchor = (float) $points[$index]->sort_order;

        if ($position === 'before') {
            $previous = $index > 0 ? (float) $points[$index - 1]->sort_order : $anchor - 10;

            return round(($previous + $anchor) / 2, 3);
        }

        $next = $index < ($points->count() - 1)
            ? (float) $points[$index + 1]->sort_order
            : $anchor + 10;

        return round(($anchor + $next) / 2, 3);
    }
}
