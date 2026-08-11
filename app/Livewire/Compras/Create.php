<?php

namespace App\Livewire\Compras;

use App\Models\Clinic;
use App\Models\Expense;
use App\Models\FinancialCategory;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public $clinic_id;
    public $product_id;
    public $supplier_id;
    public $quantity = 1;
    public $unit_cost;
    public $batch;
    public $expiration_date;
    public $purchase_date;
    public $financial_category_id;
    public $due_date;
    public $payment_plan = 'À vista';
    public $paid_now = true;
    public $payment_date;

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);

        if (! $user->isAdmin()) {
            $this->clinic_id = $user->clinic_id;
        }

        $this->purchase_date = now()->format('Y-m-d');
        $this->due_date = now()->format('Y-m-d');
        $this->payment_date = now()->format('Y-m-d');

        $this->applyDefaultCategory();
    }

    /**
     * A compra sempre registra a entrada no estoque; o que depende do módulo financeiro é o
     * **lançamento da despesa**. Sem ele, a clínica ainda precisa repor material — Compras é
     * o único caminho pelo qual o estoque sobe.
     */
    public function launchesExpense(): bool
    {
        $user = Auth::user();

        return $user->isAdmin() || (bool) $user->clinic?->has_financial;
    }

    public function updatedClinicId()
    {
        $this->reset(['product_id', 'supplier_id', 'financial_category_id']);
        $this->applyDefaultCategory();
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getProductsProperty()
    {
        $clinicId = $this->resolvedClinicId();

        return $clinicId
            ? Product::where('clinic_id', $clinicId)->orderBy('name')->get(['id', 'name', 'unit'])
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

    public function getTotalCostProperty()
    {
        return round((float) $this->quantity * (float) $this->unit_cost, 2);
    }

    public function save()
    {
        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'product_id' => 'required|integer',
            'supplier_id' => 'nullable|integer',
            'quantity' => 'required|numeric|min:0.001',
            'unit_cost' => 'required|numeric|min:0',
            'batch' => 'nullable|max:255',
            'expiration_date' => 'nullable|date',
            'purchase_date' => 'required|date',
            // Campos de caixa só são exigidos quando a compra vai virar despesa.
            'financial_category_id' => 'nullable|integer',
            'due_date' => $this->launchesExpense() ? 'required|date' : 'nullable|date',
            'payment_plan' => $this->launchesExpense() ? 'required|max:255' : 'nullable|max:255',
        ]);

        $clinicId = $this->resolvedClinicId();
        abort_if(! $clinicId, 403);

        abort_if(! Product::where('clinic_id', $clinicId)->where('id', $this->product_id)->exists(), 403);

        if ($this->supplier_id && ! Supplier::where('clinic_id', $clinicId)->where('id', $this->supplier_id)->exists()) {
            $this->supplier_id = null;
        }

        if ($this->financial_category_id && ! FinancialCategory::where('clinic_id', $clinicId)->where('id', $this->financial_category_id)->exists()) {
            $this->financial_category_id = null;
        }

        $totalCost = $this->totalCost;
        $product = Product::where('clinic_id', $clinicId)->findOrFail($this->product_id);

        DB::transaction(function () use ($user, $clinicId, $totalCost, $product) {
            $purchase = ProductPurchase::create([
                'clinic_id' => $clinicId,
                'product_id' => $product->id,
                'supplier_id' => $this->supplier_id,
                'unit_cost' => $this->unit_cost,
                'quantity' => $this->quantity,
                'total_cost' => $totalCost,
                'purchase_date' => $this->purchase_date,
                'user_id' => $user->id,
                'batch' => $this->batch,
                'expiration_date' => $this->expiration_date,
            ]);

            $product->increment('current_stock', $this->quantity);

            // Sem módulo financeiro a compra para aqui: estoque atualizado, sem despesa.
            // `expenses.product_purchase_id` é nullable, então a compra sem despesa é um
            // estado previsto no schema, não uma brecha.
            if (! $this->launchesExpense()) {
                return;
            }

            $expense = Expense::create([
                'clinic_id' => $clinicId,
                'user_id' => $user->id,
                'product_purchase_id' => $purchase->id,
                'supplier_id' => $this->supplier_id,
                'financial_category_id' => $this->financial_category_id,
                'description' => "Compra de {$product->name} ({$this->quantity} {$product->unit})",
                'total_amount' => $totalCost,
                'installments_count' => 1,
                'payment_plan' => $this->payment_plan,
                'status' => 'pending',
            ]);

            $expense->generateInstallments(1, firstDueDate: $this->due_date);

            if ($this->paid_now) {
                $expense->installments()->first()?->markAsPaid($this->payment_date ?: now()->toDateString(), $user->id);
            }
        });

        session()->flash('status', $this->launchesExpense()
            ? 'Compra registrada: estoque atualizado e saída financeira lançada.'
            : 'Compra registrada: estoque atualizado.');

        return $this->redirectRoute('compras.index', navigate: true);
    }

    private function applyDefaultCategory(): void
    {
        $clinicId = $this->resolvedClinicId();

        // Sem módulo financeiro não há categoria a criar — seria lixo num módulo que a
        // clínica nem enxerga.
        if (! $clinicId || ! $this->launchesExpense()) {
            return;
        }

        $category = FinancialCategory::firstOrCreate([
            'clinic_id' => $clinicId,
            'name' => 'Compra de Produtos',
            'type' => 'expense',
            'is_active' => true,
        ]);

        $this->financial_category_id = $category->id;
    }

    private function resolvedClinicId(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }

    public function render()
    {
        return view('livewire.compras.create');
    }
}
