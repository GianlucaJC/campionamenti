<?php

namespace App\Http\Controllers;

use App\Models\MonitoringSection;
use App\Services\ProductionPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ProductionPdfRevisionController extends Controller
{
    public function store(Request $request, ProductionPdf $pdf): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0', 'max:4294967295', 'unique:production_pdf_revisions,revision'],
            'revision_date' => ['required', 'date_format:Y-m-d'],
        ], [
            'revision.unique' => 'Questo numero di revisione è già registrato.',
        ]);
        $data['revision'] = (int) $data['revision'];

        $sections = MonitoringSection::query()
            ->where(fn ($query) => $query->where('environment', 'produzione')->orWhereNull('environment'))
            ->where('is_active', true)
            ->with('samplingPoints.department')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $contents = $pdf->render([
            'session' => null,
            'checks' => collect(),
            'sections' => $sections,
            'closedBy' => null,
            'documentRevision' => $data,
        ]);

        DB::table('production_pdf_revisions')->insert([
            'revision' => $data['revision'],
            'revision_date' => $data['revision_date'],
            'pdf_base64' => base64_encode($contents),
            'created_by_user_id' => $request->user()->id,
            'created_by_name' => $request->user()->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('monitoraggi.index', ['view' => 'template-produzione', 'env' => 'produzione'])
            ->with('status', 'Template vuoto generato e revisione registrata.');
    }

    public function download(int $revision): Response
    {
        $record = DB::table('production_pdf_revisions')->where('id', $revision)->first();
        abort_if(! $record, 404);

        $contents = base64_decode($record->pdf_base64, true);
        abort_if($contents === false || ! str_starts_with($contents, '%PDF-'), 500, 'Il PDF della revisione archiviata non è valido.');

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="template-produzione-rev-'.$record->revision.'.pdf"',
        ]);
    }
}
