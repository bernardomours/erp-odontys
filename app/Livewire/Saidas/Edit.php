<?php

namespace App\Livewire\Saidas;

use App\Models\Clinic;
use App\Models\Expense;
use App\Models\FinancialCategory;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    #[Locked]
    public int $expenseId;

    #[Locked]
    public bool $fromPurchase = false;

    public $clinic_id;
    public $supplier_id;
    public $description;
    public $financial_category_id;
    public $payment_plan;

    public function mount(Expense $expense)
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);

        $this->authorize('update', $expense);

        $this->expenseId = $expense->id;
        $this->fromPurchase = (bool) $expense->product_purchase_id;
        $this->clinic_id = $expense->clinic_id;
        $this->supplier_id = $expense->supplier_id;
        $this->description = $expense->description;
        $this->financial_category_id = $expense->financial_category_id;
        $this->payment_plan = $expense->payment_plan;
    }

    public function getExpenseProperty(): Expense
    {
        return Expense::with('installments.paidBy:id,name')->findOrFail($this->expenseId);
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getSuppliersProperty()
    {
        return Supplier::where('clinic_id', $this->resolvedClinicId())->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    public function getCategoriesProperty()
    {
        return FinancialCategory::where('clinic_id', $this->resolvedClinicId())
            ->where('type', 'expense')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function markAsPaid(int $installmentId)
    {
        $installment = $this->expense->installments()->findOrFail($installmentId);

        $this->authorize('update', $installment);

        $installment->markAsPaid(now()->toDateString(), Auth::id());
    }

    public function markAsPending(int $installmentId)
    {
        $installment = $this->expense->installments()->findOrFail($installmentId);

        $this->authorize('update', $installment);

        $installment->markAsPending();
    }

    /**
     * Só os dados descritivos são editáveis aqui — valor e parcelamento não, pra não
     * reescrever histórico de caixa de parcela já paga.
     */
    public function save()
    {
        $expense = Expense::findOrFail($this->expenseId);

        $this->authorize('update', $expense);

        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'supplier_id' => 'nullable|integer',
            'description' => 'required|max:255',
            'financial_category_id' => 'nullable|integer',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $expense->clinic_id;
        abort_if(! $clinicId, 403);

        if ($this->supplier_id && ! Supplier::where('clinic_id', $clinicId)->where('id', $this->supplier_id)->exists()) {
            $this->addError('supplier_id', 'Selecione um fornecedor novamente.');
            return;
        }

        if ($this->financial_category_id && ! FinancialCategory::where('clinic_id', $clinicId)->where('id', $this->financial_category_id)->exists()) {
            $this->financial_category_id = null;
        }

        // payment_plan não entra: é derivado do parcelamento, que também não é editável aqui.
        $expense->update([
            'clinic_id' => $clinicId,
            'supplier_id' => $this->supplier_id,
            'description' => $this->description,
            'financial_category_id' => $this->financial_category_id,
        ]);

        session()->flash('status', 'Saída atualizada com sucesso!');

        return $this->redirectRoute('saidas.index', navigate: true);
    }

    private function resolvedClinicId(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }

    public function render()
    {
        return view('livewire.saidas.edit');
    }
}
