<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Support\MonthlyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonthlyReportPdfController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'clinic' => ['nullable', 'integer'],
        ]);

        // `clinic` só é aceito de admin; para os demais a clínica é sempre a do usuário,
        // independente do que venha na query string.
        $clinic = $user->isAdmin()
            ? Clinic::find($validated['clinic'] ?? null) ?? Clinic::orderBy('name')->first()
            : $user->clinic;

        abort_if(! $clinic, 404);
        abort_if(! $user->isAdmin() && ! $clinic->has_financial, 403);

        $report = new MonthlyReport($clinic, $validated['month'] ?? now()->format('Y-m'));

        $pdf = Pdf::loadView('pdf.relatorio-mensal', [
            'clinic' => $clinic,
            'report' => $report,
            'cards' => $report->cards(),
            'entradasPorCategoria' => $report->revenueByCategory(),
            'saidasPorCategoria' => $report->expenseByCategory(),
            'atendimentos' => $report->appointments(),
            'movimentacoes' => $report->timeline(),
            'emitidoPor' => $user->name,
        ])->setPaper('a4');

        $nome = 'relatorio-' . $clinic->slug . '-' . $report->month . '.pdf';

        return $pdf->stream($nome);
    }
}
