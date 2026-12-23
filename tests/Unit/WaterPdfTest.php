<?php

namespace Tests\Unit;

use App\Models\MicrobiologicalCheck;
use App\Models\MicrobiologicalCheckPhaseState;
use App\Models\MicrobiologicalCheckPoint;
use App\Models\MonitoringSection;
use App\Models\SamplingPoint;
use App\Models\SamplingSession;
use App\Services\WaterPdf;
use RuntimeException;
use setasign\Fpdi\PdfParser\PdfParser;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfReader\PdfReader;
use Tests\TestCase;

class WaterPdfTest extends TestCase
{
    public function test_it_overlays_fields_and_converts_units_without_overwriting_historical_values(): void
    {
        $check = $this->check([
            'facility_name' => 'Stabilimento A',
            'sampled_time' => '09:35:00',
            'operator_name' => 'Campionatore Test',
            'membrane_lot' => 'MEM-123',
            'bottle_sterilization_lot' => 'STER-123',
            'r2a_agar_lot' => 'R2A-123',
            'r2a_agar_expires_on' => '2027-01-31',
            'r2a_incubator_code' => 'INC-123',
            'r2a_incubation_started_on' => '2026-12-20',
            'incubation_started_signature' => 'Firma Inizio',
            'incubation_finished_signature' => 'Firma Fine',
            'cq_operator_name' => 'Operatore CQ',
            'notes' => 'Commento della sezione',
        ]);
        $check->setRelation('pointResults', (new MicrobiologicalCheckPoint)->newCollection([
            $this->pointResult('P-1', 1, [
                'aerobic_plate_cfu' => 135,
                'r2a_cfu_per_ml' => 1.35,
                'aerobic_cfu_per_ml' => 999,
                'coliform_plate_cfu' => 8,
                'coliform_confirmed_cfu' => 2,
                'coliform_cfu_per_ml' => 0.02,
                'pseudomonas_cfu_per_100ml' => 37,
                'pseudomonas_cfu_per_ml' => 99,
                'enterococci_cfu_per_ml' => 0,
                'ph_value' => 7.2,
                'appearance_result' => 'conforme',
                'final_result' => 'non_conforme',
            ]),
        ]));
        $session = new SamplingSession(['closed_at' => '2026-12-23 10:00:00']);
        $reader = $this->reader(app(WaterPdf::class)->render($check, $session));
        $page = $reader->getPage(1);
        $content = $page->getContentStream();

        $this->assertSame(1, $reader->getPageCount());
        $this->assertEqualsWithDelta(841.92, $page->getWidthAndHeight()[0], 0.01);
        $this->assertEqualsWithDelta(595.32, $page->getWidthAndHeight()[1], 0.01);
        $this->assertStringContainsString('/TPL0 Do', $content);
        foreach ([
            'Stabilimento A', '20/12/2026 09:35', 'Campionatore Test', 'MEM-123',
            'STER-123', 'R2A-123', '31/01/2027', 'INC-123', '20/12/2026',
            'Firma Inizio', 'Firma Fine', 'Operatore CQ', 'Commento della sezione',
            '23/12/2026', 'P-1', '1.35', '37', '7.2',
        ] as $text) {
            $this->assertStringContainsString('('.$text.') Tj', $content);
        }
        $this->assertStringNotContainsString('(999) Tj', $content);
        $this->assertStringNotContainsString('(99) Tj', $content);
        $this->assertMatchesRegularExpression('/BT 30\d\.\d{2} [\d.]+ Td \(2\) Tj/', $content);
        $this->assertMatchesRegularExpression('/BT 61\d\.\d{2} [\d.]+ Td \(0\) Tj/', $content);
        $this->assertStringContainsString('691.00 273.32 m 693.80 270.52 l', $content);
        $this->assertStringContainsString('754.80 264.68 m 757.60 261.88 l', $content);
    }

    public function test_facility_is_derived_from_the_water_section_instead_of_the_saved_free_text(): void
    {
        foreach ([
            'Acque PW S1' => 'S1',
            'Acque PW S1b' => 'S1b',
            'Acque PW S2 - S3 - S5' => 'S2-S3-S5',
            'Acque PW S4' => 'S4',
            'S1' => 'S1',
            'S1b' => 'S1b',
            'S2 - S3 - S5' => 'S2-S3-S5',
            'S4' => 'S4',
            "Acque\u{00A0}PW\u{00A0}S1" => 'S1',
            "Acque PW S2\u{202F}-\u{202F}S3\u{202F}-\u{202F}S5" => 'S2-S3-S5',
        ] as $sectionName => $facility) {
            $check = $this->check(['facility_name' => 'Valore precedente']);
            $check->section->name = $sectionName;
            $content = $this->reader(app(WaterPdf::class)->render($check, null))->getPage(1)->getContentStream();

            $this->assertStringContainsString('('.$facility.') Tj', $content);
            $this->assertStringNotContainsString('(Valore precedente) Tj', $content);
        }
    }

    public function test_it_repeats_the_original_template_every_ten_results_in_point_order(): void
    {
        $check = $this->check();
        $check->section->name = 'Acque PW S1b';
        $results = [];
        for ($number = 11; $number >= 1; $number--) {
            $results[] = $this->pointResult(sprintf('W%02d', $number), $number, ['aerobic_cfu_per_ml' => 17]);
        }
        $check->setRelation('pointResults', (new MicrobiologicalCheckPoint)->newCollection($results));

        $reader = $this->reader(app(WaterPdf::class)->render($check, null));
        $this->assertSame(2, $reader->getPageCount());
        $first = $reader->getPage(1)->getContentStream();
        $second = $reader->getPage(2)->getContentStream();
        $this->assertStringContainsString('(W01) Tj', $first);
        $this->assertStringContainsString('(W10) Tj', $first);
        $this->assertStringNotContainsString('(W11) Tj', $first);
        $this->assertStringContainsString('(W11) Tj', $second);
        $this->assertStringNotContainsString('(W10) Tj', $second);
        $this->assertStringContainsString('(17) Tj', $second);
        $this->assertStringNotContainsString('(Pag.', $first);
        $this->assertStringNotContainsString('(Pag.', $second);
        $this->assertStringContainsString('/TPL0 Do', $second);
        $this->assertStringContainsString('(S1b) Tj', $first);
        $this->assertStringContainsString('(S1b) Tj', $second);
    }

    public function test_an_empty_historical_check_has_no_invented_results_or_signatures(): void
    {
        $check = $this->check(['operator_name' => 'Solo Campionatore']);
        $content = $this->reader(app(WaterPdf::class)->render($check, null))->getPage(1)->getContentStream();

        $this->assertSame(1, substr_count($content, '(Solo Campionatore) Tj'));
        $this->assertStringNotContainsString('(0) Tj', $content);
        $this->assertStringNotContainsString(' m ', $content);
    }

    public function test_it_reports_text_overflow_instead_of_truncating_the_comment(): void
    {
        $check = $this->check(['notes' => str_repeat('Commento molto lungo ', 1000)]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Un campo supera lo spazio disponibile');

        app(WaterPdf::class)->render($check, null);
    }

    private function check(array $attributes = []): MicrobiologicalCheck
    {
        $check = new MicrobiologicalCheck(array_merge(['sampled_on' => '2026-12-20'], $attributes));
        $check->setRelation('section', new MonitoringSection(['name' => 'Acque', 'environment' => 'acque']));
        $check->setRelation('pointResults', (new MicrobiologicalCheckPoint)->newCollection());
        $check->setRelation('phaseStates', (new MicrobiologicalCheckPhaseState)->newCollection());

        return $check;
    }

    private function pointResult(string $code, int $order, array $attributes): MicrobiologicalCheckPoint
    {
        $result = new MicrobiologicalCheckPoint($attributes);
        $result->setRelation('point', new SamplingPoint([
            'legacy_code' => $code, 'title' => 'Punto disattivato', 'sort_order' => $order,
            'is_active' => false, 'water_analyses' => [],
        ]));

        return $result;
    }

    private function reader(string $pdf): PdfReader
    {
        return new PdfReader(new PdfParser(StreamReader::createByString($pdf)));
    }
}
