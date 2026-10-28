<?php

namespace App\Livewire\Orcamentos;

use App\Livewire\Concerns\ManagesTreatmentPlanItems;
use App\Livewire\Concerns\RegistraRecebimento;
use App\Models\FinancialCategory;
use App\Models\Revenue;
use App\Models\TreatmentPlan;
use App\Support\InstallmentPlan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    use ManagesTreatmentPlanItems, RegistraRecebimento;

    #[Locked]
    public int $planId;

    #[Locked]
    public int $clinicId;

    /** Fixado no mount pra tela e servidor concordarem sobre o que já foi aprovado. */
    #[Locked]
    public bool $approved = false;

    #[Locked]
    public ?int $customer_id = null;

    public $valid_until;
    public $notes;

    // ------------------------------------------------------------------ Aprovação
    public bool $showApproval = false;
    public $approval_financial_category_id;
    public string $payment_condition = 'cash';
    public $installments = 1;
    public $down_payment;
    public $first_due_date;
    public bool $first_received = false;

    public function mount(TreatmentPlan $treatmentPlan)
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);

        $this->authorize('update', $treatmentPlan);

        $this->planId = $treatmentPlan->id;
        $this->clinicId = $treatmentPlan->clinic_id;
        $this->customer_id = $treatmentPlan->customer_id;
        $this->approved = $treatmentPlan->isApproved();
        $this->valid_until = $treatmentPlan->valid_until?->format('Y-m-d');
        $this->notes = $treatmentPlan->notes;
        $this->discount_amount = (float) $treatmentPlan->discount_amount;
        $this->first_due_date = now()->format('Y-m-d');

        $treatmentPlan->load('items');
        $this->carregarItens($treatmentPlan);
    }

    public function getPlanProperty(): TreatmentPlan
    {
        $plan = TreatmentPlan::with(['customer:id,name,cpf_cnpj', 'items.patientSchedule:id,status,schedule_date', 'revenue'])
            ->findOrFail($this->planId);

        $this->authorize('view', $plan);

        return $plan;
    }

    public function getCategoriesProperty()
    {
        return FinancialCategory::where('clinic_id', $this->clinicId)
            ->where('type', 'revenue')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * A entrada deste orçamento — só existe depois de aprovado.
     *
     * Antes da aprovação não há saldo a receber: o orçamento ainda é proposta,
     * e receber por ele criaria dinheiro sem lançamento no caixa. O trait
     * aborta com 404 quando isto volta null, então o painel não é alcançável
     * nem por requisição forjada.
     */
    protected function revenueDoRecebimento(): ?Revenue
    {
        return $this->plan->revenue;
    }

    public function isInstallment(): bool
    {
        return $this->payment_condition === 'installment';
    }

    public function updatedPaymentCondition(): void
    {
        if (! $this->isInstallment()) {
            $this->installments = 1;
            $this->down_payment = null;
        } elseif ((int) $this->installments < 2) {
            $this->installments = 2;
        }
    }

    /** Prévia calculada pelo mesmo código que grava — o que se vê é o que vai ser gravado. */
    public function getPreviewProperty(): array
    {
        if (! $this->isInstallment()) {
            return [];
        }

        try {
            return InstallmentPlan::build(
                (float) $this->plan->total_amount,
                (int) $this->installments,
                $this->down_payment !== null && $this->down_payment !== '' ? (float) $this->down_payment : null,
                $this->first_due_date,
            );
        } catch (\Throwable) {
            return [];
        }
    }

    public function save()
    {
        $plan = TreatmentPlan::findOrFail($this->planId);

        $this->authorize('update', $plan);

        // Aprovado já virou entrada parcelada: mexer nos valores reescreveria caixa que pode
        // ter parcela paga. O caminho é estornar e refazer, igual às Entradas.
        abort_if($plan->isApproved(), 403);

        $this->validate($this->regrasDosItens(), $this->mensagensDosItens());

        DB::transaction(function () use ($plan) {
            $plan->update([
                'valid_until' => $this->valid_until ?: null,
                'notes' => $this->notes,
            ]);

            $this->sincronizarItens($plan);
        });

        $this->carregarItens($plan->fresh()->load('items'));

        session()->flash('status', 'Orçamento atualizado com sucesso!');
    }

    public function recusar()
    {
        $plan = TreatmentPlan::findOrFail($this->planId);

        $this->authorize('update', $plan);
        abort_if($plan->isApproved(), 403);

        $plan->update(['status' => 'rejected']);

        session()->flash('status', 'Orçamento marcado como recusado.');

        return $this->redirectRoute('orcamentos.index', navigate: true);
    }

    public function reabrir()
    {
        $plan = TreatmentPlan::findOrFail($this->planId);

        $this->authorize('update', $plan);
        abort_if($plan->isApproved(), 403);

        $plan->update(['status' => 'draft']);

        session()->flash('status', 'Orçamento reaberto.');
    }

    public function openApproval()
    {
        $plan = TreatmentPlan::findOrFail($this->planId);

        $this->authorize('update', $plan);
        abort_if($plan->isApproved(), 403);

        $this->approval_financial_category_id = FinancialCategory::firstOrCreate([
            'clinic_id' => $this->clinicId,
            'name' => 'Tratamento',
            'type' => 'revenue',
            'is_active' => true,
        ])->id;

        $this->showApproval = true;
    }

    public function cancelApproval()
    {
        $this->showApproval = false;
    }

    /**
     * Aprovar é o ato que transforma a proposta em dinheiro a receber: numa transação, cria a
     * entrada parcelada e amarra ao plano.
     *
     * A unique em `treatment_plans.revenue_id` é a rede de baixo: mesmo com dois cliques
     * simultâneos, uma segunda entrada pro mesmo orçamento não entra no banco.
     */
    public function aprovar()
    {
        $plan = TreatmentPlan::findOrFail($this->planId);

        $this->authorize('update', $plan);

        abort_if($plan->isApproved(), 403);
        abort_if($plan->revenue_id !== null, 403);

        $parcelado = $this->isInstallment();

        $this->validate([
            'approval_financial_category_id' => 'nullable|integer',
            'payment_condition' => 'required|in:cash,installment',
            'installments' => $parcelado ? 'required|integer|min:2|max:36' : 'nullable',
            'down_payment' => $parcelado ? 'nullable|numeric|min:0|lt:' . $plan->total_amount : 'nullable',
            'first_due_date' => 'required|date',
        ], [
            'down_payment.lt' => 'A entrada precisa ser menor que o valor total do orçamento.',
            'installments.min' => 'Um parcelamento precisa de pelo menos 2 parcelas.',
        ]);

        if ((float) $plan->total_amount <= 0) {
            $this->addError('approval', 'Um orçamento sem valor não pode ser aprovado.');

            return;
        }

        $categoriaId = $this->approval_financial_category_id;

        if ($categoriaId && ! FinancialCategory::where('clinic_id', $plan->clinic_id)->where('id', $categoriaId)->exists()) {
            $categoriaId = null;
        }

        $quantidade = $parcelado ? (int) $this->installments : 1;
        $entrada = $parcelado && $this->down_payment !== null && $this->down_payment !== ''
            ? (float) $this->down_payment
            : null;

        DB::transaction(function () use ($plan, $categoriaId, $quantidade, $entrada) {
            $revenue = Revenue::create([
                'clinic_id' => $plan->clinic_id,
                'user_id' => Auth::id(),
                'customer_id' => $plan->customer_id,
                'description' => "Orçamento nº {$plan->number}",
                'financial_category_id' => $categoriaId,
                'total_amount' => $plan->total_amount,
                'installments_count' => $quantidade,
                'payment_plan' => $quantidade > 1 ? "Parcelado em {$quantidade}x" : 'À vista',
                'status' => 'pending',
            ]);

            $revenue->generateInstallments($quantidade, $entrada, $this->first_due_date);

            if ($this->first_received) {
                $revenue->installments()->first()?->markAsPaid($this->first_due_date, Auth::id());
            }

            $plan->update([
                'status' => 'approved',
                'approved_at' => now(),
                'revenue_id' => $revenue->id,
            ]);
        });

        $this->approved = true;
        $this->showApproval = false;

        session()->flash('status', 'Orçamento aprovado! A entrada financeira foi lançada.');
    }

    public function render()
    {
        return view('livewire.orcamentos.edit');
    }

    private function resolvedClinicId(): ?int
    {
        return $this->clinicId;
    }
}
