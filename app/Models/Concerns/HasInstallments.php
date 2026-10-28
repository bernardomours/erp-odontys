<?php

namespace App\Models\Concerns;

use App\Models\Installment;
use App\Support\InstallmentPlan;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * O que Revenue e Expense compartilham por serem lançamentos parcelados.
 */
trait HasInstallments
{
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('number');
    }

    /**
     * Recria o plano de parcelas do lançamento. Usado no create e ao editar valor/parcelas —
     * as parcelas anteriores são substituídas, então quem chama precisa ter decidido que
     * pode perder o que já foi quitado (as telas bloqueiam isso quando há parcela paga).
     */
    public function generateInstallments(
        int $count = 1,
        ?float $downPayment = null,
        ?string $firstDueDate = null,
    ): void {
        $this->installments()->delete();

        foreach (InstallmentPlan::build((float) $this->total_amount, $count, $downPayment, $firstDueDate) as $parcela) {
            $this->installments()->create([
                'clinic_id' => $this->clinic_id,
                'number' => $parcela['number'],
                'total' => $parcela['total'],
                'amount' => $parcela['amount'],
                'due_date' => $parcela['due_date'],
                'status' => 'pending',
            ]);
        }

        $this->recalculateStatus();
    }

    /**
     * O status do lançamento é derivado: só está quitado quando todas as parcelas estiverem.
     * Gravado na coluna pra evitar N+1 nas listagens, mas nunca definido à mão.
     */
    public function recalculateStatus(): void
    {
        $pendentes = $this->installments()->pending()->count();

        $novo = $pendentes === 0 && $this->installments()->exists() ? 'paid' : 'pending';

        if ($this->status !== $novo) {
            $this->forceFill(['status' => $novo])->saveQuietly();
        }
    }

    public function paidAmount(): float
    {
        return (float) $this->installments()->paid()->sum('amount');
    }

    public function pendingAmount(): float
    {
        return (float) $this->installments()->pending()->sum('amount');
    }

    /** Quando o lançamento termina de ser pago — o vencimento da última parcela em aberto. */
    public function lastDueDate(): ?string
    {
        return $this->installments()->max('due_date');
    }

    public function hasPaidInstallment(): bool
    {
        return $this->installments()->paid()->exists();
    }

    /**
     * Quantos pagamentos já entraram.
     *
     * Uma parcela quitada é uma linha de pagamento na tela, então contar
     * parcelas pagas é contar o que a pessoa vê — e não exige coluna nova nem
     * tabela de recebimentos.
     */
    public function paidInstallmentsCount(): int
    {
        return $this->installments()->paid()->count();
    }
}
