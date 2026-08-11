<?php

namespace App\Livewire\Clientes;

use App\Models\Customer;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Prontuario extends Component
{
    #[Locked]
    public int $customerId;

    #[Url]
    public string $aba = 'dados';

    public function mount(Customer $customer)
    {
        $this->authorize('view', $customer);

        $this->customerId = $customer->id;

        if (! in_array($this->aba, ['dados', 'historico', 'odontograma', 'orcamentos'], true)) {
            $this->aba = 'dados';
        }
    }

    public function getCustomerProperty(): Customer
    {
        return Customer::findOrFail($this->customerId);
    }

    public function render()
    {
        return view('livewire.clientes.prontuario');
    }
}
