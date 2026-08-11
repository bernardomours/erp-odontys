<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Saída de material do estoque. Hoje nasce do faturamento de um atendimento: os materiais
 * da receita do procedimento são baixados automaticamente.
 */
class ProductConsumption extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'product_id',
        'patient_schedule_id',
        'procedure_id',
        'quantity',
        'consumption_date',
        'reason',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'decimal:3',
            'consumption_date' => 'date',
            'user_id' => 'integer',
        ];
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function patientSchedule(): BelongsTo
    {
        return $this->belongsTo(PatientSchedule::class);
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
