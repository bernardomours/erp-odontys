<?php

namespace App\Models;

use App\Support\Dentition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uma linha do orçamento. Guarda `description` e `unit_price` congelados: se o catálogo for
 * reajustado (ou o procedimento apagado) depois, o que foi apresentado ao paciente continua
 * valendo o que valia.
 */
class TreatmentPlanItem extends Model
{
    protected $fillable = [
        'treatment_plan_id',
        'clinic_id',
        'procedure_id',
        'description',
        'tooth_number',
        'surface',
        'quantity',
        'unit_price',
        'total',
        'patient_schedule_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class);
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function patientSchedule(): BelongsTo
    {
        return $this->belongsTo(PatientSchedule::class);
    }

    /** A parcela que quitou este item, quando o paciente paga conforme o tratamento anda. */
    public function paidInstallment(): BelongsTo
    {
        return $this->belongsTo(Installment::class, 'paid_installment_id');
    }

    public function isScheduled(): bool
    {
        return $this->patient_schedule_id !== null;
    }

    public function isDone(): bool
    {
        return $this->patientSchedule?->status === 'Completed';
    }

    public function isPaid(): bool
    {
        return $this->paid_installment_id !== null;
    }

    /** "Dente 26 · Oclusal", quando o item é por face. */
    public function toothLabel(): ?string
    {
        if (! $this->tooth_number) {
            return null;
        }

        $rotulo = "Dente {$this->tooth_number}";

        return $this->surface
            ? $rotulo . ' · ' . Dentition::surfaceLabel($this->surface, $this->tooth_number)
            : $rotulo;
    }
}
