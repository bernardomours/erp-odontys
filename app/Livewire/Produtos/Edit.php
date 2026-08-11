<?php

namespace App\Livewire\Produtos;

use App\Models\Clinic;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    #[Locked]
    public int $productId;

    /** Decimal: a unidade pode ser kg/ml, então guardar como int truncaria 0,8. */
    #[Locked]
    public float $currentStock;

    public $clinic_id;
    public $name;
    public $unit;
    public $minimum_stock;

    public function mount(Product $product)
    {
        $user = Auth::user();

        // A policy só garante que o produto é da clínica certa — a trava de módulo é outra
        // coisa e faltava aqui: sem ela, a URL direta de edição contornava o Index.
        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);

        $this->authorize('update', $product);

        $this->productId = $product->id;
        $this->currentStock = (float) $product->current_stock;
        $this->clinic_id = $product->clinic_id;
        $this->name = $product->name;
        $this->unit = $product->unit;
        $this->minimum_stock = $product->minimum_stock;
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function save()
    {
        $product = Product::findOrFail($this->productId);

        $this->authorize('update', $product);

        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'name' => 'required|max:255',
            'unit' => 'required|max:10',
            'minimum_stock' => 'required|numeric|min:0',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $product->clinic_id;

        $product->update([
            'clinic_id' => $clinicId,
            'name' => $this->name,
            'unit' => $this->unit,
            'minimum_stock' => $this->minimum_stock,
        ]);

        session()->flash('status', 'Produto atualizado com sucesso!');

        return $this->redirectRoute('produtos.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.produtos.edit');
    }
}
