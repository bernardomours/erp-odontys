<?php

namespace App\Models;

use App\Models\Concerns\HasInstallments;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Revenue extends Model
{
    use HasFactory, HasInstallments, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'clinic_id',
        'patient_schedule_id',
        'user_id',
        'customer_id',
        'description',
        'financial_category_id',
        'total_amount',
        'installments_count',
        'payment_plan',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'customer_id' => 'integer',
            'total_amount' => 'decimal:2',
            'installments_count' => 'integer',
        ];
    }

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

    public function patientSchedule(): BelongsTo
    {
        return $this->belongsTo(PatientSchedule::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class, 'financial_category_id');
    }

    /** O orçamento que gerou esta entrada, quando ela veio de um. */
    public function treatmentPlan(): HasOne
    {
        return $this->hasOne(TreatmentPlan::class);
    }
}
