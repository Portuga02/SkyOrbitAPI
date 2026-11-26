<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function generate(Request $request, string $reportType)
    {
        $data = $request->validate([
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $patient = ! empty($data['patient_id'])
            ? Patient::with('dependents')->find($data['patient_id'])
            : null;

        $titulo = strtoupper($reportType);
        $nomePaciente = $patient?->name ?? 'Geral';
        $cpf = $patient?->cpf ?? 'Não informado';
        $convenio = $patient?->insurance ?? 'Particular';
        $dataEmissao = now()->format('d/m/Y H:i');

        // Gera um PDF mínimo válido (sem precisar instalar pacote externo agora)
        $linhas = [
            "SKYORBIT - GUIA / RELATORIO ({$titulo})",
            "Data de Emissao: {$dataEmissao}",
            "Paciente: {$nomePaciente}",
            "CPF: {$cpf}",
            "Convenio: {$convenio}",
            "Profissional: " . $request->user()->name,
        ];

        $pdfContent = $this->buildSimplePdf($linhas);
        $fileName = "reports/{$reportType}_" . now()->format('Ymd_His') . ".pdf";
        Storage::disk('public')->put($fileName, $pdfContent);

        return response()->json([
            'url' => asset("storage/{$fileName}"),
        ]);
    }

    private function buildSimplePdf(array $lines): string
    {
        $textStream = "BT\n/F1 12 Tf\n50 750 Td\n18 TL\n";
        foreach ($lines as $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $line));
            $textStream .= "({$safe}) Tj\nT*\n";
        }
        $textStream .= "ET";

        $objects = [];
        $objects[] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj";
        $objects[] = "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj";
        $objects[] = "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj";
        $objects[] = "4 0 obj << /Length " . strlen($textStream) . " >> stream\n{$textStream}\nendstream endobj";
        $objects[] = "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj . "\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}