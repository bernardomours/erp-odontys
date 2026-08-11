<?php

namespace App\Support;

use App\Models\Clinic;
use App\Models\Installment;
use App\Models\PatientSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Os números do mês de uma clínica — a mesma fonte para o dashboard na tela e para o PDF
 * exportado. Duplicar esses cálculos nos dois lugares garantiria que um dia divergissem.
 */
class MonthlyReport
{
    private Carbon $start;

    private Carbon $end;

    public function __construct(
        public readonly Clinic $clinic,
        public readonly string $month,
    ) {
        $this->start = Carbon::parse($month . '-01')->startOfMonth();
        $this->end = $this->start->copy()->endOfMonth();
    }

    public function label(): string
    {
        return $this->start->locale('pt_BR')->translatedFormat('F \d\e Y');
    }

    /** @return array{0: string, 1: string} */
    public function bounds(): array
    {
        return [$this->start->toDateString(), $this->end->toDateString()];
    }

    /**
     * Tudo aqui soma PARCELAS, não lançamentos — é o que faz o fluxo de caixa ficar certo:
     * uma venda de R$ 1.200 em 12x entra como R$ 100 no mês, não R$ 1.200 de uma vez.
     *
     * Entradas e saídas são do mês (por data de pagamento da parcela); a receber / a pagar
     * são saldo acumulado em aberto, sem recorte de período — é o que falta entrar ou sair.
     */
    public function cards(): ?array
    {
        if (! $this->clinic->has_financial) {
            return null;
        }

        $noMes = fn () => Installment::where('clinic_id', $this->clinic->id)
            ->paid()
            ->whereBetween('payment_date', $this->bounds());

        $entradas = (float) $noMes()->revenues()->sum('amount');
        $saidas = (float) $noMes()->expenses()->sum('amount');

        $emAberto = fn () => Installment::where('clinic_id', $this->clinic->id)->pending();

        return [
            'entradas' => $entradas,
            'saidas' => $saidas,
            'resultado' => $entradas - $saidas,
            'a_receber' => (float) $emAberto()->revenues()->sum('amount'),
            'a_pagar' => (float) $emAberto()->expenses()->sum('amount'),
        ];
    }

    public function revenueByCategory(): Collection
    {
        return $this->byCategory('revenue');
    }

    public function expenseByCategory(): Collection
    {
        return $this->byCategory('expense');
    }

    /**
     * Também por parcela: a categoria vem do lançamento pai, mas o valor considerado é o da
     * parcela recebida/paga no mês.
     */
    private function byCategory(string $tipo): Collection
    {
        if (! $this->clinic->has_financial) {
            return collect();
        }

        $query = Installment::where('clinic_id', $this->clinic->id)
            ->paid()
            ->whereBetween('payment_date', $this->bounds());

        $parcelas = $tipo === 'revenue'
            ? $query->revenues()->with('revenue.category:id,name')->get()
            : $query->expenses()->with('expense.category:id,name')->get();

        return $parcelas
            ->groupBy(fn (Installment $i) => $i->payable()?->category?->name ?? 'Sem categoria')
            ->map(fn ($group, $name) => ['name' => $name, 'value' => (float) $group->sum('amount')])
            ->sortByDesc('value')
            ->values();
    }

    /**
     * Contagem de atendimentos. No dashboard a leitura é "o que vem pela frente" (a partir de
     * agora); no relatório de um mês fechado isso não faria sentido, então aqui é o mês
     * inteiro, por situação.
     */
    public function appointments(): ?array
    {
        if (! $this->clinic->has_scheduling) {
            return null;
        }

        $noMes = PatientSchedule::where('clinic_id', $this->clinic->id)
            ->whereBetween('schedule_date', [$this->start->copy()->startOfDay(), $this->end->copy()->endOfDay()]);

        return [
            'total' => (clone $noMes)->where('status', '!=', 'Cancelled')->count(),
            'concluidos' => (clone $noMes)->where('status', 'Completed')->count(),
            'cancelados' => (clone $noMes)->where('status', 'Cancelled')->count(),
        ];
    }

    /**
     * Extrato do mês: as parcelas que vencem no período, pagas ou não. Por vencimento (e não
     * por data de lançamento) porque é isso que responde "o que entra e sai neste mês" —
     * mesma lógica da tela de Saídas.
     */
    public function timeline(): Collection
    {
        if (! $this->clinic->has_financial) {
            return collect();
        }

        return Installment::where('clinic_id', $this->clinic->id)
            ->whereBetween('due_date', $this->bounds())
            ->with(['revenue:id,description', 'expense:id,description'])
            ->orderByDesc('due_date')
            ->get()
            ->map(fn (Installment $i) => (object) [
                'type' => $i->isRevenue() ? 'entrada' : 'saida',
                'date' => $i->due_date,
                'description' => $i->payable()?->description ?: ($i->isRevenue() ? 'Entrada' : 'Saída'),
                'installment' => $i->total > 1 ? $i->label() : null,
                'amount' => (float) $i->amount,
                'status' => $i->effectiveStatus(),
            ])
            ->values();
    }
}
