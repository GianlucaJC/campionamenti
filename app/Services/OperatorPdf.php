<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class OperatorPdf
{
    public function render(array $data): string
    {
        $options = new Options;
        $options->set('defaultFont', 'Times-Roman');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('monitoraggi.pdf.operator-check', $data)->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $font = $dompdf->getFontMetrics()->getFont('Times-Roman', 'normal');
        $dompdf->getCanvas()->page_text(413, 69, 'Pag. {PAGE_NUM} di {PAGE_COUNT}', $font, 8, [0, 0, 0]);

        return $dompdf->output();
    }
}
