<?php

namespace Tests\Feature;

use App\Models\MicrobiologicalCheck;
use App\Models\MonitoringSection;
use App\Models\SamplingOperator;
use App\Models\SamplingPoint;
use App\Models\SamplingSession;
use App\Models\SamplingUniform;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SamplingSessionPhaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Use the relevant migrations without the MySQL-only legacy signer migration.
        foreach ([
            '2014_10_12_000000_create_users_table',
            '2026_07_08_000001_create_monitoring_sections_table',
            '2026_07_08_000002_create_sampling_points_table',
            '2026_07_08_000003_create_microbiological_checks_table',
            '2026_07_08_000004_create_microbiological_check_points_table',
            '2026_07_09_000005_create_monitoring_departments_table',
            '2026_07_09_100000_add_role_to_users_table',
            '2026_07_13_000006_add_environment_to_monitoring_sections_table',
            '2026_07_13_000007_add_sub_environment_to_monitoring_sections_table',
            '2026_07_13_000008_extend_microbiological_check_points_for_clean_room',
            '2026_07_13_000009_add_product_batch_to_microbiological_checks_table',
            '2026_07_15_000010_add_water_header_fields_to_microbiological_checks_table',
            '2026_07_15_000011_add_water_result_fields_to_microbiological_check_points_table',
            '2026_07_15_000012_add_sampled_time_to_microbiological_checks_table',
            '2026_07_21_000013_unify_water_sections_and_add_incubation_signatures',
            '2026_07_21_000014_add_water_pdf_result_fields_to_microbiological_check_points_table',
            '2026_07_21_000015_add_water_sampling_sheet_fields_to_microbiological_checks_table',
            '2026_07_27_000018_create_microbiological_check_phase_logs_table',
            '2026_07_27_000020_add_reason_to_microbiological_check_phase_logs_table',
            '2026_07_28_000021_add_readings_count_to_monitoring_departments_table',
            '2026_07_28_000022_create_microbiological_check_readings_table',
            '2026_07_29_000025_add_default_exposure_hours_to_sampling_points_table',
            '2026_07_29_000026_add_soft_deletes_to_microbiological_checks_table',
            '2026_07_29_000027_add_soft_deletes_to_monitoring_departments_table',
            '2026_09_03_000029_add_sampling_session_id_to_microbiological_checks_table',
            '2026_09_03_000030_create_sampling_sessions_table',
            '2026_11_24_000001_add_operator_sampling_details',
            '2026_11_24_000002_create_sampling_uniforms_table',
            '2026_11_12_000001_add_image_path_to_monitoring_sections_table',
            '2026_12_22_000001_create_monitoring_section_images_table',
            '2026_11_19_000001_add_water_analyses_to_sampling_points_table',
            '2026_11_19_000002_add_water_analysis_results_to_check_points_table',
            '2026_12_10_000001_create_production_pdf_revisions_table',
            '2026_12_17_000001_create_operator_pdf_revisions_table',
            '2026_12_21_000001_add_limits_to_sampling_points_table',
            '2026_12_21_000002_create_sampling_field_locks',
            '2026_12_23_150242_add_incubation_finished_on_to_microbiological_checks_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }

        Schema::table('microbiological_checks', function (Blueprint $table): void {
            $table->unsignedBigInteger('sampling_completed_by_user_id')->nullable();
            $table->unsignedBigInteger('first_reading_completed_by_user_id')->nullable();
            $table->unsignedBigInteger('second_reading_completed_by_user_id')->nullable();
        });

        (require database_path('migrations/2026_07_28_000023_create_microbiological_check_phase_states_table.php'))->up();
        (require database_path('migrations/2026_12_02_000001_add_closure_to_sampling_sessions_table.php'))->up();
    }

    public function test_admin_can_configure_water_analyses_for_new_and_existing_points(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $section = MonitoringSection::query()->create([
            'code' => 'water',
            'name' => 'Acque',
            'environment' => 'acque',
            'is_active' => true,
        ]);
        $existing = $section->samplingPoints()->create([
            'title' => 'Punto esistente',
            'sample_kind' => 'water',
            'requires_operational_status' => true,
            'requires_product_lot' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'gestione-punti', 'env' => 'acque']))
            ->assertOk()
            ->assertSee('Locale (opzionale)')
            ->assertDontSee('Richiede stato operativo')
            ->assertDontSee('Richiede lotto prodotto')
            ->assertDontSee('Tipologia specifica')
            ->assertSee('name="water_analyses[]" value="pseudomonas" checked', false);
        $existingForm = explode('</form>', explode('action="'.route('monitoraggi.points.update', [$section, $existing]).'"', $response->getContent())[1])[0];
        $this->assertStringContainsString('name="water_analyses[]" value="pseudomonas" checked', $existingForm);

        $this->post(route('monitoraggi.points.store', $section), [
            'title' => 'Nuovo punto',
            'area_label' => 'Locale 1',
            'water_analyses' => ['appearance', 'ph', 'r2a'],
            'insert_position' => 'end',
        ])->assertSessionHasNoErrors();

        $created = $section->samplingPoints()->where('title', 'Nuovo punto')->firstOrFail();
        $this->assertSame('water', $created->sample_kind);
        $this->assertSame(['appearance', 'ph', 'r2a'], $created->water_analyses);
        $this->assertEquals(0, $created->requires_operational_status);
        $this->assertEquals(0, $created->requires_product_lot);

        $payload = ['title' => 'Punto esistente', 'sample_kind' => 'water', 'is_active' => '1'];
        $this->patch(route('monitoraggi.points.update', [$section, $existing]), $payload)
            ->assertSessionHasNoErrors();

        $existing->refresh();
        $this->assertSame([], $existing->water_analyses);
        $this->assertEquals(1, $existing->requires_operational_status);
        $this->assertEquals(1, $existing->requires_product_lot);

        $this->patch(route('monitoraggi.points.update', [$section, $existing]), $payload + [
            'water_analyses' => ['coliforms', 'enterococci'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['coliforms', 'enterococci'], $existing->fresh()->water_analyses);

        $response = $this->get(route('monitoraggi.index', ['view' => 'gestione-punti', 'env' => 'acque']))->assertOk();
        $existingForm = explode('</form>', explode('action="'.route('monitoraggi.points.update', [$section, $existing]).'"', $response->getContent())[1])[0];
        $this->assertStringContainsString('name="water_analyses[]" value="coliforms" checked', $existingForm);
        $this->assertStringContainsString('name="water_analyses[]" value="ph" >', $existingForm);

        $this->patch(route('monitoraggi.points.update', [$section, $existing]), $payload + [
            'water_analyses' => ['not-an-analysis'],
        ])->assertSessionHasErrors('water_analyses.0');
        $this->assertSame(['coliforms', 'enterococci'], $existing->fresh()->water_analyses);
    }

    public function test_non_water_point_management_keeps_its_existing_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $section = MonitoringSection::query()->create([
            'code' => 'production',
            'name' => 'Produzione',
            'environment' => 'produzione',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'gestione-punti', 'env' => 'produzione']))
            ->assertOk()
            ->assertSee('Area dettagliata (opzionale)')
            ->assertSee('Richiede stato operativo')
            ->assertSee('Richiede lotto prodotto')
            ->assertDontSee('name="water_analyses[]"', false);

        $this->post(route('monitoraggi.points.store', $section), [
            'title' => 'Punto produzione',
            'sample_kind' => 'air_active',
            'requires_operational_status' => '1',
            'requires_product_lot' => '0',
            'insert_position' => 'end',
        ])->assertSessionHasNoErrors();
        $point = $section->samplingPoints()->firstOrFail();
        $this->assertSame('air_active', $point->sample_kind);
        $this->assertEquals(1, $point->requires_operational_status);
        $this->assertEquals(0, $point->requires_product_lot);
    }

    public function test_admin_can_manage_text_limits_for_points_in_all_environments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operatore']);

        foreach (['produzione', 'clean_room', 'acque', 'operatori'] as $environment) {
            $section = MonitoringSection::query()->create([
                'code' => 'limits-'.$environment,
                'name' => 'Sezione '.$environment,
                'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'is_active' => true,
            ]);
            $payload = [
                'title' => 'Punto '.$environment,
                'sample_kind' => $environment === 'acque' ? 'water' : 'surface_contact',
                'requires_operational_status' => '0',
                'requires_product_lot' => '0',
                'insert_position' => 'end',
                'alert_limit' => '< 5 UFC',
                'action_limit' => '0',
            ];
            $this->actingAs($operator)->post(route('monitoraggi.points.store', $section), $payload)->assertForbidden();
            $this->actingAs($admin)->post(route('monitoraggi.points.store', $section), $payload)->assertSessionHasNoErrors();
            $point = $section->samplingPoints()->firstOrFail();
            $this->assertSame('< 5 UFC', $point->alert_limit);
            $this->assertSame('0', $point->action_limit);

            $this->get(route('monitoraggi.index', ['view' => 'gestione-punti', 'env' => $environment]))
                ->assertOk()->assertSee('Limite di allerta')->assertSee('Limite di azione')
                ->assertSee('value="&lt; 5 UFC"', false);

            $update = $payload + ['is_active' => '1'];
            $update['alert_limit'] = 'Tra 5 e 10';
            $update['action_limit'] = '';
            $this->patch(route('monitoraggi.points.update', [$section, $point]), $update)->assertSessionHasNoErrors();
            $this->assertSame('Tra 5 e 10', $point->fresh()->alert_limit);
            $this->assertNull($point->fresh()->action_limit);

            $update['alert_limit'] = str_repeat('a', 256);
            $this->patch(route('monitoraggi.points.update', [$section, $point]), $update)->assertSessionHasErrors('alert_limit');
            $this->assertSame('Tra 5 e 10', $point->fresh()->alert_limit);
        }
    }

    public function test_water_session_header_is_shared_without_overwriting_section_specific_data(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'acque',
            'header' => [
                'sampled_on' => '2026-11-19',
                'facility_name' => 'Dato precedente della sessione',
                'incubation_started_signature' => null,
            ],
            'created_by_user_id' => $operator->id,
        ]);
        $checks = [];
        foreach (['water1', 'water2'] as $code) {
            $section = MonitoringSection::query()->create([
                'code' => $code, 'name' => $code, 'environment' => 'acque', 'is_active' => true,
            ]);
            $checks[] = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id, 'sampling_session_id' => $session->id,
                'sampled_on' => '2026-11-19', 'facility_name' => $code,
                'incubation_started_signature' => 'Firma '.$code, 'r2a_incubator_code' => 'Inc '.$code,
                'r2a_incubation_finished_on' => '2026-11-25',
            ]);
        }

        $response = $this->actingAs($operator)->get(route('monitoraggi.index', [
            'view' => 'nuovo', 'env' => 'acque', 'session' => $session->id,
        ]))->assertOk();
        $headerForm = explode('</form>', explode('action="'.route('monitoraggi.sessions.update', $session).'"', $response->getContent())[1])[0];
        foreach ([
            'membrane_lot', 'bottle_sterilization_lot', 'r2a_agar_lot', 'r2a_agar_expires_on',
            'coliform_agar_lot', 'coliform_agar_expires_on', 'pseudomonas_cn_lot', 'pseudomonas_cn_expires_on',
            'slanetz_bartley_lot', 'slanetz_bartley_expires_on', 'incubation_finished_on',
        ] as $field) {
            $this->assertStringContainsString('name="'.$field.'"', $headerForm);
        }
        $this->assertStringNotContainsString('name="media_lot"', $headerForm);
        $this->assertStringNotContainsString('name="swab_lot"', $headerForm);
        $this->assertMatchesRegularExpression('/id="session_incubation_started_on".*id="session_incubation_finished_on".*id="session_operator_name"/s', $headerForm);
        $response->assertSee("I dati condivisi si modificano nell'intestazione della sessione.", false);

        $header = [
            'sampling_session_id' => $session->id, 'environment' => 'acque',
            'sampled_on' => '2026-11-20', 'incubation_started_on' => '2026-11-21',
            'incubation_finished_on' => '2026-11-26',
            'operator_name' => 'Operatore', 'cq_operator_name' => 'CQ',
            'membrane_lot' => 'M1', 'bottle_sterilization_lot' => 'S1',
            'r2a_agar_lot' => 'R1', 'r2a_agar_expires_on' => '2027-01-01',
            'coliform_agar_lot' => 'C1', 'coliform_agar_expires_on' => '2027-02-01',
            'pseudomonas_cn_lot' => 'P1', 'pseudomonas_cn_expires_on' => '2027-03-01',
            'slanetz_bartley_lot' => 'B1', 'slanetz_bartley_expires_on' => '2027-04-01',
        ];
        $this->put(route('monitoraggi.sessions.update', $session), $header)->assertSessionHasNoErrors();
        foreach (array_diff_key($header, array_flip(['sampling_session_id', 'environment'])) as $field => $value) {
            $this->assertSame($value, $session->fresh()->header[$field]);
            foreach ($checks as $check) {
                $this->assertSame($value, $check->fresh()->getAttribute($field));
            }
        }
        foreach ($checks as $index => $check) {
            $check->refresh();
            $this->assertSame('water'.($index + 1), $check->facility_name);
            $this->assertSame('Firma water'.($index + 1), $check->incubation_started_signature);
            $this->assertSame('Inc water'.($index + 1), $check->r2a_incubator_code);
            $this->assertSame('2026-11-25', $check->r2a_incubation_finished_on);
        }
        $this->assertSame('Dato precedente della sessione', $session->fresh()->header['facility_name']);

        $check = $checks[0];
        $this->patch(route('monitoraggi.checks.update', [$check->section, $check]), [
            'sampled_on' => '2026-11-20', 'facility_name' => 'Nuovo stabilimento',
            'incubation_started_signature' => 'Nuova firma', 'r2a_incubator_code' => 'Nuovo incubatore',
            'incubation_finished_on' => '2030-01-01',
        ])->assertSessionHasNoErrors();
        $check->refresh();
        $this->assertSame('Nuovo stabilimento', $check->facility_name);
        $this->assertSame('Nuova firma', $check->incubation_started_signature);
        $this->assertSame('Nuovo incubatore', $check->r2a_incubator_code);
        $this->assertSame('R1', $check->r2a_agar_lot);
        $this->assertSame('2026-11-26', $check->incubation_finished_on);
        $this->assertSame('water2', $checks[1]->fresh()->facility_name);

        $newSection = MonitoringSection::query()->create([
            'code' => 'water3', 'name' => 'water3', 'environment' => 'acque', 'is_active' => true,
        ]);
        $this->get(route('monitoraggi.index', [
            'view' => 'nuovo', 'env' => 'acque', 'session' => $session->id,
        ]))->assertOk()->assertSee('value="R1"', false)
            ->assertSee('id="session_incubation_finished_on" type="date" name="incubation_finished_on" value="2026-11-26"', false);
        $this->post(route('monitoraggi.checks.store', $newSection), [
            'sampling_session_id' => $session->id,
            'facility_name' => 'Terzo stabilimento',
            'sampled_time' => '10:30',
            'incubation_started_signature' => 'Firma terza sezione',
        ])->assertSessionHasNoErrors();
        $newCheck = $newSection->checks()->firstOrFail();
        $this->assertSame('Terzo stabilimento', $newCheck->facility_name);
        $this->assertSame('10:30', $newCheck->sampled_time);
        $this->assertSame('Firma terza sezione', $newCheck->incubation_started_signature);
        $this->assertSame('R1', $newCheck->r2a_agar_lot);
        $this->assertSame('2026-11-26', $newCheck->incubation_finished_on);

        $invalidHeader = array_merge($header, ['r2a_agar_expires_on' => 'not-a-date']);
        $this->put(route('monitoraggi.sessions.update', $session), $invalidHeader)
            ->assertSessionHasErrors('r2a_agar_expires_on');
        $this->assertSame('2027-01-01', $session->fresh()->header['r2a_agar_expires_on']);

        $this->put(route('monitoraggi.sessions.update', $session), array_merge($header, [
            'incubation_finished_on' => 'not-a-date',
        ]))->assertSessionHasErrors('incubation_finished_on');
        $this->assertSame('2026-11-26', $session->fresh()->header['incubation_finished_on']);
        $this->assertSame('2026-11-26', $check->fresh()->incubation_finished_on);

        $this->put(route('monitoraggi.sessions.update', $session), array_merge($header, [
            'incubation_finished_on' => '',
        ]))->assertSessionHasNoErrors();
        $this->assertNull($session->fresh()->header['incubation_finished_on']);
        foreach (array_merge($checks, [$newCheck]) as $savedCheck) {
            $this->assertNull($savedCheck->fresh()->incubation_finished_on);
        }
    }

    public function test_other_session_headers_keep_their_existing_lot_fields(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $response = $this->actingAs($operator)
            ->get(route('monitoraggi.index', ['view' => 'nuovo', 'env' => 'produzione']))
            ->assertOk();
        $response->assertSee('id="session_media_lot"', false)
            ->assertSee('id="session_swab_lot"', false)
            ->assertDontSee('id="session_product_batch"', false)
            ->assertDontSee('id="session_incubation_finished_on"', false)
            ->assertDontSee('id="session_membrane_lot"', false);
    }

    public function test_admin_can_open_operator_environment_without_a_sampling_session(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        MonitoringSection::query()->create([
            'code' => 'operatori_slide',
            'name' => 'Operatori - Slide',
            'environment' => 'operatori',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('monitoraggi.index', ['env' => 'operatori']))
            ->assertOk()
            ->assertSee('Operatori - Slide')
            ->assertDontSee('class="operator-session-form"', false)
            ->assertSee('La compilazione del campionamento e consentita solo agli utenti con ruolo operatore.');
    }

    public function test_operator_sampling_uses_one_section_picker_and_saves_operator_details(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'operatori',
            'header' => ['sampled_on' => '2026-11-24'],
            'created_by_user_id' => $operator->id,
        ]);
        $sections = collect(['Enteropluri-Test', 'Slide'])->map(function (string $name): MonitoringSection {
            $section = MonitoringSection::query()->create([
                'code' => str_replace('-', '_', strtolower($name)),
                'name' => 'Operatori - '.$name,
                'environment' => 'operatori',
                'is_active' => true,
            ]);
            $section->samplingPoints()->create([
                'legacy_code' => '501',
                'title' => 'Mano destra',
                'sample_kind' => 'surface_contact',
                'requires_operational_status' => false,
                'requires_product_lot' => false,
                'is_active' => true,
            ]);

            return $section;
        });
        $sampledOperator = SamplingOperator::query()->where('name', 'PAMELA ASSOGNA')->firstOrFail();

        $response = $this->actingAs($operator)->get(route('monitoraggi.index', [
            'view' => 'nuovo',
            'env' => 'operatori',
            'session' => $session->id,
        ]))->assertOk();
        $response->assertSee('data-operator-section-select', false)
            ->assertSee('name="operator_section"', false)
            ->assertSee('Operatore campionato')
            ->assertSee('Divisa indossata')
            ->assertSee('Tuta blu')
            ->assertSee('PAMELA ASSOGNA')
            ->assertSee('name="notes" value=""', false)
            ->assertDontSee('Visualizza firme')
            ->assertDontSee('<details class="section"', false)
            ->assertDontSee('Firma campionatore')
            ->assertDontSee('Inizio incubazione');
        $page = $response->getContent();
        $this->assertSame(2, substr_count($page, 'data-session-phase-form data-session-has-editable-sections='));
        $this->assertSame(2, substr_count($page, 'data-batch-section-id='));
        $this->assertGreaterThan(strpos($page, 'name="sampled_operator_id"'), strpos($page, 'data-session-phase-form data-session-has-editable-sections='));
        foreach ($sections as $section) {
            $response->assertSee('data-operator-section-panel="'.$section->id.'"', false)
                ->assertSee('name="operator_section" value="'.$section->id.'"', false)
                ->assertSee('data-batch-section-id="'.$section->id.'"', false);
        }

        $header = [
            'sampling_session_id' => $session->id,
            'environment' => 'operatori',
            'sampled_on' => '2026-11-24',
            'cq_operator_name' => 'Operatore CQ',
            'media_lot' => 'PL-123',
            'product_batch' => 'LOT-456',
            'sampled_operator_id' => $sampledOperator->id,
            'operator_uniform' => 'Tuta blu',
            'operator_section' => $sections->last()->id,
        ];
        $this->put(route('monitoraggi.sessions.update', $session), $header)->assertSessionHasNoErrors();
        $this->assertSame($sections->last()->id, $session->fresh()->header['operator_section']);

        $this->post(route('monitoraggi.checks.store', $sections->first()), [
            'sampling_session_id' => $session->id,
        ])->assertSessionHasErrors('sampling_session_id');

        $this->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'sampling',
            'operator_section' => $sections->last()->id,
            'checks' => $sections->mapWithKeys(fn (MonitoringSection $section): array => [$section->id => []])->all(),
        ])->assertSessionHasErrors('checks');

        $this->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'sampling',
            'operator_section' => $sections->last()->id,
            'checks' => [$sections->last()->id => []],
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $sections->first()->checks()->count());
        $check = $sections->last()->checks()->firstOrFail();
        $this->assertSame($session->id, $check->sampling_session_id);
        $this->assertSame($sampledOperator->id, $check->sampled_operator_id);
        $this->assertSame('Tuta blu', $check->operator_uniform);
        $this->assertSame('PL-123', $check->media_lot);
        $this->assertSame('LOT-456', $check->product_batch);
        $this->assertSame('Operatore CQ', $check->cq_operator_name);
        $this->assertSame(1, $check->pointResults()->count());
        $this->post(route('monitoraggi.checks.store', $sections->last()), [
            'sampling_session_id' => $session->id,
        ])->assertSessionHasErrors('sampling_session_id');

        $this->assertSame($sampledOperator->id, $session->fresh()->header['sampled_operator_id']);
        $this->assertSame('Tuta blu', $session->fresh()->header['operator_uniform']);
        $this->put(route('monitoraggi.sessions.update', $session), array_merge($header, [
            'operator_section' => $sections->first()->id,
            'media_lot' => 'MODIFIED',
        ]))->assertSessionHasErrors('sampling_session_id');
        $this->assertSame($sections->last()->id, $session->fresh()->header['operator_section']);
        $this->assertSame('PL-123', $session->fresh()->header['media_lot']);
        $this->get(route('monitoraggi.index', [
            'view' => 'nuovo',
            'env' => 'operatori',
            'phase' => 'reading_1',
            'session' => $session->id,
            'operator_section' => $sections->first()->id,
        ]))->assertOk()
            ->assertSee('Intestazione e reparto bloccati dopo il salvataggio della fase di campionamento.')
            ->assertSee('<fieldset disabled', false);

        $this->get(route('monitoraggi.index', [
            'view' => 'nuovo',
            'env' => 'operatori',
            'phase' => 'reading_1',
            'session' => $session->id,
            'operator_section' => $sections->last()->id,
        ]))->assertOk()
            ->assertSee('UFC Piastra 1a Lettura')
            ->assertSee('Mano destra (1)')
            ->assertDontSee('<details class="section"', false);

        $secondSession = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'operatori',
            'header' => ['sampled_on' => '2026-11-24'],
            'created_by_user_id' => $operator->id,
        ]);
        $secondHeader = array_merge($header, [
            'sampling_session_id' => $secondSession->id,
            'operator_section' => $sections->first()->id,
        ]);
        $this->put(route('monitoraggi.sessions.update', $secondSession), $secondHeader)->assertSessionHasNoErrors();
        $this->post(route('monitoraggi.sessions.phase.update', $secondSession), [
            'entry_phase' => 'sampling',
            'operator_section' => $sections->first()->id,
            'checks' => [$sections->first()->id => []],
        ])->assertSessionHasNoErrors();

        $firstDepartmentCheck = $sections->first()->checks()->firstOrFail();
        $this->assertSame($secondSession->id, $firstDepartmentCheck->sampling_session_id);
        $this->assertNotSame($check->sampling_session_id, $firstDepartmentCheck->sampling_session_id);

        $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'operatori']))
            ->assertOk()
            ->assertSee('2 registrazioni')
            ->assertSee('Registrazione reparto');
    }

    public function test_admin_can_delete_a_whole_session_in_every_environment(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['produzione', 'clean_room', 'acque', 'operatori'] as $environment) {
            $section = MonitoringSection::query()->create([
                'code' => 'archive-'.$environment,
                'name' => 'Sezione '.$environment,
                'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'is_active' => true,
            ]);
            $session = SamplingSession::query()->create([
                'id' => (string) Str::uuid(),
                'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'header' => ['sampled_on' => '2026-11-24'],
                'created_by_user_id' => $operator->id,
            ]);
            $check = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id,
                'sampling_session_id' => $session->id,
                'sampled_on' => '2026-11-24',
                'created_by_user_id' => $operator->id,
            ]);
            $otherSection = MonitoringSection::query()->create([
                'code' => 'archive-other-'.$environment,
                'name' => 'Altra sezione '.$environment,
                'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'is_active' => true,
            ]);
            $signedCheck = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $otherSection->id,
                'sampling_session_id' => $session->id,
                'sampled_on' => '2026-11-23',
                'created_by_user_id' => $operator->id,
            ]);
            $signedCheck->phaseStates()->create([
                'phase' => 'reading_1',
                'signed_by_user_id' => $operator->id,
                'signed_at' => now(),
            ]);
            $unrelated = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id,
                'sampled_on' => '2026-11-24',
                'created_by_user_id' => $operator->id,
            ]);
            $previouslyDeleted = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id,
                'sampling_session_id' => $session->id,
                'sampled_on' => '2026-11-22',
                'created_by_user_id' => $operator->id,
            ]);
            $previouslyDeleted->delete();
            $archive = ['view' => 'archivio', 'env' => $environment];

            $this->actingAs($operator)->get(route('monitoraggi.index', $archive))
                ->assertOk()
                ->assertDontSee('action="'.route('monitoraggi.checks.delete', $check).'"', false)
                ->assertDontSee('Gestione amministrativa');
            $this->delete(route('monitoraggi.checks.delete', $check))->assertForbidden();
            $this->actingAs($admin)->get(route('monitoraggi.index', $archive))
                ->assertOk()
                ->assertSee('Gestione amministrativa')
                ->assertSee('action="'.route('monitoraggi.checks.delete', $check).'"', false)
                ->assertSee('Elimina intera sessione');

            $this->delete(route('monitoraggi.checks.delete', $check))
                ->assertSessionHasErrors('deletion_reason');
            $this->assertNotSoftDeleted($check);
            $this->assertNotSoftDeleted($signedCheck);
            $this->delete(route('monitoraggi.checks.delete', $check), ['deletion_reason' => 'Inserimento errato'])
                ->assertSessionHasNoErrors();
            $this->assertSoftDeleted($check);
            $this->assertSoftDeleted($signedCheck);
            $this->assertNotSoftDeleted($unrelated);
            $this->assertDatabaseMissing('microbiological_check_phase_logs', [
                'microbiological_check_id' => $previouslyDeleted->id,
                'action' => 'soft_deleted',
            ]);
            $this->assertDatabaseHas('microbiological_check_phase_logs', [
                'microbiological_check_id' => $check->id,
                'action' => 'soft_deleted',
                'reason' => 'Inserimento errato',
                'performed_by_user_id' => $admin->id,
            ]);
            $this->assertDatabaseHas('microbiological_check_phase_logs', [
                'microbiological_check_id' => $signedCheck->id,
                'action' => 'soft_deleted',
                'reason' => 'Inserimento errato',
                'performed_by_user_id' => $admin->id,
            ]);

            $this->actingAs($operator)->get(route('monitoraggi.index', [
                'view' => 'nuovo', 'env' => $environment, 'session' => $session->id,
            ]))->assertOk()->assertSee('Le sezioni eliminate possono essere ripristinate da un admin');
            $this->put(route('monitoraggi.sessions.update', $session), [
                'sampling_session_id' => $session->id,
                'environment' => $environment,
                'sampled_on' => '2026-11-24',
                'operator_section' => $section->id,
            ])->assertSessionHasErrors('sampling_session_id');
            $this->post(route('monitoraggi.checks.store', $section), [
                'sampling_session_id' => $session->id,
            ])->assertSessionHasErrors('sampling_session_id');

            $this->actingAs($admin)->get(route('monitoraggi.index', $archive + ['archive_status' => 'deleted']))
                ->assertOk()
                ->assertSee('action="'.route('monitoraggi.checks.restore', $check).'"', false);
            $this->patch(route('monitoraggi.checks.restore', $signedCheck))->assertSessionHasNoErrors();
            $this->assertNotSoftDeleted($signedCheck);
            $this->assertSoftDeleted($check);
            $this->assertDatabaseHas('microbiological_check_phase_states', [
                'microbiological_check_id' => $signedCheck->id,
                'phase' => 'reading_1',
                'signed_by_user_id' => $operator->id,
            ]);
        }
    }

    public function test_partially_restored_session_does_not_recreate_other_deleted_sections(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-11-24'],
            'created_by_user_id' => $operator->id,
        ]);
        $sections = collect(['A', 'B'])->map(fn ($name) => MonitoringSection::query()->create([
            'code' => 'archive-section-'.$name,
            'name' => 'Reparto '.$name,
            'environment' => 'produzione',
            'is_active' => true,
        ]));
        $checks = $sections->map(fn ($section) => MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
            'created_by_user_id' => $operator->id,
        ]));

        $archive = $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'produzione']));
        $this->assertSame(1, substr_count($archive->getContent(), 'Elimina intera sessione'));
        $this->actingAs($admin)->delete(route('monitoraggi.checks.delete', $checks[0]))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($checks[0]);
        $this->assertSoftDeleted($checks[1]);
        $this->patch(route('monitoraggi.checks.restore', $checks[1]))->assertSessionHasNoErrors();

        $this->actingAs($operator)->get(route('monitoraggi.index', ['view' => 'nuovo', 'env' => 'produzione', 'session' => $session->id]))
            ->assertOk()
            ->assertDontSee('data-batch-section-id="'.$sections[0]->id.'"', false)
            ->assertSee('data-batch-section-id="'.$sections[1]->id.'"', false);
        $this->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'sampling',
            'checks' => [$sections[0]->id => [], $sections[1]->id => []],
        ])->assertSessionHasErrors('checks');
        $this->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'sampling',
            'checks' => [$sections[1]->id => []],
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, MicrobiologicalCheck::withTrashed()->where('sampling_session_id', $session->id)
            ->where('monitoring_section_id', $sections[0]->id)->count());

        $this->actingAs($admin)->patch(route('monitoraggi.checks.restore', $checks[0]))->assertSessionHasNoErrors();
        $this->actingAs($operator)->get(route('monitoraggi.index', ['view' => 'nuovo', 'env' => 'produzione', 'session' => $session->id]))
            ->assertSee('data-batch-section-id="'.$sections[0]->id.'"', false)
            ->assertSee('data-batch-section-id="'.$sections[1]->id.'"', false);
    }

    public function test_deleted_operator_session_cannot_be_reused_before_restoration(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);
        $sections = collect(['A', 'B'])->map(fn ($name) => MonitoringSection::query()->create([
            'code' => 'deleted-operator-'.$name,
            'name' => 'Operatori - '.$name,
            'environment' => 'operatori',
            'is_active' => true,
        ]));
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'operatori',
            'header' => ['sampled_on' => '2026-11-24', 'operator_section' => $sections[0]->id],
            'created_by_user_id' => $operator->id,
        ]);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $sections[0]->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
            'created_by_user_id' => $operator->id,
        ]);

        $this->actingAs($admin)->delete(route('monitoraggi.checks.delete', $check))->assertSessionHasNoErrors();
        $this->actingAs($operator)->get(route('monitoraggi.index', ['view' => 'nuovo', 'env' => 'operatori', 'session' => $session->id]))
            ->assertOk()
            ->assertSee('Le sezioni eliminate possono essere ripristinate da un admin')
            ->assertDontSee('<div class="operator-section-panel"', false);
        $this->put(route('monitoraggi.sessions.update', $session), [
            'sampling_session_id' => $session->id,
            'environment' => 'operatori',
            'sampled_on' => '2026-11-24',
            'operator_section' => $sections[1]->id,
        ])->assertSessionHasErrors('sampling_session_id');
        $this->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'sampling',
            'operator_section' => $sections[0]->id,
            'checks' => [$sections[0]->id => []],
        ])->assertSessionHasErrors('sampling_session_id');
        $this->post(route('monitoraggi.checks.store', $sections[1]), [
            'sampling_session_id' => $session->id,
        ])->assertSessionHasErrors('sampling_session_id');
    }

    public function test_restore_rejects_an_existing_active_check_for_the_same_session_section(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $section = MonitoringSection::query()->create([
            'code' => 'restore-conflict',
            'name' => 'Reparto',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $sessionId = (string) Str::uuid();
        $attributes = [
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $sessionId,
            'sampled_on' => '2026-11-24',
        ];
        $deleted = MicrobiologicalCheck::query()->create($attributes);
        $deleted->delete();
        MicrobiologicalCheck::query()->create($attributes);

        $this->actingAs($admin)->patch(route('monitoraggi.checks.restore', $deleted))
            ->assertSessionHasErrors('check');
        $this->assertSoftDeleted($deleted);
    }

    public function test_admin_can_delete_an_unsigned_legacy_check_without_a_session(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $section = MonitoringSection::query()->create([
            'code' => 'legacy-delete',
            'name' => 'Reparto storico',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampled_on' => '2026-11-24',
        ]);

        $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'produzione']))
            ->assertSee('Elimina campionamento');
        $this->delete(route('monitoraggi.checks.delete', $check))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($check);
    }

    public function test_admin_can_permanently_delete_a_whole_trashed_session(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'permanent-operator',
            'name' => 'Operatori - Reparto',
            'environment' => 'operatori',
            'is_active' => true,
        ]);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'operatori',
            'header' => ['sampled_on' => '2026-11-24'],
            'created_by_user_id' => $operator->id,
        ]);
        $checks = collect([1, 2])->map(fn () => MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
        ]));
        $point = $section->samplingPoints()->create(['title' => 'Mano', 'sample_kind' => 'surface_contact']);
        $result = $checks[0]->pointResults()->create(['sampling_point_id' => $point->id]);
        $reading = $result->readings()->create(['reading_number' => 1, 'cfu_count' => 2]);
        $state = $checks[0]->phaseStates()->create(['phase' => 'sampling', 'signed_by_user_id' => $operator->id, 'signed_at' => now()]);

        $this->actingAs($admin)->delete(route('monitoraggi.checks.delete', $checks[0]), ['deletion_reason' => 'Dati di prova'])
            ->assertSessionHasNoErrors();
        $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'operatori', 'archive_status' => 'deleted']))
            ->assertSee('Eliminazione definitiva');
        $this->actingAs($operator)->delete(route('monitoraggi.checks.permanent-delete', $checks[0]))->assertForbidden();

        $this->actingAs($admin)->patch(route('monitoraggi.checks.restore', $checks[1]))->assertSessionHasNoErrors();
        $this->delete(route('monitoraggi.checks.permanent-delete', $checks[0]))->assertSessionHasErrors('check');
        $this->assertSoftDeleted($checks[0]);
        $this->delete(route('monitoraggi.checks.delete', $checks[1]))->assertSessionHasNoErrors();
        $this->delete(route('monitoraggi.checks.permanent-delete', $checks[0]))->assertSessionHasNoErrors();

        foreach ($checks as $check) {
            $this->assertDatabaseMissing('microbiological_checks', ['id' => $check->id]);
            $this->assertDatabaseMissing('microbiological_check_phase_logs', ['microbiological_check_id' => $check->id]);
        }
        $this->assertDatabaseMissing('sampling_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('microbiological_check_points', ['id' => $result->id]);
        $this->assertDatabaseMissing('microbiological_check_readings', ['id' => $reading->id]);
        $this->assertDatabaseMissing('microbiological_check_phase_states', ['id' => $state->id]);
        $this->assertDatabaseHas('sampling_points', ['id' => $point->id]);
    }

    public function test_operator_catalog_allows_admin_to_manage_unused_entries_and_copy_a_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operatore']);
        $source = MonitoringSection::query()->create([
            'code' => 'operator-source',
            'name' => 'Operatori - Fonte',
            'environment' => 'operatori',
            'is_active' => true,
        ]);
        $department = $source->departments()->create(['name' => 'Operatori', 'readings_count' => 3, 'is_active' => true]);
        $source->samplingPoints()->create([
            'monitoring_department_id' => $department->id,
            'title' => 'Mano',
            'sample_kind' => 'surface_contact',
            'is_active' => true,
        ]);

        $this->actingAs($operator)->post(route('monitoraggi.operator-catalog.uniforms.store'), ['name' => 'Test'])->assertForbidden();
        $this->delete(route('monitoraggi.operator-catalog.sections.delete'), ['section_id' => $source->id])->assertForbidden();
        $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'gestione-operatori', 'env' => 'operatori']))
            ->assertOk()->assertSee('Anagrafiche operatori')->assertSee('Copia punti e configurazione da');
        $this->get(route('monitoraggi.index', ['view' => 'nuovo', 'env' => 'produzione']))
            ->assertSee(route('monitoraggi.index', ['view' => 'gestione-operatori', 'env' => 'operatori']));
        $this->post(route('monitoraggi.operator-catalog.uniforms.store'), ['name' => 'Divisa nuova'])->assertSessionHasNoErrors();
        $this->post(route('monitoraggi.operator-catalog.uniforms.store'), ['name' => 'DIVISA NUOVA'])->assertSessionHasErrors('name');
        $this->post(route('monitoraggi.operator-catalog.operators.store'), ['name' => 'Operatore nuovo'])->assertSessionHasNoErrors();
        $this->post(route('monitoraggi.operator-catalog.operators.store'), ['name' => 'OPERATORE NUOVO'])->assertSessionHasErrors('name');
        $this->post(route('monitoraggi.operator-catalog.sections.store'), [
            'name' => 'Nuovo',
            'source_section_id' => $source->id,
        ])->assertSessionHasNoErrors();
        $copy = MonitoringSection::query()->where('name', 'Operatori - Nuovo')->firstOrFail();
        $copiedDepartment = $copy->departments()->firstOrFail();
        $this->assertSame(3, $copiedDepartment->readings_count);
        $this->assertDatabaseHas('sampling_points', [
            'monitoring_section_id' => $copy->id,
            'monitoring_department_id' => $copiedDepartment->id,
            'title' => 'Mano',
        ]);
        $this->post(route('monitoraggi.operator-catalog.sections.store'), [
            'name' => 'NUOVO',
            'source_section_id' => $source->id,
        ])->assertSessionHasErrors('name');
        $this->actingAs($operator)->get(route('monitoraggi.index', ['env' => 'operatori']))
            ->assertSee('Divisa nuova')->assertSee('Operatore nuovo')->assertSee('Nuovo');
        $sessionId = (string) Str::uuid();
        $newOperator = SamplingOperator::query()->where('name', 'Operatore nuovo')->firstOrFail();
        $this->put(route('monitoraggi.sessions.update', $sessionId), [
            'sampling_session_id' => $sessionId,
            'environment' => 'operatori',
            'sampled_on' => '2026-11-24',
            'operator_section' => $copy->id,
            'sampled_operator_id' => $newOperator->id,
            'operator_uniform' => 'Divisa nuova',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Divisa nuova', SamplingSession::query()->findOrFail($sessionId)->header['operator_uniform']);
        SamplingSession::query()->whereKey($sessionId)->delete();

        $this->actingAs($admin)->delete(route('monitoraggi.operator-catalog.uniforms.delete'), [
            'uniform_id' => SamplingUniform::query()->where('name', 'Divisa nuova')->firstOrFail()->id,
        ])->assertSessionHasNoErrors();
        $this->delete(route('monitoraggi.operator-catalog.operators.delete'), [
            'operator_id' => SamplingOperator::query()->where('name', 'Operatore nuovo')->firstOrFail()->id,
        ])->assertSessionHasNoErrors();
        $this->delete(route('monitoraggi.operator-catalog.sections.delete'), ['section_id' => $copy->id])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sampling_uniforms', ['name' => 'Divisa nuova']);
        $this->assertDatabaseMissing('sampling_operators', ['name' => 'Operatore nuovo']);
        $this->assertDatabaseMissing('monitoring_sections', ['id' => $copy->id]);
        $this->assertDatabaseMissing('sampling_points', ['monitoring_section_id' => $copy->id]);
    }

    public function test_operator_catalog_refuses_to_delete_used_entries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = SamplingOperator::query()->firstOrFail();
        $uniform = SamplingUniform::query()->firstOrFail();
        $section = MonitoringSection::query()->create([
            'code' => 'operator-in-use',
            'name' => 'Operatori - Usato',
            'environment' => 'operatori',
            'is_active' => true,
        ]);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'operatori',
            'header' => ['sampled_operator_id' => (string) $operator->id, 'operator_uniform' => $uniform->name, 'operator_section' => $section->id],
        ]);
        $this->actingAs($admin)->delete(route('monitoraggi.operator-catalog.operators.delete'), ['operator_id' => $operator->id])->assertSessionHasErrors('operator_id');
        $this->delete(route('monitoraggi.operator-catalog.uniforms.delete'), ['uniform_id' => $uniform->id])->assertSessionHasErrors('uniform_id');
        $this->delete(route('monitoraggi.operator-catalog.sections.delete'), ['section_id' => $section->id])->assertSessionHasErrors('section_id');

        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
            'sampled_operator_id' => $operator->id,
            'operator_uniform' => $uniform->name,
        ]);
        $check->delete();
        $session->delete();
        $this->delete(route('monitoraggi.operator-catalog.operators.delete'), ['operator_id' => $operator->id])->assertSessionHasErrors('operator_id');
        $this->delete(route('monitoraggi.operator-catalog.uniforms.delete'), ['uniform_id' => $uniform->id])->assertSessionHasErrors('uniform_id');
        $this->delete(route('monitoraggi.operator-catalog.sections.delete'), ['section_id' => $section->id])->assertSessionHasErrors('section_id');
        $this->assertDatabaseHas('sampling_operators', ['id' => $operator->id]);
        $this->assertDatabaseHas('sampling_uniforms', ['id' => $uniform->id]);
        $this->assertDatabaseHas('monitoring_sections', ['id' => $section->id]);
    }

    public function test_clean_room_product_batch_is_shared_with_existing_and_new_checks(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'clean_room', 'sub_environment' => 's1',
            'header' => ['sampled_on' => '2026-11-19'], 'created_by_user_id' => $operator->id,
        ]);
        $sections = [];
        foreach (['existing', 'phase', 'single'] as $code) {
            $sections[$code] = MonitoringSection::query()->create([
                'code' => $code, 'name' => $code, 'environment' => 'clean_room',
                'sub_environment' => 's1', 'is_active' => true,
            ]);
        }
        $existing = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $sections['existing']->id, 'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-19', 'created_by_user_id' => $operator->id,
        ]);
        $header = [
            'sampling_session_id' => $session->id, 'environment' => 'clean_room', 'sub_environment' => 's1',
            'sampled_on' => '2026-11-19', 'product_batch' => 'LOT-123',
        ];

        $this->actingAs($operator)->put(route('monitoraggi.sessions.update', $session), $header)
            ->assertSessionHasNoErrors();
        $this->assertSame('LOT-123', $session->fresh()->header['product_batch']);
        $this->assertSame('LOT-123', $existing->fresh()->product_batch);
        $this->get(route('monitoraggi.index', [
            'view' => 'nuovo', 'env' => 'clean_room', 'sub' => 's1', 'session' => $session->id,
        ]))->assertOk()->assertSee('id="session_product_batch" type="text" name="product_batch" value="LOT-123"', false);

        $this->put(route('monitoraggi.sessions.update', $session), array_merge($header, [
            'product_batch' => str_repeat('x', 121),
        ]))->assertSessionHasErrors('product_batch');
        $this->assertSame('LOT-123', $session->fresh()->header['product_batch']);

        $this->post(route('monitoraggi.checks.store', $sections['single']), [
            'sampling_session_id' => $session->id, 'entry_phase' => 'sampling',
        ])->assertSessionHasNoErrors();
        $this->assertSame('LOT-123', $sections['single']->checks()->firstOrFail()->product_batch);

        $this->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'sampling',
            'checks' => [
                $sections['existing']->id => [],
                $sections['phase']->id => [],
                $sections['single']->id => [],
            ],
        ])->assertSessionHasNoErrors();
        $this->assertSame('LOT-123', $sections['phase']->checks()->firstOrFail()->product_batch);
    }

    public function test_water_operator_sees_only_analyses_enabled_for_each_point(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'water', 'name' => 'Acque', 'environment' => 'acque', 'is_active' => true,
        ]);
        $point = $section->samplingPoints()->create([
            'title' => 'Punto acqua', 'sample_kind' => 'water',
            'water_analyses' => ['appearance', 'ph', 'r2a'], 'is_active' => true,
        ]);

        $response = $this->actingAs($operator)
            ->get(route('monitoraggi.index', ['view' => 'nuovo', 'env' => 'acque']))
            ->assertOk();
        $dialog = explode('</dialog>', explode('id="water_point_'.$section->id.'_'.$point->id.'"', $response->getContent())[1])[0];
        $this->assertStringContainsString('<option value="appearance">Aspetto</option>', $dialog);
        $this->assertStringContainsString('<option value="ph">pH</option>', $dialog);
        $this->assertStringContainsString('<option value="r2a">R2A</option>', $dialog);
        $this->assertStringNotContainsString('<option value="coliforms">', $dialog);
        $this->assertStringNotContainsString('coliform_plate_cfu', $dialog);
        $this->assertStringContainsString('type="checkbox" data-water-appearance', $dialog);
        $this->assertStringContainsString('step="0.1"', $dialog);
        $this->assertStringContainsString('data-water-calculation-result', $dialog);
    }

    public function test_water_results_are_calculated_saved_and_preserved_when_analyses_are_disabled(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'water', 'name' => 'Acque', 'environment' => 'acque', 'is_active' => true,
        ]);
        $point = $section->samplingPoints()->create([
            'title' => 'Punto acqua', 'sample_kind' => 'water', 'is_active' => true,
        ]);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'acque',
            'header' => ['sampled_on' => '2026-11-19'], 'created_by_user_id' => $operator->id,
        ]);
        $values = [
            'appearance_present' => '1', 'appearance_result' => ['conforme'], 'ph_value' => '6.4',
            'aerobic_plate_cfu' => '123', 'r2a_cfu_per_ml' => '999',
            'r2a_incubation_finished_on' => '2026-11-25',
            'coliform_plate_cfu' => '24', 'coliform_confirmed_cfu' => '11',
            'coliform_incubation_finished_on' => '2026-11-26',
            'pseudomonas_plate_cfu' => '12', 'pseudomonas_confirmed_cfu' => '0',
            'pseudomonas_incubation_finished_on' => '2026-11-27',
            'enterococci_plate_cfu' => '99', 'enterococci_confirmed_cfu' => '105',
            'enterococci_incubation_finished_on' => '2026-11-28',
        ];
        $this->actingAs($operator)->post(route('monitoraggi.checks.store', $section), [
            'sampling_session_id' => $session->id, 'points' => [$point->id => $values],
        ])->assertSessionHasNoErrors();

        $check = MicrobiologicalCheck::query()->firstOrFail();
        $result = $check->pointResults()->firstOrFail();
        $this->assertEquals(1.23, $result->r2a_cfu_per_ml);
        $this->assertEquals(0.11, $result->coliform_cfu_per_ml);
        $this->assertEquals(0, $result->pseudomonas_cfu_per_ml);
        $this->assertEquals(1.05, $result->enterococci_cfu_per_ml);
        $this->assertSame('2026-11-25', $result->r2a_incubation_finished_on);
        $this->assertSame('2026-11-28', $result->enterococci_incubation_finished_on);
        $this->assertSame('conforme', $result->appearance_result);
        $this->assertSame('6.4', $result->ph_value);

        $result->update(['coliform_cfu_per_100ml' => 77]);
        $point->update(['water_analyses' => ['ph']]);
        $this->patch(route('monitoraggi.checks.update', [$section, $check]), [
            'sampled_on' => '2026-11-19',
            'points' => [$point->id => ['ph_value' => '7.1', 'coliform_confirmed_cfu' => '200']],
        ])->assertSessionHasNoErrors();
        $result->refresh();
        $this->assertSame('7.1', $result->ph_value);
        $this->assertEquals(11, $result->coliform_confirmed_cfu);
        $this->assertEquals(0.11, $result->coliform_cfu_per_ml);
        $this->assertEquals(77, $result->coliform_cfu_per_100ml);
        $this->assertSame('conforme', $result->appearance_result);

        $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'acque']))
            ->assertOk()->assertSee('25/11/2026')->assertSee('UFC/100 ml');

        $point->update(['water_analyses' => ['appearance', 'coliforms']]);
        $this->patch(route('monitoraggi.checks.update', [$section, $check]), [
            'sampled_on' => '2026-11-19',
            'points' => [$point->id => [
                'appearance_present' => '1', 'coliform_confirmed_cfu' => '',
            ]],
        ])->assertSessionHasNoErrors();
        $result->refresh();
        $this->assertNull($result->appearance_result);
        $this->assertNull($result->coliform_confirmed_cfu);
        $this->assertNull($result->coliform_cfu_per_ml);
        $this->assertEquals(77, $result->coliform_cfu_per_100ml);
    }

    public function test_water_results_reject_invalid_values_and_multiple_appearance_choices(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'water', 'name' => 'Acque', 'environment' => 'acque', 'is_active' => true,
        ]);
        $point = $section->samplingPoints()->create([
            'title' => 'Punto acqua', 'sample_kind' => 'water', 'is_active' => true,
        ]);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'acque',
            'header' => ['sampled_on' => '2026-11-19'], 'created_by_user_id' => $operator->id,
        ]);

        $this->actingAs($operator)->post(route('monitoraggi.checks.store', $section), [
            'sampling_session_id' => $session->id,
            'points' => [$point->id => [
                'appearance_present' => '1', 'appearance_result' => ['conforme', 'non_conforme'],
                'ph_value' => '6.44', 'aerobic_plate_cfu' => '1.5',
                'coliform_confirmed_cfu' => '-1', 'r2a_incubation_finished_on' => '25/11/2026',
            ]],
        ])->assertSessionHasErrors([
            "points.{$point->id}.appearance_result", "points.{$point->id}.ph_value",
            "points.{$point->id}.aerobic_plate_cfu", "points.{$point->id}.coliform_confirmed_cfu",
            "points.{$point->id}.r2a_incubation_finished_on",
        ]);
        $this->assertDatabaseCount('microbiological_checks', 0);
    }

    public function test_saved_sampling_fields_require_their_author_and_a_reason_to_change(): void
    {
        $author = User::factory()->create(['role' => 'operatore']);
        $other = User::factory()->create(['role' => 'operatore']);

        foreach (['produzione', 'clean_room'] as $environment) {
            $section = MonitoringSection::query()->create([
                'code' => 'locked-'.$environment,
                'name' => 'Reparto '.$environment,
                'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'is_active' => true,
            ]);
            $point = $section->samplingPoints()->create([
                'title' => 'Nuovo punto', 'sample_kind' => 'air_passive', 'is_active' => true,
            ]);
            $legacyPoint = $section->samplingPoints()->create([
                'title' => 'Punto precedente', 'sample_kind' => 'air_passive', 'is_active' => true,
            ]);
            $session = SamplingSession::query()->create([
                'id' => (string) Str::uuid(), 'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'header' => ['sampled_on' => '2026-09-14'], 'created_by_user_id' => $author->id,
            ]);
            $check = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id, 'sampling_session_id' => $session->id,
                'sampled_on' => '2026-09-14', 'created_by_user_id' => $author->id,
            ]);
            $check->pointResults()->create(['sampling_point_id' => $legacyPoint->id, 'sampled_at' => '08:00:15']);
            $url = route('monitoraggi.sessions.phase.update', $session);
            $payload = [
                'entry_phase' => 'sampling',
                'checks' => [$section->id => ['points' => [
                    $point->id => ['sampled_at' => '09:00'],
                    $legacyPoint->id => ['sampled_at' => '08:00'],
                ]]],
            ];
            $this->actingAs($author)->post($url, $payload)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('sampling_field_locks', [
                'microbiological_check_id' => $check->id, 'sampling_point_id' => $point->id,
                'field' => 'sampled_at', 'saved_by_user_id' => $author->id,
            ]);
            $this->assertDatabaseMissing('sampling_field_locks', [
                'microbiological_check_id' => $check->id, 'sampling_point_id' => $legacyPoint->id,
            ]);
            $response = $this->get(route('monitoraggi.index', [
                'view' => 'nuovo', 'env' => $environment, 'sub' => $session->sub_environment,
                'phase' => 'sampling', 'session' => $session->id,
            ]))->assertOk()->assertSee('Motivazione correzione dati salvati');
            $document = new \DOMDocument;
            @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
            $xpath = new \DOMXPath($document);
            $form = $xpath->query('//form[@data-batch-section-id="'.$section->id.'"]')->item(0);
            $this->assertNotNull($form);
            $locks = json_decode($form->getAttribute('data-sampling-locks'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame([['point' => $point->id, 'field' => 'sampled_at', 'owner' => $author->id, 'value' => '09:00']], $locks);
            $this->post($url, $payload)->assertSessionHasNoErrors();

            $changed = $payload;
            $changed['checks'][$section->id]['points'][$point->id]['sampled_at'] = '09:30';
            $this->post($url, $changed)->assertSessionHasErrors('correction_reason');
            $this->assertSame('09:00', substr($check->pointResults()->where('sampling_point_id', $point->id)->firstOrFail()->sampled_at, 0, 5));
            $this->patch(route('monitoraggi.checks.update', [$section, $check]), [
                'points' => [$point->id => ['sampled_at' => '09:30']],
            ])->assertSessionHasErrors('entry_phase');
            $this->post(route('monitoraggi.checks.store', $section), [
                'sampling_session_id' => $session->id, 'entry_phase' => 'sampling',
                'points' => [$point->id => ['sampled_at' => '09:30']],
            ])->assertSessionHasErrors('sampling_session_id');

            $changed['correction_reason'] = 'Correzione orario';
            $this->actingAs($other)->post($url, $changed)->assertSessionHasErrors('correction_reason');
            $lock = DB::table('sampling_field_locks')->where('microbiological_check_id', $check->id)->where('sampling_point_id', $point->id)->first();
            $this->assertDatabaseMissing('sampling_field_corrections', ['sampling_field_lock_id' => $lock->id]);

            $this->actingAs($author)->post($url, $changed)->assertSessionHasNoErrors();
            $correction = DB::table('sampling_field_corrections')->where('sampling_field_lock_id', $lock->id)->first();
            $this->assertSame('09:00', substr($correction->old_value, 0, 5));
            $this->assertSame('09:30', substr($correction->new_value, 0, 5));
            $this->assertSame('Correzione orario', $correction->reason);
            $this->assertSame($author->id, $correction->corrected_by_user_id);
            $admin = User::factory()->create(['role' => 'admin']);
            $this->actingAs($admin)->get(route('monitoraggi.index', [
                'view' => 'archivio', 'env' => $environment, 'sub' => $session->sub_environment,
            ]))->assertOk()->assertSee('Correzioni campionamento')->assertSee('Correzione orario')
                ->assertSee($author->name)->assertSee('Nuovo punto');

            $changed['checks'][$section->id]['points'][$point->id]['sampled_at'] = null;
            $this->actingAs($author)->post($url, $changed)->assertSessionHasNoErrors();
            $this->assertNull($check->pointResults()->where('sampling_point_id', $point->id)->firstOrFail()->sampled_at);
            $this->actingAs($other)->post($url, $payload + ['correction_reason' => 'Inserimento'])->assertSessionHasErrors('correction_reason');
            $section->update(['is_active' => false]);
        }
    }

    public function test_operational_status_and_product_lot_are_protected_together(): void
    {
        $author = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-09-14'], 'created_by_user_id' => $author->id,
        ]);
        $section = MonitoringSection::query()->create([
            'code' => 'operational-lock', 'name' => 'Operativo', 'environment' => 'produzione', 'is_active' => true,
        ]);
        $point = $section->samplingPoints()->create([
            'title' => 'Punto operativo', 'sample_kind' => 'air_active', 'is_active' => true,
            'requires_operational_status' => true, 'requires_product_lot' => true,
        ]);
        $url = route('monitoraggi.sessions.phase.update', $session);
        $payload = ['entry_phase' => 'sampling', 'checks' => [
            $section->id => ['points' => [$point->id => [
                'sampled_at' => '09:00', 'is_operational' => '1', 'product_lot' => 'LOT-1',
            ]]],
        ]];
        $this->actingAs($author)->post($url, $payload)->assertSessionHasNoErrors();
        $check = $section->checks()->firstOrFail();
        $this->assertSame(3, DB::table('sampling_field_locks')->where('microbiological_check_id', $check->id)->count());

        $payload['checks'][$section->id]['points'][$point->id]['is_operational'] = '0';
        unset($payload['checks'][$section->id]['points'][$point->id]['product_lot']);
        $this->post($url, $payload)->assertSessionHasErrors('correction_reason');
        $result = $check->pointResults()->firstOrFail();
        $this->assertSame('LOT-1', $result->product_lot);
        $this->post($url, $payload + ['correction_reason' => 'Cambio stato'])->assertSessionHasNoErrors();
        $result->refresh();
        $this->assertSame(0, (int) $result->is_operational);
        $this->assertNull($result->product_lot);
        $this->assertDatabaseCount('sampling_field_corrections', 2);
    }

    public function test_operator_sampling_does_not_clear_a_protected_point_when_no_point_fields_are_submitted(): void
    {
        $author = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'operator-sampling-lock', 'name' => 'Operatori', 'environment' => 'operatori', 'is_active' => true,
        ]);
        $point = $section->samplingPoints()->create([
            'title' => 'Mano', 'sample_kind' => 'surface_contact', 'is_active' => true,
        ]);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'operatori',
            'header' => ['sampled_on' => '2026-09-14', 'operator_section' => $section->id],
            'created_by_user_id' => $author->id,
        ]);
        $url = route('monitoraggi.sessions.phase.update', $session);
        $payload = ['entry_phase' => 'sampling', 'operator_section' => $section->id, 'checks' => [
            $section->id => ['points' => [$point->id => ['sampled_at' => '09:00']]],
        ]];
        $this->actingAs($author)->post($url, $payload)->assertSessionHasNoErrors();
        $check = $section->checks()->firstOrFail();
        $this->assertDatabaseHas('sampling_field_locks', [
            'microbiological_check_id' => $check->id, 'sampling_point_id' => $point->id, 'field' => 'sampled_at',
        ]);
        $payload['checks'][$section->id] = [];
        $this->post($url, $payload)->assertSessionHasNoErrors();
        $this->assertSame('09:00', substr($check->pointResults()->firstOrFail()->sampled_at, 0, 5));
    }

    public function test_sampling_field_protection_is_atomic_across_sections_and_does_not_lock_readings(): void
    {
        $author = User::factory()->create(['role' => 'operatore']);
        $other = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'clean_room', 'sub_environment' => 's1',
            'header' => ['sampled_on' => '2026-09-14'], 'created_by_user_id' => $author->id,
        ]);
        $sections = [];
        $points = [];
        foreach (['a', 'b'] as $name) {
            $section = MonitoringSection::query()->create([
                'code' => 'atomic-'.$name, 'name' => $name, 'environment' => 'clean_room',
                'sub_environment' => 's1', 'is_active' => true,
            ]);
            $section->departments()->create(['code' => 'passive', 'name' => 'Aria', 'readings_count' => 2]);
            $sections[] = $section;
            $points[] = $section->samplingPoints()->create([
                'title' => 'Punto '.$name, 'sample_kind' => 'air_passive', 'is_active' => true,
            ]);
        }
        $url = route('monitoraggi.sessions.phase.update', $session);
        $payload = ['entry_phase' => 'sampling', 'checks' => [
            $sections[0]->id => ['points' => [$points[0]->id => ['sampled_at' => '09:00', 'exposure_ended_at' => '12:00']]],
            $sections[1]->id => [],
        ]];
        $this->actingAs($author)->post($url, $payload)->assertSessionHasNoErrors();
        $payload['checks'][$sections[1]->id] = ['points' => [$points[1]->id => ['sampled_at' => '10:00']]];
        $this->actingAs($other)->post($url, $payload)->assertSessionHasNoErrors();

        $changed = $payload;
        $changed['correction_reason'] = 'Correzione';
        $changed['checks'][$sections[0]->id]['points'][$points[0]->id]['sampled_at'] = '09:30';
        $changed['checks'][$sections[0]->id]['points'][$points[0]->id]['exposure_ended_at'] = '12:30';
        $changed['checks'][$sections[1]->id]['points'][$points[1]->id]['sampled_at'] = '10:30';
        $this->actingAs($author)->post($url, $changed)->assertSessionHasErrors('correction_reason');
        $firstCheck = $sections[0]->checks()->firstOrFail();
        $firstResult = $firstCheck->pointResults()->where('sampling_point_id', $points[0]->id)->firstOrFail();
        $this->assertSame('09:00', substr($firstResult->sampled_at, 0, 5));
        $this->assertSame('12:00', substr($firstResult->exposure_ended_at, 0, 5));
        $this->assertDatabaseCount('sampling_field_corrections', 0);

        $direct = [
            'entry_phase' => 'sampling', 'correction_reason' => 'Correzione',
            'points' => [$points[0]->id => ['sampled_at' => '09:30', 'exposure_ended_at' => '12:30']],
        ];
        $this->patch(route('monitoraggi.checks.update', [$sections[0], $firstCheck]), $direct)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sampling_field_corrections', 2);

        $firstCheck->phaseStates()->create(['phase' => 'sampling', 'signed_by_user_id' => $author->id, 'signed_at' => now()]);
        $this->patch(route('monitoraggi.checks.update', [$sections[0], $firstCheck]), [
            'entry_phase' => 'reading_1', 'points' => [$points[0]->id => ['reading_cfu_count' => 2]],
        ])->assertSessionHasNoErrors();
        $this->patch(route('monitoraggi.checks.update', [$sections[0], $firstCheck]), [
            'entry_phase' => 'reading_1', 'points' => [$points[0]->id => ['reading_cfu_count' => 3]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(3, (int) $firstResult->readings()->where('reading_number', 1)->firstOrFail()->cfu_count);
    }

    public function test_sampling_can_be_saved_signed_and_reopened_for_every_section(): void
    {
        $user = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-09-14'],
            'created_by_user_id' => $user->id,
        ]);
        $checks = [];

        foreach (['first', 'second'] as $code) {
            $section = MonitoringSection::query()->create([
                'code' => $code,
                'name' => $code,
                'environment' => 'produzione',
                'is_active' => true,
                'sort_order' => count($checks) + 1,
            ]);
            $point = SamplingPoint::query()->create([
                'monitoring_section_id' => $section->id,
                'title' => $code,
                'sample_kind' => 'air_active',
                'is_active' => true,
            ]);
            $checks[$section->id] = [
                'notes' => '',
                'points' => [$point->id => ['sampled_at' => null]],
            ];
        }

        $url = route('monitoraggi.sessions.phase.update', $session);
        $payload = ['entry_phase' => 'sampling', 'checks' => $checks];

        $this->actingAs($user)->post($url, $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseCount('microbiological_checks', 2);
        $this->assertDatabaseCount('microbiological_check_phase_states', 0);
        $this->assertDatabaseCount('microbiological_check_phase_logs', 2);

        $this->post($url, array_merge($payload, ['sign_phase' => '1']))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        foreach (MicrobiologicalCheck::query()->get() as $check) {
            $this->assertDatabaseHas('microbiological_check_phase_states', [
                'microbiological_check_id' => $check->id,
                'phase' => 'sampling',
                'signed_by_user_id' => $user->id,
                'reopened_at' => null,
            ]);
        }

        $this->put(route('monitoraggi.sessions.update', $session), [
            'sampling_session_id' => $session->id,
            'environment' => 'produzione',
            'sampled_on' => '2026-09-14',
            'operator_name' => 'Nome non salvato',
        ])->assertSessionHasErrors('sampling_session_id');
        $this->assertNull(SamplingSession::query()->findOrFail($session->id)->header['operator_name'] ?? null);

        $this->get(route('monitoraggi.index', [
            'view' => 'nuovo',
            'env' => 'produzione',
            'phase' => 'sampling',
            'session' => $session->id,
        ]))
            ->assertOk()
            ->assertSee('Intestazione bloccata dopo la firma del campionamento.')
            ->assertDontSee('>Salva intestazione<', false);

        $this->post($url, array_merge($payload, [
            'reopen_phase' => '1',
            'reopening_reason' => 'Correzione orari',
        ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        foreach (MicrobiologicalCheck::query()->with('phaseStates')->get() as $check) {
            $state = $check->phaseStates->firstWhere('phase', 'sampling');
            $this->assertNotNull($state->reopened_at);
            $this->assertSame($user->id, $state->reopened_by_user_id);
            $this->assertSame('Correzione orari', $state->reopening_reason);
        }

        $this->get(route('monitoraggi.index', [
            'view' => 'nuovo',
            'env' => 'produzione',
            'phase' => 'sampling',
            'session' => $session->id,
        ]))
            ->assertOk()
            ->assertSee('data-session-save', false)
            ->assertSee('data-session-has-editable-sections="true"', false)
            ->assertSee('data-batch-section-id', false);

        $this->assertDatabaseCount('microbiological_checks', 2);
        $this->assertDatabaseCount('microbiological_check_phase_logs', 6);
    }

    public function test_archive_separates_sessions_on_the_same_date_and_legacy_checks(): void
    {
        $user = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'archive',
            'name' => 'Reparto test',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $otherSection = MonitoringSection::query()->create([
            'code' => 'archive-other',
            'name' => 'Altro reparto',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $checks = [];

        foreach ([true, false, null, null] as $complete) {
            $session = $complete === null ? null : SamplingSession::query()->create([
                'id' => (string) Str::uuid(),
                'environment' => 'produzione',
                'header' => ['sampled_on' => '2026-09-29'],
                'created_by_user_id' => $user->id,
            ]);
            $otherCheck = $session ? MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $otherSection->id,
                'sampling_session_id' => $session->id,
                'sampled_on' => '2026-09-29',
                'created_by_user_id' => $user->id,
            ]) : null;
            $check = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id,
                'sampling_session_id' => $session?->id,
                'sampled_on' => '2026-09-29',
                'created_by_user_id' => $user->id,
            ]);

            if ($complete) {
                foreach ([$check, $otherCheck] as $signedCheck) {
                    foreach (['sampling', 'reading_1', 'reading_2'] as $phase) {
                        $signedCheck->phaseStates()->create([
                            'phase' => $phase,
                            'signed_by_user_id' => $user->id,
                            'signed_at' => now(),
                        ]);
                    }
                }
                $point = SamplingPoint::query()->create([
                    'monitoring_section_id' => $section->id,
                    'title' => 'Punto test',
                ]);
                $check->pointResults()->create([
                    'sampling_point_id' => $point->id,
                    'sampled_at' => '09:00',
                ]);
            }

            $checks[] = $check;
        }

        $response = $this->actingAs($user)->get(route('monitoraggi.index', [
            'view' => 'archivio',
            'env' => 'produzione',
        ]));
        $response->assertOk();
        $this->assertSame(1, $response->viewData('archiveChecks')->total());

        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new \DOMXPath($document);
        $cards = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " archive-item-sampled ")]');
        $this->assertCount(4, $cards);

        foreach ($checks as $index => $check) {
            $editUrl = route('monitoraggi.index', array_filter([
                'view' => 'nuovo',
                'env' => 'produzione',
                'edit_check' => $check->id,
                'session' => $check->sampling_session_id,
            ]));
            $links = $xpath->query('.//a[@class="archive-edit-button"]', $cards->item(3 - $index));
            $this->assertCount(1, $links);
            $this->assertSame($editUrl, $links->item(0)->getAttribute('href'));
            $text = $cards->item(3 - $index)->textContent;
            $this->assertStringContainsString($index === 0 ? 'In attesa di chiusura' : 'In attesa prima lettura', $text);
            $this->assertStringContainsString($index === 0 ? '1 punti compilati' : '0 punti compilati', $text);
            $this->assertStringContainsString(
                $check->sampling_session_id ? 'ID sessione: '.$check->sampling_session_id : 'ID campionamento: '.$check->id,
                $text
            );
            $tags = $xpath->query('.//span[@class="archive-section-tag"]', $cards->item(3 - $index));
            $this->assertCount($check->sampling_session_id ? 2 : 1, $tags);
        }
    }

    public function test_admin_archives_immutable_blank_operator_pdf_revisions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operatore']);
        $reportData = null;
        app('view')->composer('monitoraggi.pdf.operator-check', function ($view) use (&$reportData): void {
            $reportData = $view->getData();
        });
        $url = route('monitoraggi.operator-pdf-revisions.store');
        $this->actingAs($operator)->post($url, ['revision' => 1, 'revision_date' => '2018-03-30'])->assertForbidden();
        $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'template-operatori', 'env' => 'operatori']))
            ->assertOk()->assertSee('Nessuna revisione registrata.');
        $this->post($url, ['revision' => 1, 'revision_date' => '2018-03-30'])
            ->assertRedirect(route('monitoraggi.index', ['view' => 'template-operatori', 'env' => 'operatori']))
            ->assertSessionHasNoErrors();

        $html = view('monitoraggi.pdf.operator-check', $reportData)->render();
        $this->assertStringContainsString('Rev. 1 del 30.03.2018', $html);
        foreach (['Mano destra (1)', 'Mano sinistra (2)', 'Mascherina (3)', 'Petto (4)', 'Avambraccio destro (5)', 'Avambraccio sinistro (6)', 'Ginocchio destro (7)', 'Ginocchio sinistro (8)', 'Controllo negativo'] as $point) {
            $this->assertStringContainsString($point, $html);
        }
        $record = DB::table('operator_pdf_revisions')->where('revision', 1)->first();
        $this->assertNotNull($record);
        $pdf = base64_decode($record->pdf_base64, true);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $download = route('monitoraggi.operator-pdf-revisions.download', $record->id);
        $this->get($download)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame($pdf, $this->get($download)->getContent());
        $this->get(route('monitoraggi.index', ['view' => 'template-operatori']))->assertSee($download, false);
        $this->post($url, ['revision' => 1, 'revision_date' => '2018-03-31'])->assertSessionHasErrors('revision');
        $this->post($url, ['revision' => -1, 'revision_date' => 'invalid'])->assertSessionHasErrors(['revision', 'revision_date']);
        $this->post($url, ['revision' => 2, 'revision_date' => '2018-03-31'])->assertSessionHasNoErrors();
        $this->assertSame($pdf, $this->get($download)->getContent());
        $this->actingAs($operator)->get($download)->assertForbidden();
    }

    public function test_operator_check_pdf_displays_configured_points_and_separate_results(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);
        $sampledOperator = SamplingOperator::query()->create(['name' => 'Operatore campionato prova']);
        $section = MonitoringSection::query()->create([
            'code' => 'operatori-pdf',
            'name' => 'Operatori - Slide',
            'environment' => 'operatori',
            'is_active' => true,
        ]);
        $point = $section->samplingPoints()->create(['legacy_code' => '1', 'title' => 'Mano destra', 'sample_kind' => 'surface_contact', 'alert_limit' => '< 3', 'action_limit' => '0']);
        $emptyPoint = $section->samplingPoints()->create(['legacy_code' => '2', 'title' => 'Mano sinistra', 'sample_kind' => 'surface_contact']);
        $inactivePoint = $section->samplingPoints()->create(['legacy_code' => '3', 'title' => 'Mascherina', 'sample_kind' => 'surface_contact', 'is_active' => false]);
        $section->samplingPoints()->create(['title' => 'Punto inattivo', 'sample_kind' => 'surface_contact', 'is_active' => false]);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'operatori',
            'header' => ['sampled_on' => '2026-11-24'],
            'created_by_user_id' => $operator->id,
            'closed_at' => '2026-11-30 10:00:00',
            'closed_by_user_id' => $admin->id,
        ]);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_operator_id' => $sampledOperator->id,
            'operator_uniform' => 'Tuta blu',
            'product_batch' => 'LOT-PRODOTTO',
            'media_lot' => 'LOT-PIASTRE',
            'cq_operator_name' => 'CQ prova',
            'sampled_on' => '2026-11-24',
            'incubation_started_on' => '2026-11-25',
            'first_reading_on' => '2026-11-27',
            'second_reading_on' => '2026-11-29',
            'notes' => 'Nota generale',
            'created_by_user_id' => $operator->id,
        ]);
        $result = $check->pointResults()->create(['sampling_point_id' => $point->id, 'notes' => 'Nota punto']);
        $result->readings()->createMany([
            ['reading_number' => 1, 'cfu_count' => 0],
            ['reading_number' => 2, 'cfu_count' => 3],
            ['reading_number' => 3, 'cfu_count' => 4],
        ]);
        $check->pointResults()->create(['sampling_point_id' => $inactivePoint->id, 'first_cfu_count' => 5]);
        $check->phaseStates()->create(['phase' => 'reading_1', 'signed_by_user_id' => $operator->id, 'signed_at' => '2026-11-27 10:00:00']);
        $check->phaseStates()->create(['phase' => 'reading_2', 'signed_by_user_id' => $admin->id, 'signed_at' => '2026-11-29 10:00:00', 'reopened_at' => '2026-11-30 09:00:00']);

        $reportData = null;
        app('view')->composer('monitoraggi.pdf.operator-check', function ($view) use (&$reportData): void {
            $reportData = $view->getData();
        });
        $this->actingAs($operator)->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'operatori']))
            ->assertOk()->assertSee(route('monitoraggi.checks.operator-pdf', $check), false);
        $this->get(route('monitoraggi.checks.operator-pdf', $check))
            ->assertOk()->assertHeader('content-type', 'application/pdf')->assertSee('%PDF-', false);
        $html = view('monitoraggi.pdf.operator-check', $reportData)->render();
        foreach (['Operatore campionato prova', 'Tuta blu', 'Slide', 'LOT-PRODOTTO', 'LOT-PIASTRE', 'CQ prova', '24.11.2026', '25.11.2026', '27.11.2026', '29.11.2026', '30.11.2026', 'Nota generale', 'Nota punto', $operator->name, $admin->name, 'Lettura 3: 4'] as $value) {
            $this->assertStringContainsString($value, $html);
        }
        $this->assertStringNotContainsString('Punto inattivo', $html);
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);
        $row = $xpath->query('//tr[td[contains(text(),"Mano destra")]]')->item(0);
        $this->assertSame('0', trim($xpath->query('./td[2]', $row)->item(0)->textContent));
        $this->assertStringContainsString('3', $xpath->query('./td[3]', $row)->item(0)->textContent);
        $this->assertSame('< 3', trim($xpath->query('./td[4]', $row)->item(0)->textContent));
        $this->assertSame('0', trim($xpath->query('./td[5]', $row)->item(0)->textContent));
        $this->assertCount(1, $xpath->query('//tr[td[normalize-space()="Mano sinistra (2)"]]'));
        $this->assertSame('5', trim($xpath->query('//tr[td[normalize-space()="Mascherina (3)"]]/td[2]')->item(0)->textContent));
        $this->assertSame('', trim($xpath->query('//tr[td[normalize-space()="Firma Operatore:"]]/td[3]')->item(0)->textContent));

        $otherSection = MonitoringSection::query()->create(['code' => 'other-pdf', 'name' => 'Produzione', 'environment' => 'produzione']);
        $otherCheck = MicrobiologicalCheck::query()->create(['monitoring_section_id' => $otherSection->id, 'sampled_on' => '2026-11-24', 'created_by_user_id' => $operator->id]);
        $this->get(route('monitoraggi.checks.operator-pdf', $otherCheck))->assertNotFound();
        $legacy = MicrobiologicalCheck::query()->create(['monitoring_section_id' => $section->id, 'sampled_on' => '2026-11-23', 'created_by_user_id' => $operator->id]);
        $legacy->phaseStates()->create(['phase' => 'responsible', 'signed_by_user_id' => $admin->id, 'signed_at' => '2026-11-30 10:00:00']);
        $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'operatori']))
            ->assertOk()->assertSee(route('monitoraggi.checks.operator-pdf', $legacy), false);
        $this->get(route('monitoraggi.checks.operator-pdf', $legacy))->assertOk()->assertSee('%PDF-', false);
        $legacyHtml = view('monitoraggi.pdf.operator-check', $reportData)->render();
        $this->assertStringContainsString('30.11.2026', $legacyHtml);
        $this->assertStringContainsString($admin->name, $legacyHtml);
        $check->delete();
        $this->get(route('monitoraggi.checks.operator-pdf', $check->id))->assertNotFound();
    }

    public function test_admin_archives_immutable_blank_production_pdf_revisions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'pdf-template',
            'name' => 'Reparto produzione',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $point = $section->samplingPoints()->create([
            'legacy_code' => '1',
            'title' => 'Punto originale',
            'sample_kind' => 'air_active',
            'alert_limit' => '5 UFC',
        ]);
        $section->samplingPoints()->create([
            'legacy_code' => '2',
            'title' => 'Punto disattivato',
            'sample_kind' => 'surface_contact',
            'is_active' => false,
        ]);
        $section->samplingPoints()->create([
            'legacy_code' => '156*',
            'title' => 'Punto 107P',
            'sample_kind' => 'air_active',
        ]);
        $sporeDepartment = $section->departments()->create(['code' => 'controlli_spore', 'name' => 'Controlli Spore']);
        $section->samplingPoints()->create([
            'title' => 'Controllo negativo sporigeni',
            'monitoring_department_id' => $sporeDepartment->id,
            'sample_kind' => 'air_active',
        ]);
        $otherSection = MonitoringSection::query()->create([
            'code' => 'pdf-water',
            'name' => 'Acqua',
            'environment' => 'acque',
            'is_active' => true,
        ]);
        $otherSection->samplingPoints()->create(['title' => 'Punto acqua', 'sample_kind' => 'water']);

        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-11-24', 'media_lot' => 'LOTTO-RISERVATO'],
            'created_by_user_id' => $operator->id,
        ]);
        MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
            'created_by_user_id' => $operator->id,
        ])->pointResults()->create(['sampling_point_id' => $point->id, 'first_cfu_count' => 999]);

        $reportData = null;
        app('view')->composer('monitoraggi.pdf.production-session', function ($view) use (&$reportData): void {
            $reportData = $view->getData();
        });
        $url = route('monitoraggi.production-pdf-revisions.store');
        $this->actingAs($operator)->post($url, ['revision' => 7, 'revision_date' => '2026-12-10'])->assertForbidden();
        $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'template-produzione']))
            ->assertOk()->assertSee('Nessuna revisione registrata.');
        $this->post($url, ['revision' => 7, 'revision_date' => '2026-12-10'])
            ->assertRedirect(route('monitoraggi.index', ['view' => 'template-produzione', 'env' => 'produzione']))
            ->assertSessionHasNoErrors();

        $html = view('monitoraggi.pdf.production-session', $reportData)->render();
        $this->assertStringContainsString('Rev. 7 del 10.12.2026', $html);
        $this->assertStringContainsString('Punto originale', $html);
        $this->assertStringContainsString('5 UFC', $html);
        $this->assertStringNotContainsString('Punto disattivato', $html);
        $this->assertStringNotContainsString('Punto 107P', $html);
        $this->assertStringNotContainsString('Punto acqua', $html);
        $this->assertStringNotContainsString('LOTTO-RISERVATO', $html);
        $this->assertStringNotContainsString('999', $html);
        $this->assertStringNotContainsString('24.11.2026', $html);
        $this->assertStringNotContainsString('CONTROLLO NEGATIVO SPORIGENI', $html);
        $this->assertStringNotContainsString('<td>Operatore:</td>', $html);
        $this->assertCount(0, $reportData['checks']);
        $first = DB::table('production_pdf_revisions')->where('revision', 7)->first();
        $this->assertNotNull($first);
        $this->assertSame($admin->name, $first->created_by_name);
        $firstPdf = base64_decode($first->pdf_base64, true);
        $this->assertStringStartsWith('%PDF-', $firstPdf);
        $download = route('monitoraggi.production-pdf-revisions.download', $first->id);
        $this->get($download)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame($firstPdf, $this->get($download)->getContent());
        $this->get(route('monitoraggi.index', ['view' => 'template-produzione']))
            ->assertSee('10/12/2026')->assertSee($download, false);

        $point->update(['title' => 'Punto aggiornato']);
        $this->post($url, ['revision' => 7, 'revision_date' => '2026-12-11'])->assertSessionHasErrors('revision');
        $this->post($url, ['revision' => -1, 'revision_date' => 'non-valida'])->assertSessionHasErrors(['revision', 'revision_date']);
        $this->post($url, ['revision' => 8, 'revision_date' => '2026-12-11'])->assertSessionHasNoErrors();
        $this->assertSame($firstPdf, $this->get($download)->getContent());
        $this->assertStringContainsString('Punto aggiornato', view('monitoraggi.pdf.production-session', $reportData)->render());
        $this->assertSame(2, DB::table('production_pdf_revisions')->count());
        $this->actingAs($operator)->get($download)->assertForbidden();
    }

    public function test_production_session_pdf_is_downloadable_from_archive_and_scoped_to_production(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'reparto_piastre',
            'name' => 'Reparto Piastre',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $department = $section->departments()->create([
            'code' => 'laminar',
            'name' => 'Laminar flow',
            'readings_count' => 2,
        ]);
        $point = $section->samplingPoints()->create([
            'legacy_code' => '1',
            'title' => 'Laminar flow: Macchina piastre MP02 Modulo 01A',
            'monitoring_department_id' => $department->id,
            'sample_kind' => 'air_active',
            'is_active' => true,
            'alert_limit' => '< 5',
            'action_limit' => '10',
        ]);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'produzione',
            'header' => [
                'sampled_on' => '2026-11-24',
                'operator_name' => 'Operatore prova',
                'cq_operator_name' => 'CQ prova',
                'media_lot' => 'LOT-123',
            ],
            'created_by_user_id' => $operator->id,
        ]);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
            'first_reading_on' => '2026-11-27',
            'created_by_user_id' => $operator->id,
        ]);
        $check->phaseStates()->create([
            'phase' => 'reading_1',
            'signed_by_user_id' => $operator->id,
            'signed_at' => '2026-11-27 10:00:00',
        ]);
        $otherSection = MonitoringSection::query()->create([
            'code' => 'reparto-slide',
            'name' => 'Reparto Slide',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $otherSection->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
            'first_reading_on' => '2026-11-28',
            'created_by_user_id' => $operator->id,
        ]);
        $result = $check->pointResults()->create([
            'sampling_point_id' => $point->id,
            'sampled_at' => '09:15',
            'is_operational' => false,
            'product_lot' => 'PROD-42',
        ]);
        $result->readings()->createMany([
            ['reading_number' => 1, 'cfu_count' => 0],
            ['reading_number' => 2, 'cfu_count' => 3],
        ]);
        $otherSection->samplingPoints()->create([
            'legacy_code' => '22',
            'title' => 'Punto aria senza risultati',
            'sample_kind' => 'air_active',
        ]);
        $controlSection = MonitoringSection::query()->create([
            'code' => 'controlli-negativi',
            'name' => 'Controlli negativi',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $controls = $controlSection->departments()->create(['code' => 'controlli', 'name' => 'Controlli']);
        $sporeControls = $controlSection->departments()->create(['code' => 'controlli_spore', 'name' => 'Controlli Spore']);
        $airControl = $controlSection->samplingPoints()->create([
            'legacy_code' => 'Controllo negativo',
            'title' => 'Controllo negativo aria',
            'monitoring_department_id' => $controls->id,
            'sample_kind' => 'air_active',
            'alert_limit' => '0',
        ]);
        $sporeControl = $controlSection->samplingPoints()->create([
            'legacy_code' => 'Controllo negativo',
            'title' => 'Controllo negativo sporigeni',
            'monitoring_department_id' => $sporeControls->id,
            'sample_kind' => 'air_active',
            'is_active' => false,
        ]);
        $controlCheck = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $controlSection->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
            'created_by_user_id' => $operator->id,
        ]);
        $controlCheck->pointResults()->create(['sampling_point_id' => $airControl->id, 'first_cfu_count' => 0, 'second_cfu_count' => 1]);
        $controlCheck->pointResults()->create(['sampling_point_id' => $sporeControl->id, 'first_cfu_count' => 2, 'second_cfu_count' => 3]);
        $starredPoint = $controlSection->samplingPoints()->create([
            'legacy_code' => '156*',
            'title' => 'Punto destinato al 107P',
            'sample_kind' => 'air_active',
        ]);
        $controlCheck->pointResults()->create(['sampling_point_id' => $starredPoint->id, 'first_cfu_count' => 987]);
        $swabSection = MonitoringSection::query()->create([
            'code' => 'swab',
            'name' => 'Reparto swab non campionato',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $swabSection->samplingPoints()->create([
            'legacy_code' => '73',
            'title' => 'Punto swab vuoto',
            'sample_kind' => 'surface_swab',
        ]);
        $swabControl = $swabSection->samplingPoints()->create([
            'legacy_code' => 'CN-SWAB',
            'title' => 'Controllo negativo swab',
            'sample_kind' => 'surface_swab',
        ]);
        $swabCheck = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $swabSection->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-11-24',
            'created_by_user_id' => $operator->id,
        ]);
        $swabControlResult = $swabCheck->pointResults()->create(['sampling_point_id' => $swabControl->id]);
        $swabControlResult->readings()->createMany([
            ['reading_number' => 1, 'growth_result' => 'no_growth'],
            ['reading_number' => 2, 'growth_result' => 'growth'],
        ]);
        $surface = $section->samplingPoints()->create([
            'legacy_code' => '61',
            'title' => 'Superficie campionata',
            'sample_kind' => 'surface_contact',
        ]);
        $check->pointResults()->create([
            'sampling_point_id' => $surface->id,
            'first_cfu_count' => 4,
            'cfu_count' => 4,
        ]);
        $swab = $section->samplingPoints()->create([
            'legacy_code' => '74',
            'title' => 'Swab campionato',
            'sample_kind' => 'surface_swab',
            'is_active' => false,
            'alert_limit' => 'Assenza',
            'action_limit' => 'Presenza',
        ]);
        $swabResult = $check->pointResults()->create(['sampling_point_id' => $swab->id]);
        $swabResult->readings()->createMany([
            ['reading_number' => 1, 'growth_result' => 'growth'],
            ['reading_number' => 2, 'growth_result' => 'no_growth'],
        ]);

        $archiveResponse = $this->actingAs($operator)
            ->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'produzione']))
            ->assertOk()
            ->assertSee(route('monitoraggi.sessions.production-pdf', $session), false)
            ->assertSee('Scarica PDF');
        $this->assertStringContainsString('Reparto Piastre', $archiveResponse->getContent());
        $this->assertStringContainsString('Reparto Slide', $archiveResponse->getContent());

        $reportData = null;
        app('view')->composer('monitoraggi.pdf.production-session', function ($view) use (&$reportData): void {
            $reportData = $view->getData();
        });
        $this->get(route('monitoraggi.sessions.production-pdf', $session))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="monitoraggio-produzione-2026-11-24.pdf"')
            ->assertSee('%PDF-', false);

        $html = view('monitoraggi.pdf.production-session', $reportData)->render();
        $this->assertStringContainsString('MONITORAGGIO MICROBIOLOGICO LAMINAR FLOW E AMBIENTI', $html);
        $this->assertStringContainsString('MONITORAGGIO MICROBIOLOGICO CON SWAB', $html);
        $this->assertStringContainsString('MONITORAGGIO MICROBIOLOGICO SUPERFICI', $html);
        $this->assertStringContainsString('Reparto swab non campionato', $html);
        $this->assertStringContainsString('Punto swab vuoto', $html);
        $this->assertStringContainsString('PROD-42', $html);
        $this->assertStringContainsString('27.11.2026', $html);
        $this->assertStringContainsString('28.11.2026', $html);
        $this->assertStringContainsString($operator->name, $html);
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);
        $this->assertCount(1, $xpath->query('//table[@class="session-header"]//td[normalize-space()="Operatore CQ:"]'));
        $this->assertCount(0, $xpath->query('//table[@class="session-header"]//td[normalize-space()="Operatore:"]'));
        $this->assertStringContainsString('CQ prova', $xpath->query('//table[@class="session-header"]')->item(0)->textContent);
        $this->assertStringNotContainsString('Operatore prova', $xpath->query('//table[@class="session-header"]')->item(0)->textContent);
        $airControlRow = $xpath->query('//table[@class="reading-summary"]/tr[td[contains(., "Controllo negativo aria")]]')->item(0);
        $this->assertNotNull($airControlRow);
        $this->assertSame('0', trim($xpath->query('./td[2]', $airControlRow)->item(0)->textContent));
        $this->assertSame('1', trim($xpath->query('./td[3]', $airControlRow)->item(0)->textContent));
        $this->assertSame('0', trim($xpath->query('./td[4]', $airControlRow)->item(0)->textContent));
        $this->assertStringContainsString('LAMINAR FLOW E AMBIENTI', $xpath->query('ancestor::table/preceding-sibling::table[1]', $airControlRow)->item(0)->textContent);
        $this->assertCount(1, $xpath->query('//tr[td[contains(., "Controllo negativo aria")]]'));
        $this->assertCount(0, $xpath->query('//table[@class="reading-summary"]//tr[td[contains(., "Controllo negativo sporigeni")]]'));
        $this->assertCount(0, $xpath->query('//table[@class="results"]//th[contains(., "CONTROLLO NEGATIVO SPORIGENI")]'));
        $this->assertCount(0, $xpath->query('//table[@class="results"]//td[contains(., "Controllo negativo")]'));
        $this->assertStringContainsString('Controlli negativi', $xpath->query('./td[1]', $airControlRow)->item(0)->textContent);
        $this->assertNotNull($xpath->query('following-sibling::tr[td[contains(., "Data lettura:")]]', $airControlRow)->item(0));
        $this->assertStringNotContainsString('156*', $html);
        $this->assertStringNotContainsString('Punto destinato al 107P', $html);
        $this->assertStringNotContainsString('987', $html);
        $swabControlRow = $xpath->query('//table[@class="reading-summary"]/tr[td[contains(., "Controllo negativo swab")]]')->item(0);
        $this->assertNotNull($swabControlRow);
        $this->assertSame('X', trim($xpath->query('./td[2]/span[2]', $swabControlRow)->item(0)->textContent));
        $this->assertSame('X', trim($xpath->query('./td[3]/span[1]', $swabControlRow)->item(0)->textContent));
        $dompdf = new \Dompdf\Dompdf;
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $pdfXpath = new \DOMXPath($dompdf->getDom());
        $pdfCells = [];
        foreach (['aria' => 'LAMINAR FLOW E AMBIENTI', 'swab' => 'CON SWAB'] as $controlKind => $heading) {
            $pdfCells[$controlKind] = [
                'heading' => $pdfXpath->query('//table[@class="results"][.//th[contains(., "'.$heading.'")]]//tr[@class="column-widths"]/th[5]')->item(0),
                'control' => $pdfXpath->query('//table[@class="reading-summary"]//tr[td[contains(., "Controllo negativo '.$controlKind.'")]]/td[2]')->item(0),
            ];
        }
        $positions = [];
        $dompdf->setCallbacks([[
            'event' => 'end_frame',
            'f' => function ($frame) use ($pdfCells, &$positions): void {
                foreach ($pdfCells as $kind => $cells) {
                    foreach ($cells as $name => $cell) {
                        if ($cell && $frame->get_node()->isSameNode($cell)) {
                            $positions[$kind][$name] = $frame->get_position('x');
                        }
                    }
                }
            },
        ]]);
        $dompdf->render();
        foreach ($pdfCells as $kind => $cells) {
            $this->assertNotNull($cells['heading']);
            $this->assertNotNull($cells['control']);
            $this->assertArrayHasKey('heading', $positions[$kind] ?? []);
            $this->assertArrayHasKey('control', $positions[$kind] ?? []);
            $this->assertEqualsWithDelta($positions[$kind]['heading'], $positions[$kind]['control'], 1.0);
        }
        $airRow = $xpath->query('//tr[td[normalize-space()="Punto aria senza risultati"]]')->item(0);
        $this->assertNotNull($airRow);
        $this->assertSame('', trim($xpath->query('./td[3]', $airRow)->item(0)->textContent));
        $this->assertSame('', trim($xpath->query('./td[5]', $airRow)->item(0)->textContent));
        $this->assertSame('', trim($xpath->query('./td[7]', $airRow)->item(0)->textContent));
        $surfaceRow = $xpath->query('//tr[td[normalize-space()="Superficie campionata"]]')->item(0);
        $this->assertSame('4', trim($xpath->query('./td[5]', $surfaceRow)->item(0)->textContent));
        $this->assertSame('', trim($xpath->query('./td[6]', $surfaceRow)->item(0)->textContent));
        $resultRow = $xpath->query('//tr[td[contains(text(),"Macchina piastre MP02")]]')->item(0);
        $this->assertSame('0', trim($xpath->query('./td[5]', $resultRow)->item(0)->textContent));
        $this->assertSame('3', trim($xpath->query('./td[6]', $resultRow)->item(0)->textContent));
        $this->assertSame('< 5', trim($xpath->query('./td[7]', $resultRow)->item(0)->textContent));
        $this->assertSame('10', trim($xpath->query('./td[8]', $resultRow)->item(0)->textContent));
        $swabRow = $xpath->query('//tr[td[normalize-space()="Swab campionato"]]')->item(0);
        $this->assertNotNull($swabRow);
        $this->assertSame('X', trim($xpath->query('./td[5]/span[1]', $swabRow)->item(0)->textContent));
        $this->assertSame('X', trim($xpath->query('./td[6]/span[2]', $swabRow)->item(0)->textContent));
        $this->assertSame('Assenza', trim($xpath->query('./td[7]', $swabRow)->item(0)->textContent));
        $this->assertSame('Presenza', trim($xpath->query('./td[8]', $swabRow)->item(0)->textContent));
        $emptySwabRow = $xpath->query('//tr[td[normalize-space()="Punto swab vuoto"]]')->item(0);
        $this->assertSame('', trim($xpath->query('./td[5]/span[1]', $emptySwabRow)->item(0)->textContent));
        $this->assertSame('', trim($xpath->query('./td[5]/span[2]', $emptySwabRow)->item(0)->textContent));

        $waterSession = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'acque',
            'header' => ['sampled_on' => '2026-11-24'],
            'created_by_user_id' => $operator->id,
        ]);
        $this->get(route('monitoraggi.sessions.production-pdf', $waterSession))
            ->assertNotFound();
    }

    public function test_water_pdf_download_is_available_in_the_archive_for_both_roles_and_historical_checks(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);
        $section = MonitoringSection::query()->create([
            'code' => 'water-pdf', 'name' => 'Acqua PDF', 'environment' => 'acque', 'is_active' => true,
        ]);
        $point = $section->samplingPoints()->create(['title' => 'Punto PDF', 'sample_kind' => 'water']);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id, 'sampled_on' => '2026-12-20',
            'created_by_user_id' => $operator->id, 'operator_name' => 'Operatore PDF',
        ]);
        $check->pointResults()->create(['sampling_point_id' => $point->id, 'aerobic_plate_cfu' => 0]);
        $url = route('monitoraggi.checks.water-pdf', $check);
        $this->get($url)->assertRedirect(route('login'));

        foreach ([$admin, $operator] as $user) {
            $this->actingAs($user)->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'acque']))
                ->assertOk()->assertSee($url, false);
            $response = $this->get($url)->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', 'attachment; filename="monitoraggio-acque-'.$check->id.'.pdf"');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }

        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'acque',
            'header' => ['sampled_on' => '2026-12-20'], 'created_by_user_id' => $operator->id,
            'closed_at' => now(), 'closed_by_user_id' => $admin->id,
        ]);
        $check->update(['sampling_session_id' => $session->id]);
        $this->get($url)->assertOk();

        $otherSection = MonitoringSection::query()->create([
            'code' => 'not-water-pdf', 'name' => 'Produzione PDF', 'environment' => 'produzione', 'is_active' => true,
        ]);
        $otherCheck = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $otherSection->id, 'sampled_on' => '2026-12-20',
            'created_by_user_id' => $operator->id,
        ]);
        $this->get(route('monitoraggi.checks.water-pdf', $otherCheck))->assertNotFound();
        $check->delete();
        $this->get($url)->assertNotFound();
        $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'acque', 'status' => 'deleted']))
            ->assertOk()->assertDontSee($url, false);
    }

    public function test_admin_closes_and_reopens_phased_sections_with_audited_reason(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['produzione', 'clean_room', 'operatori'] as $environment) {
            $section = MonitoringSection::query()->create([
                'code' => 'closure-'.$environment,
                'name' => 'Reparto '.$environment,
                'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'is_active' => true,
            ]);
            $section->departments()->create(['code' => 'dept-'.$environment, 'name' => 'Tipo', 'readings_count' => 3]);
            $check = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id,
                'sampled_on' => '2026-09-29',
                'created_by_user_id' => $operator->id,
            ]);
            foreach (['sampling', 'reading_1', 'reading_2'] as $phase) {
                $check->phaseStates()->create(['phase' => $phase, 'signed_by_user_id' => $operator->id, 'signed_at' => now()]);
            }

            $sign = route('monitoraggi.checks.responsible-signature', $check);
            $reopen = route('monitoraggi.checks.reopen', $check);
            $this->actingAs($operator)->post($sign)->assertForbidden();
            $this->post($reopen, ['reopening_reason' => 'Correzione'])->assertForbidden();
            $this->actingAs($admin)->post($sign)->assertSessionHasErrors('check');
            $check->phaseStates()->create(['phase' => 'reading_3', 'signed_by_user_id' => $operator->id, 'signed_at' => now()]);
            $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => $environment]))
                ->assertOk()->assertSee('In attesa di chiusura')->assertSee($sign);
            $this->post($sign)->assertSessionHasNoErrors();
            $this->post($sign)->assertSessionHasErrors('check');
            $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => $environment]))
                ->assertOk()->assertSee('Chiuso')->assertSee($reopen);
            $this->post($reopen, ['reopening_reason' => '  '])->assertSessionHasErrors('reopening_reason');
            $this->actingAs($operator)->patch(route('monitoraggi.checks.update', [$section, $check]), [])
                ->assertSessionHasErrors('check');
            $this->actingAs($admin)->post($reopen, ['reopening_reason' => 'Correzione risultati'])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('microbiological_check_phase_logs', [
                'microbiological_check_id' => $check->id,
                'phase' => 'responsible',
                'action' => 'reopened',
                'reason' => 'Correzione risultati',
                'performed_by_user_id' => $admin->id,
            ]);
            $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => $environment]))
                ->assertOk()->assertSee('In attesa di chiusura')->assertSee('Correzione risultati');
            $this->post($reopen, ['reopening_reason' => 'Ancora'])->assertSessionHasErrors('check');
            $this->post($sign)->assertSessionHasNoErrors();
        }
    }

    public function test_water_closure_locks_section_and_shared_header_until_reopened(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);
        $section = MonitoringSection::query()->create([
            'code' => 'water-closure', 'name' => 'Acqua test', 'environment' => 'acque', 'is_active' => true,
        ]);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'acque',
            'header' => ['sampled_on' => '2026-09-29'], 'created_by_user_id' => $operator->id,
        ]);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id, 'sampling_session_id' => $session->id,
            'sampled_on' => '2026-09-29', 'created_by_user_id' => $operator->id,
        ]);

        $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'acque']))
            ->assertOk()->assertSee('In attesa di chiusura');
        $this->post(route('monitoraggi.checks.responsible-signature', $check))->assertSessionHasNoErrors();

        $this->actingAs($operator)->get(route('monitoraggi.index', ['view' => 'nuovo', 'env' => 'acque', 'session' => $session->id]))
            ->assertOk()->assertSee('Sezione chiusa: solo un admin puo riaprirla.');
        $this->patch(route('monitoraggi.checks.update', [$section, $check]), [])->assertSessionHasErrors('check');
        $this->post(route('monitoraggi.checks.store', $section), ['sampling_session_id' => $session->id, 'sampled_on' => '2026-09-29'])
            ->assertSessionHasErrors('check');
        $header = [
            'sampling_session_id' => $session->id, 'environment' => 'acque',
            'sampled_on' => '2026-09-29', 'incubation_finished_on' => '2026-10-04',
        ];
        $this->put(route('monitoraggi.sessions.update', $session), $header)->assertSessionHasErrors('sampling_session_id');
        $this->assertNull($check->fresh()->incubation_finished_on);

        $this->actingAs($admin)->post(route('monitoraggi.checks.reopen', $check), ['reopening_reason' => 'Verifica acqua'])
            ->assertSessionHasNoErrors();
        $this->actingAs($operator)->put(route('monitoraggi.sessions.update', $session), $header)->assertSessionHasNoErrors();
        $this->assertSame('2026-10-04', $check->fresh()->incubation_finished_on);
    }

    public function test_session_closure_is_unique_atomic_and_blocks_every_section(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-09-29'], 'created_by_user_id' => $operator->id,
        ]);
        $checks = [];
        foreach (['a', 'b'] as $name) {
            $section = MonitoringSection::query()->create([
                'code' => 'batch-'.$name, 'name' => 'Reparto '.$name,
                'environment' => 'produzione', 'is_active' => true,
            ]);
            $section->departments()->create(['code' => 'batch-dept-'.$name, 'name' => 'Tipo', 'readings_count' => 1]);
            $check = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id, 'sampling_session_id' => $session->id,
                'sampled_on' => '2026-09-29', 'created_by_user_id' => $operator->id,
            ]);
            foreach (['sampling', 'reading_1'] as $phase) {
                $check->phaseStates()->create(['phase' => $phase, 'signed_by_user_id' => $operator->id, 'signed_at' => now()]);
            }
            $checks[] = $check;
        }

        $checks[1]->phaseStates()->where('phase', 'reading_1')->update(['reopened_at' => now()]);
        $checks[1]->section->update(['is_active' => false]);
        $response = $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'produzione']))->assertOk();
        $response->assertSee('In attesa prima lettura')->assertDontSee('>Chiudi campionamento</button>', false);
        $this->actingAs($admin)->post(route('monitoraggi.checks.responsible-signature', $checks[0]))
            ->assertSessionHasErrors('check');
        $this->assertNull($session->fresh()->closed_at);
        $checks[1]->section->update(['is_active' => true]);
        $checks[1]->phaseStates()->where('phase', 'reading_1')->update(['reopened_at' => null]);

        $response = $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'produzione']))->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), '>Chiudi campionamento</button>'));
        $this->post(route('monitoraggi.checks.responsible-signature', $checks[0]))->assertSessionHasNoErrors();
        $this->assertSame($admin->id, $session->fresh()->closed_by_user_id);
        $this->assertDatabaseCount('microbiological_check_phase_logs', 1);
        $this->assertDatabaseMissing('microbiological_check_phase_states', ['phase' => 'responsible']);
        $checks[1]->phaseLogs()->create([
            'phase' => 'sampling', 'action' => 'saved',
            'performed_by_user_id' => $operator->id, 'logged_at' => now(),
        ]);
        $response = $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'produzione']))->assertOk()->assertSee('Chiuso');
        $this->assertSame(1, substr_count($response->getContent(), '>Riapri campionamento</button>'));
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new \DOMXPath($document);
        $panels = $xpath->query('//details[@class="archive-audit"]');
        $this->assertCount(1, $panels);
        $this->assertFalse($panels->item(0)->hasAttribute('open'));
        $this->assertCount(1, $xpath->query('./summary/svg', $panels->item(0)));
        $this->assertStringContainsString('Tracciamenti (2)', $panels->item(0)->textContent);
        $this->assertCount(2, $xpath->query('.//section/h4', $panels->item(0)));
        $this->post(route('monitoraggi.checks.responsible-signature', $checks[1]))->assertSessionHasErrors('check');

        $this->actingAs($operator)->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'sampling', 'reopen_phase' => '1', 'reopening_reason' => 'Correzione',
            'checks' => [$checks[0]->monitoring_section_id => [], $checks[1]->monitoring_section_id => []],
        ])->assertSessionHasErrors('check');
        foreach ($checks as $check) {
            $this->patch(route('monitoraggi.checks.update', [$check->section, $check]), [])->assertSessionHasErrors('check');
        }
        $newSection = MonitoringSection::query()->create([
            'code' => 'batch-new', 'name' => 'Nuovo reparto', 'environment' => 'produzione', 'is_active' => true,
        ]);
        $this->post(route('monitoraggi.checks.store', $newSection), [
            'sampling_session_id' => $session->id, 'sampled_on' => '2026-09-29',
        ])->assertSessionHasErrors('check');
        $this->actingAs($admin)->post(route('monitoraggi.checks.reopen', $checks[1]), ['reopening_reason' => 'Correzione'])
            ->assertSessionHasNoErrors();
        $this->assertNull($session->fresh()->closed_at);
        $this->assertDatabaseHas('microbiological_check_phase_logs', [
            'microbiological_check_id' => $checks[0]->id, 'phase' => 'responsible', 'action' => 'reopened', 'reason' => 'Correzione',
        ]);
        $this->actingAs($operator)->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'sampling', 'reopen_phase' => '1', 'reopening_reason' => 'Correzione',
            'checks' => [$checks[0]->monitoring_section_id => [], $checks[1]->monitoring_section_id => []],
        ])->assertSessionHasNoErrors();
    }

    public function test_water_archive_groups_sections_by_session_and_closes_them_together(): void
    {
        $operator = User::factory()->create(['role' => 'operatore']);
        $admin = User::factory()->create(['role' => 'admin']);
        $sessions = [];
        $checks = [];
        foreach (['a', 'b'] as $name) {
            $section = MonitoringSection::query()->create([
                'code' => 'water-group-'.$name, 'name' => 'Acqua '.$name, 'environment' => 'acque', 'is_active' => true,
            ]);
            foreach ([0, 1] as $index) {
                if (! isset($sessions[$index])) {
                    $sessions[$index] = SamplingSession::query()->create([
                        'id' => (string) Str::uuid(), 'environment' => 'acque',
                        'header' => ['sampled_on' => '2026-09-29'], 'created_by_user_id' => $operator->id,
                    ]);
                }
                $checks[$index][] = MicrobiologicalCheck::query()->create([
                    'monitoring_section_id' => $section->id, 'sampling_session_id' => $sessions[$index]->id,
                    'sampled_on' => '2026-09-29', 'created_by_user_id' => $operator->id,
                ]);
            }
        }

        $point = $checks[0][0]->section->samplingPoints()->create([
            'title' => 'Punto acqua con descrizione estesa', 'sample_kind' => 'water',
        ]);
        $checks[0][0]->pointResults()->create([
            'sampling_point_id' => $point->id, 'aerobic_plate_cfu' => 12,
        ]);
        $response = $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'acque']))->assertOk();
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new \DOMXPath($document);
        $panels = $xpath->query('//details[@class="archive-water-analyses"]');
        $this->assertCount(1, $panels);
        $this->assertFalse($panels->item(0)->hasAttribute('open'));
        $this->assertCount(1, $xpath->query('./summary/svg', $panels->item(0)));
        $this->assertStringContainsString('Visualizza analisi (1 punti)', $panels->item(0)->textContent);
        $this->assertStringContainsString('Punto acqua con descrizione estesa', $panels->item(0)->textContent);
        $this->assertSame('12', trim($xpath->query('.//tbody/tr/td[2]', $panels->item(0))->item(0)->textContent));
        $this->assertSame(2, substr_count($response->getContent(), '>Chiudi campionamento</button>'));
        $this->post(route('monitoraggi.checks.responsible-signature', $checks[0][1]))->assertSessionHasNoErrors();
        $this->assertNotNull($sessions[0]->fresh()->closed_at);
        $this->assertNull($sessions[1]->fresh()->closed_at);
        $this->actingAs($operator)->patch(route('monitoraggi.checks.update', [$checks[0][0]->section, $checks[0][0]]), [])
            ->assertSessionHasErrors('check');
        $this->actingAs($admin)->post(route('monitoraggi.checks.reopen', $checks[0][0]), ['reopening_reason' => 'Controllo'])
            ->assertSessionHasNoErrors();
        $this->assertNull($sessions[0]->fresh()->closed_at);
        $this->assertDatabaseCount('microbiological_check_phase_logs', 2);
    }

    public function test_migration_preserves_complete_closures_and_keeps_partial_sessions_open(): void
    {
        $migration = require database_path('migrations/2026_12_02_000001_add_closure_to_sampling_sessions_table.php');
        $migration->down();
        $admin = User::factory()->create(['role' => 'admin']);
        $sessions = [];
        $checks = [];
        foreach (['partial', 'complete'] as $type) {
            $sessions[$type] = SamplingSession::query()->create([
                'id' => (string) Str::uuid(), 'environment' => 'acque',
                'header' => ['sampled_on' => '2026-09-29'], 'created_by_user_id' => $admin->id,
            ]);
        }
        foreach (['a', 'b'] as $name) {
            $section = MonitoringSection::query()->create([
                'code' => 'migration-'.$name, 'name' => 'Acqua '.$name, 'environment' => 'acque', 'is_active' => true,
            ]);
            foreach ($sessions as $type => $session) {
                $checks[$type][] = MicrobiologicalCheck::query()->create([
                    'monitoring_section_id' => $section->id, 'sampling_session_id' => $session->id,
                    'sampled_on' => '2026-09-29', 'created_by_user_id' => $admin->id,
                ]);
            }
        }
        $checks['partial'][0]->phaseStates()->create(['phase' => 'responsible', 'signed_by_user_id' => $admin->id, 'signed_at' => now()]);
        foreach ($checks['complete'] as $check) {
            $check->phaseStates()->create(['phase' => 'responsible', 'signed_by_user_id' => $admin->id, 'signed_at' => now()]);
        }
        $migration->up();
        $this->assertSame($admin->id, $sessions['complete']->fresh()->closed_by_user_id);
        $this->assertNotNull($sessions['complete']->fresh()->closed_at);
        $this->assertNull($sessions['partial']->fresh()->closed_at);
        $this->assertDatabaseCount('microbiological_check_phase_states', 3);
        $this->assertDatabaseHas('microbiological_check_phase_logs', [
            'microbiological_check_id' => $checks['partial'][0]->id,
            'phase' => 'responsible',
            'action' => 'partial_migration_open',
            'performed_by_user_id' => null,
        ]);
        $this->actingAs($admin)->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'acque']))
            ->assertOk()->assertSee('sessione lasciata aperta durante la migrazione')->assertSee('In attesa di chiusura');
        $this->actingAs(User::factory()->create(['role' => 'operatore']))
            ->patch(route('monitoraggi.checks.update', [$checks['partial'][0]->section, $checks['partial'][0]]), [
                'notes' => 'Correzione consentita',
            ])->assertSessionHasNoErrors();
        $this->assertSame('Correzione consentita', $checks['partial'][0]->fresh()->notes);
        $this->actingAs($admin)->post(route('monitoraggi.checks.responsible-signature', $checks['partial'][0]))
            ->assertSessionHasNoErrors();
        $this->assertNotNull($sessions['partial']->fresh()->closed_at);
        $this->assertDatabaseCount('microbiological_check_phase_states', 3);
    }

    public function test_restored_closed_session_keeps_audit_when_its_original_log_check_is_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(), 'environment' => 'acque',
            'header' => ['sampled_on' => '2026-09-29'], 'created_by_user_id' => $admin->id,
        ]);
        $checks = [];
        foreach (['a', 'b'] as $name) {
            $section = MonitoringSection::query()->create([
                'code' => 'restore-closure-'.$name, 'name' => 'Acqua '.$name, 'environment' => 'acque', 'is_active' => true,
            ]);
            $checks[] = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id, 'sampling_session_id' => $session->id,
                'sampled_on' => '2026-09-29', 'created_by_user_id' => $admin->id,
            ]);
        }
        $this->actingAs($admin)->post(route('monitoraggi.checks.responsible-signature', $checks[0]))->assertSessionHasNoErrors();
        $this->delete(route('monitoraggi.checks.delete', $checks[0]))->assertSessionHasErrors('deletion_reason');
        $this->delete(route('monitoraggi.checks.delete', $checks[0]), ['deletion_reason' => 'Errore'])->assertSessionHasNoErrors();
        $this->patch(route('monitoraggi.checks.restore', $checks[1]))->assertSessionHasNoErrors();
        $this->get(route('monitoraggi.index', ['view' => 'archivio', 'env' => 'acque']))
            ->assertOk()->assertSee('Chiuso')->assertSee('Chiusura: salvata e firmata');
        $this->post(route('monitoraggi.checks.reopen', $checks[1]), ['reopening_reason' => 'Correzione'])
            ->assertSessionHasNoErrors();
        $this->assertNull($session->fresh()->closed_at);
    }

    public function test_reading_forms_show_each_sampled_points_limits(): void
    {
        $user = User::factory()->create(['role' => 'operatore']);

        foreach ([
            ['produzione', 'surface_contact'],
            ['produzione', 'surface_swab'],
            ['operatori', 'surface_contact'],
            ['clean_room', 'surface_contact'],
            ['clean_room', 'surface_swab'],
        ] as [$environment, $kind]) {
            $section = MonitoringSection::query()->create([
                'code' => $environment.'-'.$kind,
                'name' => 'Sezione '.$environment.' '.$kind,
                'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'is_active' => true,
            ]);
            $department = $section->departments()->create([
                'code' => 'limits',
                'name' => 'Limiti',
                'readings_count' => 2,
                'is_active' => true,
            ]);
            $point = $section->samplingPoints()->create([
                'monitoring_department_id' => $department->id,
                'title' => 'Punto con limiti',
                'sample_kind' => $kind,
                'is_active' => true,
                'alert_limit' => '0',
                'action_limit' => '< 5',
            ]);
            $otherPoint = $section->samplingPoints()->create([
                'monitoring_department_id' => $department->id,
                'title' => 'Punto senza allerta',
                'sample_kind' => $kind,
                'is_active' => true,
                'action_limit' => 'Assenza',
            ]);
            $session = SamplingSession::query()->create([
                'id' => (string) Str::uuid(),
                'environment' => $environment,
                'sub_environment' => $environment === 'clean_room' ? 's1' : null,
                'header' => ['sampled_on' => '2026-10-27', 'operator_section' => $section->id],
                'created_by_user_id' => $user->id,
            ]);
            $check = MicrobiologicalCheck::query()->create([
                'monitoring_section_id' => $section->id,
                'sampling_session_id' => $session->id,
                'sampled_on' => '2026-10-27',
                'created_by_user_id' => $user->id,
            ]);
            foreach ([$point, $otherPoint] as $sampledPoint) {
                $check->pointResults()->create(['sampling_point_id' => $sampledPoint->id, 'sampled_at' => '09:00']);
            }
            foreach (['sampling', 'reading_1'] as $phase) {
                $check->phaseStates()->create(['phase' => $phase, 'signed_by_user_id' => $user->id, 'signed_at' => now()]);
            }

            foreach ([1, 2] as $reading) {
                $response = $this->actingAs($user)->get(route('monitoraggi.index', [
                    'view' => 'nuovo',
                    'env' => $environment,
                    'sub' => $environment === 'clean_room' ? 's1' : null,
                    'phase' => 'reading_'.$reading,
                    'session' => $session->id,
                    'operator_section' => $section->id,
                ]))->assertOk();

                $document = new \DOMDocument;
                @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
                $xpath = new \DOMXPath($document);
                $field = $kind === 'surface_swab' ? 'reading_growth_result' : 'reading_cfu_count';
                foreach ([[$point, '0', '< 5'], [$otherPoint, '-', 'Assenza']] as [$sampledPoint, $alert, $action]) {
                    $row = $xpath->query('//*[self::input or self::select][@name="points['.$sampledPoint->id.']['.$field.']"]/ancestor::tr')->item(0);
                    $this->assertNotNull($row);
                    $this->assertSame($alert, trim($xpath->query('./td[last()-1]', $row)->item(0)->textContent));
                    $this->assertSame($action, trim($xpath->query('./td[last()]', $row)->item(0)->textContent));
                    $this->assertCount(1, $xpath->query('ancestor::table/thead//th[normalize-space()="Limite di allerta"]', $row));
                    $this->assertCount(1, $xpath->query('ancestor::table/thead//th[normalize-space()="Limite di azione"]', $row));
                }
            }
            $section->update(['is_active' => false]);
        }
    }

    public function test_production_swab_reading_uses_growth_result_selection(): void
    {
        $user = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-10-27'],
            'created_by_user_id' => $user->id,
        ]);
        $section = MonitoringSection::query()->create([
            'code' => 'production-swabs',
            'name' => 'Swab produzione',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $department = $section->departments()->create([
            'code' => 'swabs',
            'name' => 'Swab',
            'readings_count' => 2,
            'is_active' => true,
        ]);
        $swab = SamplingPoint::query()->create([
            'monitoring_section_id' => $section->id,
            'monitoring_department_id' => $department->id,
            'legacy_code' => '73',
            'title' => 'Punto swab',
            'sample_kind' => 'surface_swab',
            'is_active' => true,
        ]);
        $contactPlate = SamplingPoint::query()->create([
            'monitoring_section_id' => $section->id,
            'monitoring_department_id' => $department->id,
            'legacy_code' => '86',
            'title' => 'Punto contact plate',
            'sample_kind' => 'surface_contact',
            'is_active' => true,
        ]);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-10-27',
            'created_by_user_id' => $user->id,
        ]);
        $check->pointResults()->create([
            'sampling_point_id' => $swab->id,
            'sampled_at' => '09:00',
        ]);

        $response = $this->actingAs($user)->get(route('monitoraggi.index', [
            'view' => 'nuovo',
            'env' => 'produzione',
            'phase' => 'reading_1',
            'session' => $session->id,
        ]));

        $response->assertOk()
            ->assertSee('name="points['.$swab->id.'][reading_growth_result]"', false)
            ->assertSee('>Crescita<', false)
            ->assertSee('>Non crescita<', false)
            ->assertDontSee('Punto contact plate')
            ->assertDontSee('name="points['.$contactPlate->id.'][reading_cfu_count]"', false);
    }

    public function test_production_reading_cannot_create_a_result_for_an_unsampled_point(): void
    {
        $user = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-10-27'],
            'created_by_user_id' => $user->id,
        ]);
        $section = MonitoringSection::query()->create([
            'code' => 'production-reading-validation',
            'name' => 'Letture produzione',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $department = $section->departments()->create([
            'code' => 'surface',
            'name' => 'Superfici',
            'readings_count' => 2,
            'is_active' => true,
        ]);
        $sampledPoint = SamplingPoint::query()->create([
            'monitoring_section_id' => $section->id,
            'monitoring_department_id' => $department->id,
            'title' => 'Punto campionato',
            'sample_kind' => 'surface_contact',
            'is_active' => true,
        ]);
        $unsampledPoint = SamplingPoint::query()->create([
            'monitoring_section_id' => $section->id,
            'monitoring_department_id' => $department->id,
            'title' => 'Punto non campionato',
            'sample_kind' => 'surface_contact',
            'is_active' => true,
        ]);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-10-27',
            'created_by_user_id' => $user->id,
        ]);
        $check->pointResults()->create([
            'sampling_point_id' => $sampledPoint->id,
            'sampled_at' => '09:00',
        ]);
        $check->phaseStates()->create([
            'phase' => 'sampling',
            'signed_by_user_id' => $user->id,
            'signed_at' => now(),
        ]);

        $this->actingAs($user)->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'reading_1',
            'checks' => [
                $section->id => [
                    'points' => [
                        $sampledPoint->id => ['reading_cfu_count' => 4],
                        $unsampledPoint->id => ['reading_cfu_count' => 7],
                    ],
                ],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('microbiological_check_points', [
            'microbiological_check_id' => $check->id,
            'sampling_point_id' => $sampledPoint->id,
            'first_cfu_count' => 4,
        ]);
        $this->assertDatabaseMissing('microbiological_check_points', [
            'microbiological_check_id' => $check->id,
            'sampling_point_id' => $unsampledPoint->id,
        ]);
    }

    public function test_production_reading_without_sampled_points_shows_an_empty_state(): void
    {
        $user = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-10-27'],
            'created_by_user_id' => $user->id,
        ]);
        $section = MonitoringSection::query()->create([
            'code' => 'production-empty-reading',
            'name' => 'Nessun punto campionato',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $department = $section->departments()->create([
            'code' => 'surface',
            'name' => 'Superfici',
            'readings_count' => 2,
            'is_active' => true,
        ]);
        SamplingPoint::query()->create([
            'monitoring_section_id' => $section->id,
            'monitoring_department_id' => $department->id,
            'title' => 'Punto da non mostrare',
            'sample_kind' => 'surface_contact',
            'is_active' => true,
        ]);
        MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-10-27',
            'created_by_user_id' => $user->id,
        ]);

        $this->actingAs($user)->get(route('monitoraggi.index', [
            'view' => 'nuovo',
            'env' => 'produzione',
            'phase' => 'reading_1',
            'session' => $session->id,
        ]))
            ->assertOk()
            ->assertSee('Non risultano campionamenti effettuati.')
            ->assertDontSee('Punto da non mostrare')
            ->assertDontSee('UFC/m3 (lettura 1)');
    }

    public function test_production_first_reading_can_be_saved_without_sampled_points(): void
    {
        $user = User::factory()->create(['role' => 'operatore']);
        $session = SamplingSession::query()->create([
            'id' => (string) Str::uuid(),
            'environment' => 'produzione',
            'header' => ['sampled_on' => '2026-10-27'],
            'created_by_user_id' => $user->id,
        ]);
        $section = MonitoringSection::query()->create([
            'code' => 'production-empty-first-reading',
            'name' => 'Nessun punto campionato',
            'environment' => 'produzione',
            'is_active' => true,
        ]);
        $department = $section->departments()->create([
            'code' => 'surface',
            'name' => 'Superfici',
            'readings_count' => 2,
            'is_active' => true,
        ]);
        SamplingPoint::query()->create([
            'monitoring_section_id' => $section->id,
            'monitoring_department_id' => $department->id,
            'title' => 'Punto da non mostrare',
            'sample_kind' => 'surface_contact',
            'is_active' => true,
        ]);
        $check = MicrobiologicalCheck::query()->create([
            'monitoring_section_id' => $section->id,
            'sampling_session_id' => $session->id,
            'sampled_on' => '2026-10-27',
            'created_by_user_id' => $user->id,
        ]);
        $check->phaseStates()->create([
            'phase' => 'sampling',
            'signed_by_user_id' => $user->id,
            'signed_at' => now(),
        ]);

        $this->actingAs($user)->post(route('monitoraggi.sessions.phase.update', $session), [
            'entry_phase' => 'reading_1',
            'checks' => [
                $section->id => [],
            ],
        ])->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseCount('microbiological_check_points', 0);
    }

    public function test_admin_can_upload_multiple_production_department_images_visible_to_operators(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operatore']);
        $section = MonitoringSection::query()->create([
            'code' => 'reparto-con-foto',
            'name' => 'Reparto con foto',
            'environment' => 'produzione',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->patch(route('monitoraggi.sections.update', $section), [
            'name' => $section->name,
            'code' => $section->code,
            'image' => UploadedFile::fake()->image('reparto-esistente.jpg', 120, 80),
        ])->assertSessionHasNoErrors()
            ->assertRedirect();

        $existingImagePath = $section->fresh()->image_path;
        $this->assertNotNull($existingImagePath);
        Storage::disk('public')->assertExists($existingImagePath);

        $this->actingAs($admin)->patch(route('monitoraggi.sections.update', $section), [
            'name' => $section->name,
            'code' => $section->code,
            'images' => [
                UploadedFile::fake()->image('reparto.jpg', 120, 80),
                UploadedFile::fake()->image('reparto-dettaglio.jpg', 120, 80),
            ],
        ])->assertSessionHasNoErrors()
            ->assertRedirect();

        $imagePaths = $section->images()->pluck('image_path');

        $this->assertCount(2, $imagePaths);
        foreach ($imagePaths as $imagePath) {
            Storage::disk('public')->assertExists($imagePath);
        }

        $this->actingAs($operator)->get(route('monitoraggi.index', [
            'view' => 'nuovo',
            'env' => 'produzione',
        ]))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($existingImagePath), false)
            ->assertSee(Storage::disk('public')->url($imagePaths[0]), false)
            ->assertSee(Storage::disk('public')->url($imagePaths[1]), false)
            ->assertSee('Foto del reparto Reparto con foto', false);

        $imageToRemove = $section->images()->firstOrFail();
        $this->actingAs($admin)->patch(route('monitoraggi.sections.update', $section), [
            'name' => $section->name,
            'code' => $section->code,
            'remove_images' => [$imageToRemove->id],
        ])->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseMissing('monitoring_section_images', ['id' => $imageToRemove->id]);
        Storage::disk('public')->assertMissing($imageToRemove->image_path);
    }

    public function test_admin_cannot_upload_images_to_operator_sections(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $section = MonitoringSection::query()->create([
            'code' => 'sezione-operatori',
            'name' => 'Operatori',
            'environment' => 'operatori',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->patch(route('monitoraggi.sections.update', $section), [
            'name' => $section->name,
            'code' => $section->code,
            'images' => [UploadedFile::fake()->image('operatore.jpg', 120, 80)],
        ])->assertSessionHasErrors('images');

        $this->assertDatabaseCount('monitoring_section_images', 0);
        Storage::disk('public')->assertDirectoryEmpty('monitoring-sections');
    }

    public function test_admin_can_upload_clean_room_and_water_section_images_visible_to_operators(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operatore']);

        foreach ([
            ['environment' => 'clean_room', 'sub_environment' => 's1', 'name' => 'Clean Room S1'],
            ['environment' => 'acque', 'sub_environment' => null, 'name' => 'Sezione Acque'],
        ] as $index => $sectionData) {
            $section = MonitoringSection::query()->create([
                'code' => 'sezione-immagine-'.$index,
                'name' => $sectionData['name'],
                'environment' => $sectionData['environment'],
                'sub_environment' => $sectionData['sub_environment'],
                'is_active' => true,
            ]);

            $this->actingAs($admin)->get(route('monitoraggi.index', [
                'view' => 'gestione-sezioni',
                'env' => $sectionData['environment'],
                'sub' => $sectionData['sub_environment'],
            ]))
                ->assertOk()
                ->assertSee('name="images[]"', false)
                ->assertSee('multiple', false);

            $this->patch(route('monitoraggi.sections.update', $section), [
                'name' => $section->name,
                'code' => $section->code,
                'images' => [UploadedFile::fake()->image('sezione.jpg', 120, 80)],
            ])->assertSessionHasNoErrors()
                ->assertRedirect();

            $imagePath = $section->images()->value('image_path');

            $this->assertNotNull($imagePath);
            Storage::disk('public')->assertExists($imagePath);

            $this->actingAs($operator)->get(route('monitoraggi.index', [
                'view' => 'nuovo',
                'env' => $sectionData['environment'],
                'sub' => $sectionData['sub_environment'],
            ]))
                ->assertOk()
                ->assertSee(Storage::disk('public')->url($imagePath), false)
                ->assertSee($sectionData['name'], false)
                ->assertSee($sectionData['environment'] === 'clean_room' ? 'Visualizza foto clean room' : 'Visualizza foto sezione acque', false);
        }
    }
}
