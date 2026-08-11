<?php

namespace App\Livewire\Concerns;

use App\Models\Procedure;
use App\Models\ToothRecord;
use App\Models\TreatmentPlan;
use App\Models\TreatmentPlanItem;
use App\Support\Dentition;

/**
 * Os itens do orçamento — a parte que Create e Edit compartilham.
 *
 * O componente precisa expor `resolvedClinicId()` e `customer_id`.
 */
trait ManagesTreatmentPlanItems
{
    /**
     * @var array<int, array{procedure_id: int|string|null, description: string,
     *   tooth_number: string|null, surface: string|null, quantity: string|float,
     *   unit_price: string|float}>
     */
    public array $itens = [];

    public $discount_amount = 0;

    /** Faces do odontograma marcadas para importar, no formato "18:oclusal". */
    public array $pendenciasSelecionadas = [];

    public function adicionarItem(): void
    {
        $this->itens[] = $this->itemVazio();
    }

    public function removerItem(int $indice): void
    {
        unset($this->itens[$indice]);

        $this->itens = array_values($this->itens);
    }

    /** Escolher o procedimento traz nome e preço do catálogo — ambos editáveis depois. */
    public function updatedItens($value, $key): void
    {
        [$indice, $campo] = array_pad(explode('.', (string) $key), 2, null);

        if ($campo !== 'procedure_id' || ! isset($this->itens[(int) $indice])) {
            return;
        }

        $procedure = Procedure::where('clinic_id', $this->resolvedClinicId())->find($value);

        if (! $procedure) {
            return;
        }

        $this->itens[(int) $indice]['description'] = $procedure->name;
        $this->itens[(int) $indice]['unit_price'] = (float) $procedure->base_price;
    }

    public function getProceduresProperty()
    {
        $clinicId = $this->resolvedClinicId();

        return $clinicId
            ? Procedure::where('clinic_id', $clinicId)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'base_price'])
            : collect();
    }

    /**
     * As faces que o odontograma tem como "a tratar" e que ainda não estão no orçamento.
     *
     * Usa a mesma derivação da aba Odontograma — o estado atual de uma face é o registro
     * mais recente dela — porque `tooth_records` é histórico, não estado.
     *
     * @return array<int, array{key: string, tooth: string, surface: string, label: string,
     *   procedure_id: int|null, procedure_name: string|null, base_price: float|null}>
     */
    public function getPendenciasProperty(): array
    {
        if (! $this->customer_id) {
            return [];
        }

        $atual = ToothRecord::where('customer_id', $this->customer_id)
            ->where('clinic_id', $this->resolvedClinicId())
            ->orderBy('created_at')
            ->orderBy('id')
            ->with('procedure:id,name,base_price')
            ->get()
            ->reduce(function (array $estado, ToothRecord $record) {
                $estado[$record->faceKey()] = $record;

                return $estado;
            }, []);

        // Uma face já orçada não volta a aparecer — senão o dentista lançaria o mesmo dente
        // duas vezes sem perceber.
        $jaNoOrcamento = [];

        foreach ($this->itens as $item) {
            if (! empty($item['tooth_number'])) {
                $jaNoOrcamento[$item['tooth_number'] . ':' . ($item['surface'] ?? '')] = true;
            }
        }

        $pendencias = [];

        foreach ($atual as $key => $record) {
            if ($record->status !== 'planned' || isset($jaNoOrcamento[$key])) {
                continue;
            }

            $pendencias[] = [
                'key' => $key,
                'tooth' => $record->tooth_number,
                'surface' => $record->surface,
                'label' => "Dente {$record->tooth_number} · " . $record->surfaceLabel(),
                'procedure_id' => $record->procedure_id,
                'procedure_name' => $record->procedure?->name,
                'base_price' => $record->procedure ? (float) $record->procedure->base_price : null,
            ];
        }

        return $pendencias;
    }

    /** Traz as faces marcadas para dentro do orçamento como itens. */
    public function importarPendencias(): void
    {
        $porChave = collect($this->pendencias)->keyBy('key');

        foreach ($this->pendenciasSelecionadas as $key) {
            $pendencia = $porChave->get($key);

            if (! $pendencia) {
                continue;
            }

            $this->itens[] = [
                'procedure_id' => $pendencia['procedure_id'],
                'description' => $pendencia['procedure_name'] ?? 'Tratamento',
                'tooth_number' => $pendencia['tooth'],
                'surface' => $pendencia['surface'],
                'quantity' => 1,
                'unit_price' => $pendencia['base_price'] ?? 0,
            ];
        }

        $this->pendenciasSelecionadas = [];
    }

    /** Soma dos itens, do jeito que a tela mostra antes de salvar. */
    public function getItensTotalProperty(): float
    {
        return array_reduce(
            $this->itens,
            fn (float $soma, array $item) => $soma + ((float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0)),
            0.0,
        );
    }

    public function getTotalProperty(): float
    {
        return max($this->itensTotal - (float) ($this->discount_amount ?: 0), 0);
    }

    protected function itemVazio(): array
    {
        return [
            'procedure_id' => null,
            'description' => '',
            'tooth_number' => null,
            'surface' => null,
            'quantity' => 1,
            'unit_price' => null,
        ];
    }

    protected function regrasDosItens(): array
    {
        return [
            'itens' => 'required|array|min:1',
            'itens.*.procedure_id' => 'nullable|integer',
            'itens.*.description' => 'required|string|max:255',
            'itens.*.tooth_number' => 'nullable|string|max:3',
            'itens.*.surface' => 'nullable|string|max:20',
            'itens.*.quantity' => 'required|numeric|min:0.01|max:999',
            'itens.*.unit_price' => 'required|numeric|min:0',
            // Desconto maior que a soma dos itens geraria uma entrada negativa e envenenaria
            // o fluxo de caixa — barrado aqui, não só escondido na tela.
            'discount_amount' => 'nullable|numeric|min:0|max:' . $this->itensTotal,
            'notes' => 'nullable|string|max:2000',
            'valid_until' => 'nullable|date',
        ];
    }

    protected function mensagensDosItens(): array
    {
        return [
            'itens.required' => 'Um orçamento precisa de pelo menos um procedimento.',
            'itens.min' => 'Um orçamento precisa de pelo menos um procedimento.',
            'itens.*.description.required' => 'Descreva o procedimento.',
            'itens.*.quantity.required' => 'Informe a quantidade.',
            'itens.*.unit_price.required' => 'Informe o valor.',
            'discount_amount.max' => 'O desconto não pode ser maior que a soma dos procedimentos.',
        ];
    }

    protected function carregarItens(TreatmentPlan $plan): void
    {
        $this->itens = $plan->items
            ->map(fn (TreatmentPlanItem $item) => [
                'id' => $item->id,
                'procedure_id' => $item->procedure_id,
                'description' => $item->description,
                'tooth_number' => $item->tooth_number,
                'surface' => $item->surface,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'scheduled' => $item->isScheduled(),
            ])
            ->all();
    }

    /**
     * Regrava os itens do plano.
     *
     * Cada `procedure_id` vem de propriedade pública e é reconfirmado contra a clínica do
     * plano; dente e face são validados contra `Dentition`, nunca string livre. O
     * `unit_price` é o do formulário (o profissional pode negociar) e fica congelado no item.
     */
    protected function sincronizarItens(TreatmentPlan $plan): void
    {
        $procedimentosValidos = Procedure::where('clinic_id', $plan->clinic_id)->pluck('id')->flip();

        // Itens já agendados não são reescritos: o agendamento aponta pra este id, e trocar a
        // linha por baixo dele deixaria o vínculo apontando pra coisa errada.
        $agendados = $plan->items()->whereNotNull('patient_schedule_id')->pluck('id')->flip();

        $mantidos = [];

        foreach ($this->itens as $item) {
            $id = isset($item['id']) ? (int) $item['id'] : null;

            if ($id && $agendados->has($id)) {
                $mantidos[] = $id;
                continue;
            }

            $procedureId = (int) ($item['procedure_id'] ?? 0);
            $procedureId = $procedureId && $procedimentosValidos->has($procedureId) ? $procedureId : null;

            $tooth = Dentition::isValidTooth($item['tooth_number'] ?? null) ? $item['tooth_number'] : null;
            $surface = $tooth && in_array($item['surface'] ?? null, Dentition::SURFACES, true)
                ? $item['surface']
                : null;

            $quantidade = (float) $item['quantity'];
            $valorUnitario = (float) $item['unit_price'];

            $dados = [
                'clinic_id' => $plan->clinic_id,
                'procedure_id' => $procedureId,
                'description' => $item['description'],
                'tooth_number' => $tooth,
                'surface' => $surface,
                'quantity' => $quantidade,
                'unit_price' => $valorUnitario,
                'total' => round($quantidade * $valorUnitario, 2),
            ];

            $existente = $id ? $plan->items()->find($id) : null;

            if ($existente) {
                $existente->update($dados);
                $mantidos[] = $existente->id;
            } else {
                $mantidos[] = $plan->items()->create($dados)->id;
            }
        }

        $plan->items()->whereNotIn('id', array_filter($mantidos))->delete();

        $plan->forceFill(['discount_amount' => (float) ($this->discount_amount ?: 0)]);
        $plan->recalculateTotals();
    }
}
