<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PatientSchedule extends Model
{
    protected $fillable = [
        'clinic_id',
        'user_id',
        'customer_id',
        'procedure_id',
        'tooth_number',
        'schedule_date',
        'duration_minutes',
        'notes',
        'status',
        'clinical_evolution',
        'clinical_photos',
    ];

    protected $casts = [
        'schedule_date' => 'datetime',
        'duration_minutes' => 'integer',
        'clinical_photos' => 'array',
    ];

    /**
     * `withTrashed`: registro histórico continua mostrando de quem é, mesmo com o paciente na
     * lixeira. Sem isso a relação volta null e toda tela que lê `->customer->name` quebra.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function endsAt(): Carbon
    {
        return $this->schedule_date->copy()->addMinutes($this->duration_minutes);
    }

    public function revenue(): HasOne
    {
        return $this->hasOne(Revenue::class);
    }

    public function toothRecords(): HasMany
    {
        return $this->hasMany(ToothRecord::class);
    }

    public function productConsumptions(): HasMany
    {
        return $this->hasMany(ProductConsumption::class);
    }

    /** O item de orçamento que originou este agendamento, quando veio de um. */
    public function treatmentPlanItem(): HasOne
    {
        return $this->hasOne(TreatmentPlanItem::class);
    }

    /**
     * O atendimento já foi pago dentro de um orçamento aprovado — faturar de novo criaria
     * uma segunda entrada para o mesmo dinheiro.
     */
    public function billedInTreatmentPlan(): ?TreatmentPlan
    {
        $plan = $this->treatmentPlanItem?->treatmentPlan;

        return $plan?->isApproved() ? $plan : null;
    }
}