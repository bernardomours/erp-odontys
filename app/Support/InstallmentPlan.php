<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Monta o plano de parcelas de um lançamento: quanto e quando cada uma vence.
 *
 * Só calcula — quem grava é quem chama. Isso mantém a regra testável sem banco e faz
 * Entradas, Saídas, faturamento de agendamento e compras usarem exatamente a mesma conta.
 */
class InstallmentPlan
{
    /**
     * @param  float  $total  valor total do lançamento
     * @param  int  $count  em quantas parcelas dividir (incluindo a entrada, se houver)
     * @param  float|null  $downPayment  sinal/entrada; em branco, parcelamento simples
     * @param  string|CarbonImmutable|null  $firstDueDate  vencimento da 1ª parcela (padrão: hoje)
     * @return array<int, array{number: int, total: int, amount: float, due_date: string}>
     */
    public static function build(
        float $total,
        int $count = 1,
        ?float $downPayment = null,
        string|CarbonImmutable|null $firstDueDate = null,
    ): array {
        if ($total <= 0) {
            throw new InvalidArgumentException('O valor total precisa ser maior que zero.');
        }

        if ($count < 1) {
            throw new InvalidArgumentException('O lançamento precisa de ao menos uma parcela.');
        }

        $downPayment = $downPayment && $downPayment > 0 ? round($downPayment, 2) : null;

        if ($downPayment !== null && $downPayment >= $total) {
            throw new InvalidArgumentException('A entrada não pode ser maior ou igual ao total.');
        }

        // Com entrada e uma parcela só, não há saldo a dividir — a entrada seria o total.
        if ($downPayment !== null && $count < 2) {
            throw new InvalidArgumentException('Com entrada, o lançamento precisa de pelo menos duas parcelas.');
        }

        $base = $firstDueDate
            ? CarbonImmutable::parse($firstDueDate)->startOfDay()
            : CarbonImmutable::now()->startOfDay();

        $amounts = $downPayment !== null
            ? array_merge([$downPayment], static::split($total - $downPayment, $count - 1))
            : static::split($total, $count);

        $parcelas = [];

        foreach ($amounts as $index => $amount) {
            $parcelas[] = [
                'number' => $index + 1,
                'total' => $count,
                'amount' => $amount,
                'due_date' => static::addMonthsKeepingDay($base, $index)->toDateString(),
            ];
        }

        return $parcelas;
    }

    /**
     * Divide o valor em N parcelas iguais e joga a diferença de centavos na última.
     *
     * R$ 100 em 3x vira 33,33 + 33,33 + 33,34. Sem isso a soma das parcelas não bate com o
     * total do lançamento e o relatório fecha errado por alguns centavos — que é justamente
     * o tipo de diferença que ninguém acha depois.
     *
     * @return array<int, float>
     */
    private static function split(float $amount, int $count): array
    {
        $cents = (int) round($amount * 100);
        $base = intdiv($cents, $count);

        $parcelas = array_fill(0, $count, $base);
        $parcelas[$count - 1] += $cents - ($base * $count);

        // (float) explícito: em PHP a divisão exata devolve int (60000/100 === 600), e o tipo
        // de retorno declarado é float — sem o cast o array vem com tipos misturados.
        return array_map(fn (int $c) => (float) ($c / 100), $parcelas);
    }

    /**
     * Soma meses preservando o dia do vencimento. Carbon->addMonths() faz overflow (31/01 +
     * 1 mês vira 03/03); aqui o dia é preso ao último do mês, então 31/01 vence 28/02.
     */
    private static function addMonthsKeepingDay(CarbonImmutable $base, int $months): CarbonImmutable
    {
        if ($months === 0) {
            return $base;
        }

        $target = $base->addMonthsNoOverflow($months);

        return $target->day(min($base->day, $target->daysInMonth));
    }
}
