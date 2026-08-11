<?php

namespace App\Livewire\Produtos;

use App\Models\Product;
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

    public function render()
    {
        $user = Auth::user();

        // Estoque é operacional, não financeiro: o material sai da prateleira porque o
        // atendimento aconteceu. Quem tem agenda tem estoque; o que é financeiro é a despesa
        // da compra (ver Compras\Create).
        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        $products = Product::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('clinic_id', $user->clinic_id))
            ->when($this->search, fn (Builder $query) => $query->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.produtos.index', [
            'products' => $products,
        ]);
    }
}
