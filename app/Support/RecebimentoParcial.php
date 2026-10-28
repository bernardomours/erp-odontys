<?php

namespace App\Support;

use App\Models\Installment;
use App\Models\Revenue;
use Illuminate\Support\Facades\DB;

/**
 * Receber um valor qualquer abatendo o saldo de uma entrada.
 *
 * O caso que trouxe isto: a clínica lança o tratamento inteiro (R$ 1.600) e o
 * paciente paga conforme os procedimentos acontecem — R$ 550 hoje, o resto
 * depois. Sem isto só dava para marcar a parcela inteira como paga, então não
 * havia como registrar os 550: ou cobrava 1.600, ou não registrava nada.
 *
 * **Receber divide a parcela, em vez de marcá-la "parcialmente paga".** O
 * projeto tem um princípio do qual tudo depende — o dinheiro mora na parcela, e
 * a soma das parcelas fecha com o total do lançamento. Dividir preserva isso:
 *
 *     antes    1 parcela de 1.600,00  (a vencer)
 *     depois   1 parcela de   550,00  (paga, hoje)
 *              1 parcela de 1.050,00  (a vencer)
 *
 * Um campo "valor recebido" com estado "parcialmente paga" seria o caminho
 * oposto: dashboard, relatório em PDF, fluxo de caixa e as listagens de
 * Entradas e Saídas **todos somam parcelas**, e cada um deles passaria a
 * precisar saber que parte de uma parcela conta e parte não. Cinco lugares para
 * divergir no primeiro ajuste. Assim, nenhum deles muda.
 */
class RecebimentoParcial
{
    /**
     * Abate `$valor` do saldo da entrada e devolve as parcelas quitadas agora.
     *
     * Consome as parcelas em aberto da mais antiga para a mais nova: quem paga
     * por cima quita primeiro o que venceu antes, que é como cobrança funciona.
     * A última alcançada é dividida, se o valor não a cobrir por inteiro.
     *
     * @return \Illuminate\Support\Collection<int, Installment>
     */
    public static function receber(
        Revenue $revenue,
        float $valor,
        ?string $data = null,
        ?int $userId = null,
    ): \Illuminate\Support\Collection {
        $valor = round($valor, 2);
        $saldo = round($revenue->pendingAmount(), 2);

        if ($valor <= 0) {
            throw new \InvalidArgumentException('O valor recebido precisa ser maior que zero.');
        }

        if ($valor > $saldo) {
            throw new \InvalidArgumentException('O valor recebido é maior que o saldo em aberto.');
        }

        $data ??= now()->toDateString();

        return DB::transaction(function () use ($revenue, $valor, $saldo, $data, $userId) {
            $quitadas = collect();
            $restante = $valor;

            /*
             * Antes de dividir qualquer coisa: isto é um parcelamento combinado
             * ou uma conta aberta?
             *
             * Conta aberta nasce com uma parcela só — o tratamento inteiro a
             * receber — e vai se partindo a cada visita. Parcelamento combinado
             * nasce com N parcelas acertadas com o paciente, e um recebimento
             * parcial no meio dele não desfaz o que foi combinado.
             *
             * A pergunta tem que ser feita aqui, porque depois da divisão as
             * duas situações ficam idênticas: várias parcelas de valores
             * diferentes.
             */
            $contaAberta = $revenue->isContaAberta()
                || $revenue->installments()->count() === 1;

            $pendentes = $revenue->installments()
                ->pending()
                ->orderBy('due_date')
                ->orderBy('number')
                ->get();

            foreach ($pendentes as $parcela) {
                if ($restante <= 0) {
                    break;
                }

                $desta = round((float) $parcela->amount, 2);

                if ($restante >= $desta) {
                    $parcela->markAsPaid($data, $userId);
                    $quitadas->push($parcela);
                    $restante = round($restante - $desta, 2);

                    continue;
                }

                /*
                 * O valor não cobre esta parcela: ela vira duas. A paga nasce
                 * com o vencimento da original, não com a data de hoje — o
                 * vencimento é quando era para pagar, e isso não muda porque o
                 * dinheiro entrou antes ou depois.
                 */
                $paga = $revenue->installments()->create([
                    'clinic_id' => $revenue->clinic_id,
                    'number' => $parcela->number,
                    'total' => $parcela->total,
                    'amount' => $restante,
                    'due_date' => $parcela->due_date,
                    'status' => 'paid',
                    'payment_date' => $data,
                    'paid_by' => $userId,
                ]);

                $parcela->update(['amount' => round($desta - $restante, 2)]);

                $quitadas->push($paga);
                $restante = 0;
            }

            self::renumerar($revenue);
            $revenue->recalculateStatus();

            /*
             * O rótulo vira mentira depois de dividir: "À vista" com duas
             * parcelas. Mas "Parcelado em 4x" também é mentira, e pior — o
             * paciente não combinou parcelamento nenhum, e o número crescia a
             * cada visita, reescrevendo na listagem (e no PDF do orçamento,
             * em "Condições de pagamento") uma condição que nunca existiu.
             *
             * Conta aberta tem nome próprio: `Conforme o tratamento`. Quantos
             * recebimentos já houve **não** entra aqui — é número que muda, e
             * condição de pagamento é o que foi acertado. Quem quiser mostrar a
             * contagem deriva de `paidInstallmentsCount()` na hora de exibir.
             */
            $atributos = ['installments_count' => $revenue->installments()->count()];

            if ($contaAberta) {
                $atributos['payment_plan'] = Revenue::CONDICAO_CONFORME_TRATAMENTO;
            }

            $revenue->forceFill($atributos)->saveQuietly();

            return $quitadas;
        });
    }

    /**
     * Renumera as parcelas por vencimento depois de uma divisão.
     *
     * Sem isto a listagem mostra duas parcelas "1/1": o número e o total são
     * colunas, não contagem na hora, justamente para a listagem não fazer N+1.
     */
    private static function renumerar(Revenue $revenue): void
    {
        $parcelas = $revenue->installments()
            ->orderBy('due_date')
            /*
             * Empate de vencimento é o caso normal aqui: a divisão deixa as
             * duas metades com a data da original. Desempatar por id colocava
             * a **paga** depois da que sobrou em aberto — "1/2 em aberto,
             * 2/2 paga", que se lê ao contrário do que aconteceu. Quitada
             * primeiro.
             */
            ->orderByRaw("CASE WHEN status = 'paid' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $total = $parcelas->count();

        foreach ($parcelas as $i => $parcela) {
            $parcela->forceFill([
                'number' => $i + 1,
                'total' => $total,
            ])->saveQuietly();
        }
    }
}
