<?php

namespace App\Livewire\Orcamentos;

use App\Livewire\Concerns\ManagesTreatmentPlanItems;
use App\Livewire\Concerns\SearchesCustomers;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\TreatmentPlan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    use ManagesTreatmentPlanItems, SearchesCustomers;

    public $clinic_id;
    public $valid_until;
    public $notes;

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);

        if (! $user->isAdmin()) {
            $this->clinic_id = $user->clinic_id;
        }

        // 30 dias é o prazo usual de uma proposta odontológica; editável.
        $this->valid_until = now()->addDays(30)->format('Y-m-d');

        $this->preSelecionarPaciente(request()->query('customer'));

        $this->itens = [$this->itemVazio()];
    }

    /** Vindo do prontuário, o paciente já chega escolhido. */
    private function preSelecionarPaciente($customerId): void
    {
        if (! $customerId) {
            return;
        }

        $customer = Customer::find($customerId);

        if (! $customer) {
            return;
        }

        $this->authorize('view', $customer);

        $this->customer_id = $customer->id;
        $this->customerSearch = $customer->name;
        $this->clinic_id = $customer->clinic_id;
    }

    public function updatedClinicId()
    {
        $this->reset(['customer_id', 'customerSearch']);
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function save()
    {
        $user = Auth::user();

        $this->validate(array_merge([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'customer_id' => 'required|integer',
        ], $this->regrasDosItens()), $this->mensagensDosItens(), [
            'customer_id' => 'paciente',
        ]);

        $clinicId = $this->resolvedClinicId();
        abort_if(! $clinicId, 403);

        if (! Customer::where('clinic_id', $clinicId)->where('id', $this->customer_id)->exists()) {
            $this->clearCustomer();
            $this->addError('customer_id', 'Selecione um paciente novamente.');

            return;
        }

        $plan = DB::transaction(function () use ($clinicId, $user) {
            $plan = TreatmentPlan::create([
                'clinic_id' => $clinicId,
                'customer_id' => $this->customer_id,
                'user_id' => $user->id,
                // Dentro da transação: a unique em (clinic_id, number) faz uma corrida falhar
                // alto em vez de duplicar o número que o paciente vê no documento.
                'number' => TreatmentPlan::nextNumberFor($clinicId),
                'status' => 'draft',
                'valid_until' => $this->valid_until ?: null,
                'notes' => $this->notes,
                'discount_amount' => (float) ($this->discount_amount ?: 0),
            ]);

            $this->sincronizarItens($plan);

            return $plan;
        });

        session()->flash('status', "Orçamento nº {$plan->number} criado com sucesso!");

        return $this->redirectRoute('orcamentos.edit', $plan, navigate: true);
    }

    private function resolvedClinicId(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }

    public function render()
    {
        return view('livewire.orcamentos.create');
    }
}
