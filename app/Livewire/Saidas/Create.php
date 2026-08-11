<?php

namespace App\Livewire\Saidas;

use App\Models\Clinic;
use App\Models\Expense;
use App\Models\FinancialCategory;
use App\Models\Supplier;
use App\Support\InstallmentPlan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public $clinic_id;
    public $supplier_id;
    public $description;
    public $financial_category_id;
    public $total_amount;
    public $installments = 1;
    public $down_payment;

    /** 'cash' esconde tudo que é de parcelamento; 'installment' libera. */
    public string $payment_condition = 'cash';

    public $due_date;
    public bool $first_paid = false;

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);

        if (! $user->isAdmin()) {
            $this->clinic_id = $user->clinic_id;
        }

        $this->due_date = now()->format('Y-m-d');
    }

    public function isInstallment(): bool
    {
        return $this->payment_condition === 'installment';
    }

    /** Ao voltar pra "à vista", zera o que era de parcelamento pra não sobrar dado fantasma. */
    public function updatedPaymentCondition(): void
    {
        if (! $this->isInstallment()) {
            $this->installments = 1;
            $this->down_payment = null;
        } elseif ((int) $this->installments < 2) {
            $this->installments = 2;
        }
    }

    /**
     * Prévia das parcelas, calculada ao vivo pelo mesmo código que grava. Só faz sentido no
     * parcelado.
     *
     * @return array<int, array{number: int, total: int, amount: float, due_date: string}>
     */
    public function getPreviewProperty(): array
    {
        if (! $this->isInstallment()) {
            return [];
        }

        try {
            return InstallmentPlan::build(
                (float) $this->total_amount,
                (int) $this->installments,
                $this->down_payment !== null && $this->down_payment !== '' ? (float) $this->down_payment : null,
                $this->due_date,
            );
        } catch (\Throwable) {
            return [];
        }
    }

    public function updatedClinicId()
    {
        $this->reset(['supplier_id', 'financial_category_id']);
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getSuppliersProperty()
    {
        $clinicId = $this->resolvedClinicId();

        return $clinicId
            ? Supplier::where('clinic_id', $clinicId)->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getCategoriesProperty()
    {
        $clinicId = $this->resolvedClinicId();

        return $clinicId
            ? FinancialCategory::where('clinic_id', $clinicId)->where('type', 'expense')->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function save()
    {
        $user = Auth::user();

        $parcelado = $this->isInstallment();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'supplier_id' => 'nullable|integer',
            'description' => 'required|max:255',
            'financial_category_id' => 'nullable|integer',
            'total_amount' => 'required|numeric|min:0.01',
            'payment_condition' => 'required|in:cash,installment',
            'installments' => $parcelado ? 'required|integer|min:2|max:36' : 'nullable',
            'down_payment' => $parcelado ? 'nullable|numeric|min:0|lt:total_amount' : 'nullable',
            'due_date' => 'required|date',
        ], [
            'down_payment.lt' => 'A entrada precisa ser menor que o valor total.',
            'installments.min' => 'Um lançamento parcelado precisa de pelo menos 2 parcelas.',
        ]);

        // À vista é uma parcela só, sem entrada — independente do que ficou nos campos.
        $quantidade = $parcelado ? (int) $this->installments : 1;
        $entrada = $parcelado && $this->down_payment !== null && $this->down_payment !== ''
            ? (float) $this->down_payment
            : null;

        $clinicId = $this->resolvedClinicId();
        abort_if(! $clinicId, 403);

        if ($this->supplier_id && ! Supplier::where('clinic_id', $clinicId)->where('id', $this->supplier_id)->exists()) {
            $this->addError('supplier_id', 'Selecione um fornecedor novamente.');
            return;
        }

        if ($this->financial_category_id && ! FinancialCategory::where('clinic_id', $clinicId)->where('id', $this->financial_category_id)->exists()) {
            $this->financial_category_id = null;
        }

        DB::transaction(function () use ($clinicId, $user, $quantidade, $entrada) {
            $expense = Expense::create([
                'clinic_id' => $clinicId,
                'user_id' => $user->id,
                'supplier_id' => $this->supplier_id,
                'description' => $this->description,
                'financial_category_id' => $this->financial_category_id,
                'total_amount' => $this->total_amount,
                'installments_count' => $quantidade,
                'payment_plan' => $quantidade > 1 ? "Parcelado em {$quantidade}x" : 'À vista',
                'status' => 'pending',
            ]);

            $expense->generateInstallments($quantidade, $entrada, $this->due_date);

            if ($this->first_paid) {
                $expense->installments()->first()?->markAsPaid($this->due_date, $user->id);
            }
        });

        session()->flash('status', 'Saída lançada com sucesso!');

        return $this->redirectRoute('saidas.index', navigate: true);
    }

    private function resolvedClinicId(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }

    public function render()
    {
        return view('livewire.saidas.create');
    }
}
