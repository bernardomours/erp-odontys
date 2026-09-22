<?php

namespace App\Livewire\Concerns;

use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;

/**
 * Busca "as-you-type" de clientes, escopada à clínica resolvida do componente
 * (o componente precisa expor uma propriedade pública `clinic_id`).
 */
trait SearchesCustomers
{
    public string $customerSearch = '';

    public ?int $customer_id = null;

    public function getCustomerResultsProperty(): Collection
    {
        $clinicId = $this->resolvedClinicIdForCustomerSearch();

        if (! $clinicId || $this->customer_id || mb_strlen($this->customerSearch) < 2) {
            return collect();
        }

        return Customer::query()
            ->where('clinic_id', $clinicId)
            // Inativo é justamente quem não deve aparecer pra novo agendamento/orçamento/
            // entrada. Registros antigos que já apontam pra ele continuam funcionando — isto
            // só vale pra seleção nova. (Lixeira já fica de fora pelo SoftDeletes.)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->where('name', 'like', "%{$this->customerSearch}%")
                    ->orWhere('cpf_cnpj', 'like', "%{$this->customerSearch}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'cpf_cnpj']);
    }

    public function selectCustomer(int $customerId): void
    {
        $clinicId = $this->resolvedClinicIdForCustomerSearch();

        $customer = Customer::query()->where('clinic_id', $clinicId)->findOrFail($customerId);

        $this->customer_id = $customer->id;
        $this->customerSearch = $customer->name;
    }

    public function clearCustomer(): void
    {
        $this->customer_id = null;
        $this->customerSearch = '';
    }

    private function resolvedClinicIdForCustomerSearch(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }
}
