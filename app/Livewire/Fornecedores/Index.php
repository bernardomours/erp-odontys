<?php

namespace App\Livewire\Fornecedores;

use App\Models\Supplier;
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

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        $suppliers = Supplier::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('clinic_id', $user->clinic_id))
            ->when($this->search, function (Builder $query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('cpf_cnpj', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.fornecedores.index', [
            'suppliers' => $suppliers,
        ]);
    }
}
