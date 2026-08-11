<?php

namespace App\Livewire\Clientes\Prontuario;

use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Os orçamentos do paciente dentro do prontuário — é onde o dentista está quando decide
 * montar a proposta, logo depois de olhar o odontograma.
 */
class Orcamentos extends Component
{
    #[Locked]
    public int $customerId;

    public function mount(int $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $this->authorize('view', $customer);

        $this->customerId = $customer->id;
    }

    public function hasFinancial(): bool
    {
        $user = Auth::user();

        return $user->isAdmin() || (bool) $user->clinic?->has_financial;
    }

    public function render()
    {
        $customer = Customer::findOrFail($this->customerId);

        $this->authorize('view', $customer);

        return view('livewire.clientes.prontuario.orcamentos', [
            'customer' => $customer,
            'planos' => $this->hasFinancial()
                ? $customer->treatmentPlans()->with('items')->get()
                : collect(),
        ]);
    }
}
