<?php

namespace App\Services;

use App\Models\MicrobiologicalCheck;
use App\Models\MicrobiologicalCheckPoint;
use App\Models\SamplingSession;
use Carbon\Carbon;
use DateTimeInterface;
use RuntimeException;
use setasign\Fpdi\Fpdi;

class WaterPdf
{
    public function render(MicrobiologicalCheck $check, ?SamplingSession $session): string
    {
        $pdf = new Fpdi('L', 'pt');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetTitle('MOD 114/A - Analisi microbiologica acqua');
        $pdf->setSourceFile(resource_path('pdf/mod-114a-rev5.pdf'));
        $template = $pdf->importPage(1);
        $size = $pdf->getTemplateSize($template);

        $rows = $check->pointResults
            ->sortBy(fn ($result) => $result->point?->sort_order ?? PHP_INT_MAX)
            ->values()
            ->chunk(10);
        if ($rows->isEmpty()) {
            $rows = collect([collect()]);
        }

        $responsible = $check->phaseStates->firstWhere('phase', 'responsible');
        $closedOn = $session?->closed_at ?? ($check->phaseIsSigned('responsible') ? $responsible?->signed_at : null);
        $facility = match (preg_replace('/[\s\p{Z}]+/u', '', mb_strtolower($check->section?->name ?? ''))) {
            's1', 'acquepws1' => 'S1',
            's1b', 'acquepws1b' => 'S1b',
            's2-s3-s5', 'acquepws2-s3-s5' => 'S2-S3-S5',
            's4', 'acquepws4' => 'S4',
            default => $check->facility_name,
        };

        foreach ($rows as $results) {
            $pdf->AddPage('L', [$size['width'], $size['height']]);
            $pdf->useTemplate($template);
            // Hide the page label printed in the original template.
            $pdf->SetFillColor(255);
            $pdf->Rect(625, 49, 48, 9.5, 'F');

            $this->text($pdf, 82, 71, 70, 13, $facility);
            $this->text($pdf, 228, 71, 107, 13, trim($this->date($check->sampled_on).' '.substr((string) $check->sampled_time, 0, 5)));
            $this->text($pdf, 445, 71, 132, 13, $check->membrane_lot);
            $this->text($pdf, 678, 71, 133, 13, $check->bottle_sterilization_lot);
            $this->text($pdf, 89, 87, 246, 13, $check->operator_name);
            $this->text($pdf, 367, 87, 444, 13, $check->sampling_completed_signature);
            $this->text($pdf, 143, 210, 117, 13, $check->incubation_started_signature);
            $this->text($pdf, 141, 226, 119, 13, $check->incubation_finished_signature);

            $media = [
                [264, 80, 'r2a_agar', 'r2a'],
                [346, 152, 'coliform_agar', 'coliform'],
                [500, 108, 'pseudomonas_cn', 'pseudomonas'],
                [610, 137, 'slanetz_bartley', 'enterococci'],
            ];
            foreach ($media as [$x, $width, $lot, $incubation]) {
                $this->text($pdf, $x, 130, $width, 12, $check->{$lot.'_lot'}, 'C');
                $this->text($pdf, $x, 146, $width, 12, $this->date($check->{$lot.'_expires_on'}), 'C');
                $this->text($pdf, $x, 194, $width, 13, $check->{$incubation.'_incubator_code'}, 'C');
                $this->text($pdf, $x, 210, $width, 13, $this->date($check->{$incubation.'_incubation_started_on'}), 'C');
                $this->text($pdf, $x, 226, $width, 13, $this->date($check->{$incubation.'_incubation_finished_on'}), 'C');
            }

            foreach ($results->values() as $index => $result) {
                $this->result($pdf, $result, 319 + $index * 17.76);
            }

            $this->text($pdf, 75, 506, 735, 23, $check->notes, 'L', false);
            $this->text($pdf, 46, 535, 68, 13, $this->date($closedOn));
            $this->text($pdf, 638, 535, 142, 13, $check->cq_operator_name);
        }

        return $pdf->Output('S');
    }

    private function result(Fpdi $pdf, MicrobiologicalCheckPoint $result, float $y): void
    {
        $point = $result->point;
        $title = $point?->legacy_code ?: ($point?->title ?? 'Punto rimosso');
        $this->text($pdf, 30, $y + 1, 46, 15, $title, 'C');

        $values = [
            $result->aerobic_plate_cfu,
            $result->r2a_cfu_per_ml ?? $result->aerobic_cfu_per_ml ?? $result->cfu_count,
            $result->coliform_plate_cfu,
            $result->coliform_confirmed_cfu,
            $this->per100ml($result, 'coliform'),
            $result->pseudomonas_plate_cfu,
            $result->pseudomonas_confirmed_cfu,
            $this->per100ml($result, 'pseudomonas'),
            $result->enterococci_plate_cfu,
            $result->enterococci_confirmed_cfu,
            $this->per100ml($result, 'enterococci'),
            $result->ph_value,
        ];
        $edges = [77.6, 129.2, 180.7, 232.4, 284, 335.5, 387, 438.7, 490.3, 541.9, 593.5, 645.1, 687.1];
        foreach ($values as $column => $value) {
            $this->text($pdf, $edges[$column] + 1, $y + 1, $edges[$column + 1] - $edges[$column] - 2, 15, $value, 'C');
        }

        foreach (['appearance_result' => 692.4, 'final_result' => 756.2] as $field => $x) {
            if (in_array($result->{$field}, ['conforme', 'non_conforme'], true)) {
                $offset = $result->{$field} === 'non_conforme' ? 8.64 : 0;
                $pdf->SetLineWidth(0.6);
                $pdf->Line($x - 1.4, $y + 3 + $offset, $x + 1.4, $y + 5.8 + $offset);
                $pdf->Line($x - 1.4, $y + 5.8 + $offset, $x + 1.4, $y + 3 + $offset);
            }
        }
    }

    private function per100ml(MicrobiologicalCheckPoint $result, string $analysis): ?float
    {
        $historical = $result->{$analysis.'_cfu_per_100ml'};
        if ($historical !== null) {
            return (float) $historical;
        }

        $perMl = $result->{$analysis.'_cfu_per_ml'};

        return $perMl === null ? null : round((float) $perMl * 100, 4);
    }

    private function date(string|DateTimeInterface|null $value): string
    {
        return filled($value) ? Carbon::parse($value)->format('d/m/Y') : '';
    }

    // Coordinates and dimensions are points measured on the original MOD 114/A.
    private function text(Fpdi $pdf, float $x, float $y, float $width, float $height, string|int|float|null $value, string $align = 'L', bool $centerVertically = true): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $text = iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $value);
        if ($text === false) {
            throw new RuntimeException('Impossibile codificare un campo del PDF Acque.');
        }

        for ($fontSize = 8; $fontSize >= 4; $fontSize -= 0.25) {
            $pdf->SetFont('Times', '', $fontSize);
            $lines = [''];
            foreach (explode("\n", str_replace("\r", '', $text)) as $paragraph => $content) {
                if ($paragraph > 0) {
                    $lines[] = '';
                }
                foreach (preg_split('/(\s+)/', $content, -1, PREG_SPLIT_DELIM_CAPTURE) as $word) {
                    $last = array_key_last($lines);
                    if ($pdf->GetStringWidth($lines[$last].$word) > $width && trim($lines[$last]) !== '') {
                        $lines[] = '';
                    }
                    foreach (str_split($word) as $character) {
                        $last = array_key_last($lines);
                        if ($pdf->GetStringWidth($lines[$last].$character) > $width) {
                            $lines[] = '';
                            $last++;
                        }
                        $lines[$last] .= $character;
                    }
                }
            }
            $lineHeight = $fontSize * 1.1;
            if (count($lines) * $lineHeight <= $height) {
                $top = $y + ($centerVertically ? ($height - count($lines) * $lineHeight) / 2 : 0);
                foreach ($lines as $line => $content) {
                    $offset = $align === 'C' ? ($width - $pdf->GetStringWidth(trim($content))) / 2 : 0;
                    $pdf->Text($x + $offset, $top + $line * $lineHeight + $fontSize * 0.85, trim($content));
                }

                return;
            }
        }

        throw new RuntimeException('Un campo supera lo spazio disponibile nel PDF Acque (X='.$x.', Y='.$y.').');
    }
}
