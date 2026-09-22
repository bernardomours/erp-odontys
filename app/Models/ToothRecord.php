<?php

namespace App\Models;

use App\Support\Dentition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Um evento no odontograma: "face X do dente Y passou a estar A tratar/Tratado/Hígido".
 * Nunca é atualizado — cada mudança é uma linha nova, e o estado atual é a mais recente.
 */
class ToothRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'clinic_id',
        'customer_id',
        'user_id',
        'patient_schedule_id',
        'procedure_id',
        'tooth_number',
        'surface',
        'status',
        'notes',
        'performed_at',
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'date',
        ];
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * `withTrashed`: registro histórico continua mostrando de quem é, mesmo com o paciente na
     * lixeira. Sem isso a relação volta null e toda tela que lê `->customer->name` quebra.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function patientSchedule(): BelongsTo
    {
        return $this->belongsTo(PatientSchedule::class);
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    /** Chave que identifica a face no odontograma (dente + face). */
    public function faceKey(): string
    {
        return $this->tooth_number . ':' . ($this->surface ?? 'todo');
    }

    public function statusLabel(): string
    {
        return Dentition::statusLabel($this->status);
    }

    public function surfaceLabel(): string
    {
        return $this->surface
            ? Dentition::surfaceLabel($this->surface, $this->tooth_number)
            : 'Dente inteiro';
    }
}
