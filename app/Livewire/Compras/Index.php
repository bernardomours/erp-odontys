<?php

namespace App\Livewire\Compras;

use App\Models\ProductPurchase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    /** Sem o módulo financeiro a compra existe, mas não gera despesa — nada a mostrar. */
    public function hasFinancial(): bool
    {
        $user = Auth::user();

        return $user->isAdmin() || (bool) $user->clinic?->has_financial;
    }

    public function render()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        $purchases = ProductPurchase::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('clinic_id', $user->clinic_id))
            ->when($this->search, function (Builder $query) {
                $query->whereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$this->search}%"));
            })
            ->with(['product:id,name,unit', 'supplier:id,name', 'expense:id,product_purchase_id,status,due_date'])
            ->orderByDesc('purchase_date')
            ->paginate(15);

        return view('livewire.compras.index', [
            'purchases' => $purchases,
        ]);
    }
}
