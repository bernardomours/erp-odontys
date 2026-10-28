<?php

namespace App\Livewire\Concerns;

use App\Models\Installment;
use App\Models\Revenue;
use App\Models\TreatmentPlanItem;
use App\Support\RecebimentoParcial;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Receber um valor abatendo o saldo de uma entrada.
 *
 * A clínica lança o tratamento inteiro e o paciente paga conforme os
 * procedimentos acontecem — R$ 550 na primeira visita, R$ 150 na segunda, e
 * assim por diante. Marcar a parcela como paga é tudo-ou-nada e não servia.
 *
 * **Fica num trait porque mora em duas telas.** A tela da entrada (Financeiro)
 * é onde a tesouraria confere; a tela do orçamento é onde a dentista já está,
 * marcando o que foi feito. Mandá-la trocar de tela para registrar o que
 * acabou de receber é o tipo de caminho que não se percorre, e aí o pagamento
 * não entra no sistema. Duas cópias divergiriam no primeiro ajuste — e o que
 * divergiria é conta de dinheiro.
 *
 * O componente precisa expor `revenueDoRecebimento()`.
 */
trait RegistraRecebimento
{
    public bool $recebendo = false;

    public $valorRecebido = '';

    public $dataRecebimento = '';

    /** Ids dos itens do orçamento marcados na tela de receber. */
    public array $itensSelecionados = [];

    /** A entrada cujo saldo este componente abate — null quando ainda não existe. */
    abstract protected function revenueDoRecebimento(): ?Revenue;

    public function abrirRecebimento(): void
    {
        $revenue = $this->revenueDoRecebimento();

        abort_if(! $revenue, 404);

        $this->authorize('update', $revenue);

        $this->resetErrorBag();
        $this->itensSelecionados = [];
        $this->valorRecebido = '';
        $this->dataRecebimento = now()->toDateString();
        $this->recebendo = true;
    }

    public function cancelarRecebimento(): void
    {
        $this->recebendo = false;
        $this->resetErrorBag();
    }

    /**
     * Os procedimentos do orçamento que ainda não foram pagos.
     *
     * Só existe quando a entrada nasceu de um orçamento. Marcar os itens é o
     * caminho natural: o valor que entrou é a soma do que foi feito, e é assim
     * que a clínica chega no número.
     */
    #[Computed]
    public function itensEmAberto()
    {
        return $this->revenueDoRecebimento()?->treatmentPlan?->items()
            ->whereNull('paid_installment_id')
            ->orderBy('id')
            ->get() ?? collect();
    }

    /** Marcar procedimento soma o valor sozinho — ela não precisa fazer a conta. */
    public function updatedItensSelecionados(): void
    {
        $soma = $this->itensEmAberto
            ->whereIn('id', $this->itensSelecionados)
            ->sum(fn ($item) => (float) $item->total);

        if ($soma > 0) {
            $this->valorRecebido = number_format($soma, 2, '.', '');
        }
    }

    public function registrarRecebimento(): void
    {
        $revenue = $this->revenueDoRecebimento();

        abort_if(! $revenue, 404);

        $this->authorize('update', $revenue);

        $this->validate([
            'valorRecebido' => 'required|numeric|min:0.01',
            'dataRecebimento' => 'required|date',
        ], [
            'valorRecebido.required' => 'Informe o valor recebido.',
            'valorRecebido.min' => 'O valor recebido precisa ser maior que zero.',
        ], [
            'valorRecebido' => 'valor recebido',
            'dataRecebimento' => 'data',
        ]);

        try {
            $quitadas = RecebimentoParcial::receber(
                $revenue,
                (float) $this->valorRecebido,
                $this->dataRecebimento,
                Auth::id(),
            );
        } catch (\InvalidArgumentException $e) {
            // Receber mais que o saldo é o erro que estraga a conta.
            $this->addError('valorRecebido', $e->getMessage());

            return;
        }

        $this->marcarItensComoPagos($quitadas->last());

        unset($this->itensEmAberto);

        $this->recebendo = false;
        session()->flash('status', 'Recebimento registrado.');
    }

    /**
     * Amarra os procedimentos escolhidos à parcela que acabou de ser quitada.
     *
     * Sem isso a tela voltaria a oferecer os mesmos procedimentos na visita
     * seguinte, e cobrar a mesma restauração duas vezes é o erro mais fácil de
     * cometer aqui.
     *
     * Os ids vêm do navegador, então cada um é reconferido contra os itens em
     * aberto **deste** orçamento antes de gravar — não basta existir.
     */
    private function marcarItensComoPagos(?Installment $parcela): void
    {
        if (! $parcela || $this->itensSelecionados === []) {
            return;
        }

        $this->itensEmAberto
            ->whereIn('id', $this->itensSelecionados)
            ->each(fn (TreatmentPlanItem $item) => $item
                // Fora do `fillable` de propósito: é vínculo de dinheiro, não
                // campo de formulário.
                ->forceFill(['paid_installment_id' => $parcela->id])
                ->save());
    }
}
