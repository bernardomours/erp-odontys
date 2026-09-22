<?php

namespace App\Models;

use App\Models\Concerns\NormalizesZipCode;
use App\Support\Dentition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, NormalizesZipCode, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'clinic_id',
        'name',
        'cpf_cnpj',
        'birth_date',
        'guardian_name',
        'guardian_cpf',
        'guardian_phone',
        'phone',
        'email',
        'zip_code',
        'street',
        'neighborhood',
        'number',
        'complement',
        'city',
        'state',
        'is_active',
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
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function revenues(): HasMany
    {
        return $this->hasMany(Revenue::class);
    }

    public function patientSchedules(): HasMany
    {
        return $this->hasMany(PatientSchedule::class);
    }

    public function toothRecords(): HasMany
    {
        return $this->hasMany(ToothRecord::class);
    }

    public function treatmentPlans(): HasMany
    {
        return $this->hasMany(TreatmentPlan::class)->latest('id');
    }

    public function isMinor(): bool
    {
        return $this->birth_date && $this->birth_date->age < 18;
    }

    /**
     * Qual arcada abrir por padrão no odontograma.
     *
     * Note que isso NÃO usa isMinor(): "menor de 18" é o critério do responsável legal, não o
     * da dentição — aos 16 anos a dentição permanente já está completa. A régua aqui é a
     * clínica: decídua até os 6, mista dos 6 aos 12 (nesse caso abrimos na permanente, que é
     * a que está nascendo), permanente daí em diante. É só a sugestão inicial; a troca fica
     * sempre disponível, porque o caso concreto manda.
     */
    public function suggestedDentition(): string
    {
        if (! $this->birth_date) {
            return Dentition::PERMANENT;
        }

        return $this->birth_date->age < 6
            ? Dentition::DECIDUOUS
            : Dentition::PERMANENT;
    }
}
