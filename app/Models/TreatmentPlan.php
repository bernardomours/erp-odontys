<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * O orçamento apresentado ao paciente: o que vai ser feito, por quanto e até quando a
 * proposta vale. Aprovado, vira uma entrada parcelada no financeiro.
 */
class TreatmentPlan extends Model
{
    protected $fillable = [
        'clinic_id',
        'customer_id',
        'user_id',
        'number',
        'status',
        'valid_until',
        'items_total',
        'discount_amount',
        'total_amount',
        'notes',
        'approved_at',
        'revenue_id',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'approved_at' => 'datetime',
            'items_total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'number' => 'integer',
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

    public function revenue(): BelongsTo
    {
        return $this->belongsTo(Revenue::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TreatmentPlanItem::class)->orderBy('id');
    }

    /**
     * Próximo número da clínica. Chamar dentro da transação de criação — a unique em
     * (clinic_id, number) garante que uma corrida falhe alto em vez de duplicar em silêncio.
     */
    public static function nextNumberFor(int $clinicId): int
    {
        return (int) static::where('clinic_id', $clinicId)->max('number') + 1;
    }

    /**
     * Soma os itens e aplica o desconto. Persistido no pai pra listagem e PDF lerem um
     * número só, mas nunca definido à mão — no molde do recalculateStatus() das parcelas.
     */
    public function recalculateTotals(): void
    {
        $itens = (float) $this->items()->sum('total');
        $desconto = min((float) $this->discount_amount, $itens);

        $this->forceFill([
            'items_total' => $itens,
            'discount_amount' => $desconto,
            'total_amount' => $itens - $desconto,
        ])->save();
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Vencido é calculado na hora, não persistido: não precisa de cron e não tem como
     * dessincronizar. Mesma escolha do Expense::isOverdue().
     */
    public function isExpired(): bool
    {
        return $this->status === 'draft'
            && $this->valid_until !== null
            && $this->valid_until->isPast();
    }

    /** O que a tela mostra — 'expired' não existe no banco, sai da data. */
    public function effectiveStatus(): string
    {
        return $this->isExpired() ? 'expired' : $this->status;
    }

    public function statusLabel(): string
    {
        return match ($this->effectiveStatus()) {
            'draft' => 'Em aberto',
            'approved' => 'Aprovado',
            'rejected' => 'Recusado',
            'expired' => 'Vencido',
            default => $this->status,
        };
    }

    /** Quantos itens já viraram atendimento concluído — a leitura de "andamento". */
    public function progress(): array
    {
        $itens = $this->items()->with('patientSchedule:id,status')->get();

        return [
            'total' => $itens->count(),
            'done' => $itens->filter(fn (TreatmentPlanItem $item) => $item->isDone())->count(),
        ];
    }
}
