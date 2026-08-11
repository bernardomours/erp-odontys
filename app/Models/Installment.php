<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uma parcela de uma entrada ou de uma saída. É aqui que mora o dinheiro de verdade:
 * quanto, quando vence e se já foi quitada. O lançamento pai guarda só o total e a forma.
 */
class Installment extends Model
{
    use HasFactory;

    protected $fillable = [
        'clinic_id',
        'revenue_id',
        'expense_id',
        'number',
        'total',
        'amount',
        'due_date',
        'status',
        'payment_date',
        'paid_by',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'total' => 'integer',
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'payment_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // O status do lançamento pai é derivado das parcelas — mantido como coluna pra não
        // virar N+1 nas listagens, mas nunca escrito à mão.
        static::saved(fn (Installment $i) => $i->payable()?->recalculateStatus());
        static::deleted(fn (Installment $i) => $i->payable()?->recalculateStatus());
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function revenue(): BelongsTo
    {
        return $this->belongsTo(Revenue::class);
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** O lançamento a que a parcela pertence — entrada ou saída. */
    public function payable(): Revenue|Expense|null
    {
        return $this->revenue_id ? $this->revenue : $this->expense;
    }

    public function isRevenue(): bool
    {
        return (bool) $this->revenue_id;
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->due_date && $this->due_date->isPast();
    }

    /** Situação efetiva, do jeito que a tela mostra: paga, vencida ou a vencer. */
    public function effectiveStatus(): string
    {
        return match (true) {
            $this->isPaid() => 'paid',
            $this->isOverdue() => 'overdue',
            default => 'upcoming',
        };
    }

    public function label(): string
    {
        return "{$this->number}/{$this->total}";
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', 'paid');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', 'pending')->whereDate('due_date', '<', now()->toDateString());
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', 'pending')->whereDate('due_date', '>=', now()->toDateString());
    }

    public function scopeRevenues(Builder $query): Builder
    {
        return $query->whereNotNull('revenue_id');
    }

    public function scopeExpenses(Builder $query): Builder
    {
        return $query->whereNotNull('expense_id');
    }

    public function markAsPaid(?string $date = null, ?int $userId = null): void
    {
        $this->update([
            'status' => 'paid',
            'payment_date' => $date ?: now()->toDateString(),
            'paid_by' => $userId,
        ]);
    }

    public function markAsPending(): void
    {
        $this->update([
            'status' => 'pending',
            'payment_date' => null,
            'paid_by' => null,
        ]);
    }
}
