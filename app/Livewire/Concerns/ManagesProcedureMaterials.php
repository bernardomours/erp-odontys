<?php

namespace App\Livewire\Concerns;

use App\Models\Procedure;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;

/**
 * A "receita" do procedimento: quais materiais ele consome e quanto de cada um. É o que
 * permite a baixa automática de estoque no faturamento — sem isso o sistema não sabe o
 * que descontar.
 *
 * O componente precisa expor `clinic_id` público e um `resolvedClinicId()`.
 */
trait ManagesProcedureMaterials
{
    /** @var array<int, array{product_id: int|string|null, quantity: string|float}> */
    public array $materiais = [];

    public function adicionarMaterial(): void
    {
        $this->materiais[] = ['product_id' => null, 'quantity' => 1];
    }

    /**
     * Trocar de clínica invalida a receita montada: `sincronizarMateriais()` descartaria os
     * produtos da clínica anterior em silêncio, e o profissional só descobriria depois de
     * salvar. Melhor limpar na hora.
     */
    public function updatedClinicId(): void
    {
        $this->materiais = [];
    }

    /** Sem clínica escolhida não há lista de produtos — não é o mesmo que não ter produto. */
    public function hasClinicSelected(): bool
    {
        return (bool) $this->resolvedClinicId();
    }

    /**
     * A receita é estoque, e estoque acompanha a agenda: o material sai da prateleira porque
     * o atendimento aconteceu. A mesma trava de Produtos e Compras.
     */
    public function canManageMaterials(): bool
    {
        $user = Auth::user();

        return $user->isAdmin() || (bool) $user->clinic?->has_scheduling;
    }

    public function removerMaterial(int $indice): void
    {
        unset($this->materiais[$indice]);

        $this->materiais = array_values($this->materiais);
    }

    public function getProdutosProperty()
    {
        $clinicId = $this->resolvedClinicId();

        return $clinicId
            ? Product::where('clinic_id', $clinicId)->orderBy('name')->get(['id', 'name', 'unit', 'current_stock'])
            : collect();
    }

    protected function carregarMateriais(Procedure $procedure): void
    {
        $this->materiais = $procedure->products
            ->map(fn (Product $p) => [
                'product_id' => $p->id,
                'quantity' => (float) $p->pivot->quantity,
            ])
            ->all();
    }

    protected function regrasDosMateriais(): array
    {
        return [
            'materiais' => 'array',
            'materiais.*.product_id' => 'required|integer',
            'materiais.*.quantity' => 'required|numeric|min:0.001',
        ];
    }

    protected function mensagensDosMateriais(): array
    {
        return [
            'materiais.*.product_id.required' => 'Escolha o material.',
            'materiais.*.quantity.required' => 'Informe a quantidade.',
            'materiais.*.quantity.min' => 'A quantidade precisa ser maior que zero.',
        ];
    }

    /**
     * Grava a receita. Os product_id vêm de propriedade pública do Livewire, então cada um é
     * reconfirmado contra a clínica do procedimento antes de entrar.
     */
    protected function sincronizarMateriais(Procedure $procedure): void
    {
        // Sem o módulo, a receita fica intocável — nem lida nem escrita. Deixar passar aqui
        // permitiria que uma clínica que perdeu o contrato apagasse, por request forjada, uma
        // receita montada quando ainda tinha o módulo: o `sync()` de um array vazio limparia
        // a lista sem nada na tela indicar que isso aconteceu.
        if (! $this->canManageMaterials()) {
            return;
        }

        $validos = Product::where('clinic_id', $procedure->clinic_id)
            ->pluck('id')
            ->flip();

        $receita = [];

        foreach ($this->materiais as $material) {
            $id = (int) ($material['product_id'] ?? 0);

            if (! $id || ! $validos->has($id)) {
                continue;
            }

            // Somar quando o mesmo material aparece duas vezes evita perder uma das linhas
            // sem avisar (sync sobrescreveria a primeira pela segunda).
            $receita[$id] = ['quantity' => ($receita[$id]['quantity'] ?? 0) + (float) $material['quantity']];
        }

        $procedure->products()->sync($receita);
    }
}
