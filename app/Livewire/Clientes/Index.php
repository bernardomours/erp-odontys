<?php

namespace App\Livewire\Clientes;

use App\Models\Customer;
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

    // Reseta a paginação sempre que o usuário digitar algo na busca
    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();

        // Admin enxerga todas as clínicas; demais papéis ficam restritos à própria clínica.
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        $customers = Customer::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('clinic_id', $user->clinic_id))
            ->when($this->search, function (Builder $query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                      ->orWhere('cpf_cnpj', 'like', "%{$this->search}%")
                      ->orWhere('phone', 'like', "%{$this->search}%")
                      ->orWhere('email', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('name', 'asc')
            ->paginate(10);

        return view('livewire.clientes.index', [
            'customers' => $customers,
        ]);
    }
}