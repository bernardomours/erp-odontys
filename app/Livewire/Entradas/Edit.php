<?php

namespace App\Livewire\Entradas;

use App\Livewire\Concerns\RegistraRecebimento;
use App\Livewire\Concerns\SearchesCustomers;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\Revenue;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    use RegistraRecebimento, SearchesCustomers;

    #[Locked]
    public int $revenueId;

    #[Locked]
    public bool $fromAppointment = false;

    public $clinic_id;
    public $description;
    public $financial_category_id;
    public $payment_plan;

    public function mount(Revenue $revenue)
    {
        $user = Auth::user();

        // A policy responde "é da minha clínica?"; a trava de módulo é outra pergunta, e
        // faltava aqui — a URL direta de edição contornava o Index.
        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);

        $this->authorize('update', $revenue);

        $this->revenueId = $revenue->id;
        $this->fromAppointment = (bool) $revenue->patient_schedule_id;
        $this->clinic_id = $revenue->clinic_id;
        $this->description = $revenue->description;
        $this->financial_category_id = $revenue->financial_category_id;
        $this->payment_plan = $revenue->payment_plan;

        $this->customer_id = $revenue->customer_id;
        $this->customerSearch = $revenue->customer?->name ?? '';
    }

    public function getRevenueProperty(): Revenue
    {
        return Revenue::with('installments.paidBy:id,name')->findOrFail($this->revenueId);
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getCategoriesProperty()
    {
        return FinancialCategory::where('clinic_id', $this->resolvedClinicId())
            ->where('type', 'revenue')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    protected function revenueDoRecebimento(): ?Revenue
    {
        return $this->revenue;
    }

    public function markAsPaid(int $installmentId)
    {
        $installment = $this->revenue->installments()->findOrFail($installmentId);

        $this->authorize('update', $installment);

        $installment->markAsPaid(now()->toDateString(), Auth::id());
    }

    public function markAsPending(int $installmentId)
    {
        $installment = $this->revenue->installments()->findOrFail($installmentId);

        $this->authorize('update', $installment);

        $installment->markAsPending();
    }

    /**
     * Só os dados descritivos são editáveis aqui. Valor e parcelamento não: mexer neles
     * depois de haver parcela recebida reescreveria histórico de caixa. Pra corrigir um
     * valor errado, o caminho é estornar as parcelas e lançar de novo.
     */
    public function save()
    {
        $revenue = Revenue::findOrFail($this->revenueId);

        $this->authorize('update', $revenue);

        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'description' => 'required|max:255',
            'financial_category_id' => 'nullable|integer',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $revenue->clinic_id;
        abort_if(! $clinicId, 403);

        if ($this->customer_id && ! Customer::where('clinic_id', $clinicId)->where('id', $this->customer_id)->exists()) {
            $this->addError('customer_id', 'Selecione um paciente novamente.');
            return;
        }

        if ($this->financial_category_id && ! FinancialCategory::where('clinic_id', $clinicId)->where('id', $this->financial_category_id)->exists()) {
            $this->financial_category_id = null;
        }

        // payment_plan não entra: é derivado do parcelamento, que também não é editável aqui.
        $revenue->update([
            'clinic_id' => $clinicId,
            'customer_id' => $this->customer_id,
            'description' => $this->description,
            'financial_category_id' => $this->financial_category_id,
        ]);

        session()->flash('status', 'Entrada atualizada com sucesso!');

        return $this->redirectRoute('entradas.index', navigate: true);
    }

    private function resolvedClinicId(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }

    public function render()
    {
        return view('livewire.entradas.edit');
    }
}
