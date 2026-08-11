<?php

namespace App\Http\Controllers;

use App\Models\TreatmentPlan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

/**
 * O orçamento impresso — o único artefato do sistema que sai da clínica na mão do paciente.
 */
class TreatmentPlanPdfController extends Controller
{
    public function __invoke(TreatmentPlan $treatmentPlan)
    {
        $user = Auth::user();

        // A clínica sai do próprio plano; não há parâmetro de clínica na URL pra forjar.
        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);

        abort_if(! $user->isAdmin() && $user->clinic_id !== $treatmentPlan->clinic_id, 403);

        $treatmentPlan->load(['clinic', 'customer', 'professional', 'items', 'revenue.installments']);

        $pdf = Pdf::loadView('pdf.orcamento', [
            'plan' => $treatmentPlan,
            'clinic' => $treatmentPlan->clinic,
            'customer' => $treatmentPlan->customer,
            'emitidoPor' => $user->name,
        ])->setPaper('a4');

        return $pdf->stream("orcamento-{$treatmentPlan->number}.pdf");
    }
}
