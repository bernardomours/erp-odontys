<?php

namespace App\Livewire\Agendamentos;

use App\Livewire\Concerns\SearchesCustomers;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\PatientSchedule;
use App\Models\Procedure;
use App\Models\Revenue;
use App\Models\TreatmentPlan;
use App\Models\User;
use App\Support\MaterialWriteOff;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    use SearchesCustomers;

    #[Locked]
    public int $scheduleId;

    #[Locked]
    public bool $alreadyBilled = false;

    /** Orçamento aprovado que já cobrou este atendimento, se houver. */
    #[Locked]
    public ?int $billedInPlanId = null;

    #[Locked]
    public ?int $billedInPlanNumber = null;

    public $clinic_id;
    public $user_id;
    public $procedure_id;
    public $schedule_date;
    public $schedule_time;
    public $duration_minutes;
    public $tooth_number;
    public $notes;
    public $status;

    public bool $showBilling = false;
    public $billing_amount;
    public $billing_financial_category_id;
    public $billing_installments = 1;
    public bool $billing_received_now = true;

    public function mount(PatientSchedule $patientSchedule)
    {
        $this->authorize('update', $patientSchedule);

        $this->scheduleId = $patientSchedule->id;
        $this->alreadyBilled = $patientSchedule->revenue()->exists();

        // Veio de orçamento aprovado: o dinheiro já foi lançado lá, faturar de novo criaria
        // uma segunda entrada pro mesmo atendimento.
        if ($plan = $patientSchedule->billedInTreatmentPlan()) {
            $this->billedInPlanId = $plan->id;
            $this->billedInPlanNumber = $plan->number;
        }

        $this->clinic_id = $patientSchedule->clinic_id;
        $this->user_id = $patientSchedule->user_id;
        $this->procedure_id = $patientSchedule->procedure_id;
        $this->schedule_date = $patientSchedule->schedule_date->format('Y-m-d');
        $this->schedule_time = $patientSchedule->schedule_date->format('H:i');
        $this->duration_minutes = $patientSchedule->duration_minutes;
        $this->tooth_number = $patientSchedule->tooth_number;
        $this->notes = $patientSchedule->notes;
        $this->status = $patientSchedule->status;

        $this->customer_id = $patientSchedule->customer_id;
        $this->customerSearch = $patientSchedule->customer->name;
    }

    public function canBill(): bool
    {
        $user = Auth::user();

        return ($user->isAdmin() || $user->clinic?->has_financial)
            && ! $this->alreadyBilled
            && ! $this->billedInPlanId
            && ! in_array($this->status, ['Completed', 'Cancelled']);
    }

    /** Materiais que serão baixados do estoque ao faturar — mostrados antes de confirmar. */
    public function getBillingMaterialsProperty()
    {
        if (! $this->procedure_id) {
            return collect();
        }

        return Procedure::where('clinic_id', $this->resolvedClinicId())
            ->with('products')
            ->find($this->procedure_id)
            ?->products ?? collect();
    }

    public function getBillingCategoriesProperty()
    {
        return FinancialCategory::where('clinic_id', $this->resolvedClinicId())
            ->where('type', 'revenue')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function openBilling()
    {
        abort_unless($this->canBill(), 403);

        $clinicId = $this->resolvedClinicId();

        $procedure = Procedure::where('clinic_id', $clinicId)->find($this->procedure_id);

        $defaultCategory = FinancialCategory::firstOrCreate([
            'clinic_id' => $clinicId,
            'name' => 'Atendimento',
            'type' => 'revenue',
            'is_active' => true,
        ]);

        $this->billing_amount = $procedure?->base_price;
        $this->billing_financial_category_id = $defaultCategory->id;
        $this->showBilling = true;
    }

    public function confirmBilling()
    {
        $patientSchedule = PatientSchedule::findOrFail($this->scheduleId);

        $this->authorize('update', $patientSchedule);

        abort_unless($this->canBill(), 403);
        abort_if($patientSchedule->revenue()->exists(), 403);

        $this->validate([
            'billing_amount' => 'required|numeric|min:0.01',
            'billing_financial_category_id' => 'nullable|integer',
            'billing_installments' => 'required|integer|min:1|max:36',
        ]);

        $clinicId = $this->resolvedClinicId();

        if ($this->billing_financial_category_id && ! FinancialCategory::where('clinic_id', $clinicId)->where('id', $this->billing_financial_category_id)->exists()) {
            $this->billing_financial_category_id = null;
        }

        $procedureName = Procedure::where('clinic_id', $clinicId)->find($this->procedure_id)?->name;

        DB::transaction(function () use ($patientSchedule, $clinicId, $procedureName) {
            $revenue = Revenue::create([
                'clinic_id' => $clinicId,
                'patient_schedule_id' => $patientSchedule->id,
                'user_id' => $patientSchedule->user_id,
                'customer_id' => $patientSchedule->customer_id,
                'description' => $procedureName ?? 'Atendimento',
                'financial_category_id' => $this->billing_financial_category_id,
                'total_amount' => $this->billing_amount,
                'installments_count' => $this->billing_installments,
                'payment_plan' => $this->billing_installments > 1 ? "{$this->billing_installments}x" : 'À vista',
                'status' => 'pending',
            ]);

            $revenue->generateInstallments($this->billing_installments, firstDueDate: now()->toDateString());

            // "Recebido agora" quita só a primeira parcela — as demais seguem em aberto, que
            // é o comportamento certo pra um parcelamento.
            if ($this->billing_received_now) {
                $revenue->installments()->first()?->markAsPaid(now()->toDateString(), Auth::id());
            }

            $patientSchedule->update(['status' => 'Completed']);

            // A baixa vem depois de concluir e é idempotente: faturar é só um dos caminhos
            // que concluem o atendimento, e o material tem que sair uma vez só.
            MaterialWriteOff::forSchedule($patientSchedule, Auth::id());
        });

        session()->flash('status', 'Atendimento faturado e finalizado com sucesso!');

        return $this->redirectRoute('agendamentos.index', [
            'professionalId' => $this->user_id,
            'week' => $patientSchedule->schedule_date->copy()->startOfWeek()->format('Y-m-d'),
        ], navigate: true);
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getProfessionalsProperty()
    {
        return User::where('clinic_id', $this->resolvedClinicId())->orderBy('name')->get(['id', 'name']);
    }

    public function getProceduresProperty()
    {
        return Procedure::where('clinic_id', $this->resolvedClinicId())->where('is_active', true)->orderBy('name')->get(['id', 'name', 'duration_minutes']);
    }

    public function updatedProcedureId($value)
    {
        $procedure = Procedure::where('clinic_id', $this->resolvedClinicId())->find($value);

        if ($procedure) {
            $this->duration_minutes = $procedure->duration_minutes;
        }
    }

    public function setStatus(string $status)
    {
        // Já faturado: não deixa voltar pra um estado "em aberto", senão a entrada
        // financeira fica vinculada a um agendamento que não está mais concluído.
        abort_if($this->alreadyBilled && in_array($status, ['Scheduled', 'Confirmed']), 403);

        $this->status = $status;
        $this->save();
    }

    public function save()
    {
        $patientSchedule = PatientSchedule::findOrFail($this->scheduleId);

        $this->authorize('update', $patientSchedule);

        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'customer_id' => 'required|integer',
            'user_id' => 'required|integer',
            'procedure_id' => 'nullable|integer',
            'schedule_date' => 'required|date',
            'schedule_time' => 'required|date_format:H:i',
            'duration_minutes' => 'required|integer|min:5|max:600',
            'status' => 'required|in:Scheduled,Confirmed,Completed,Cancelled',
            'tooth_number' => 'nullable|max:255',
            'notes' => 'nullable|max:2000',
        ], [], [
            'customer_id' => 'paciente',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $patientSchedule->clinic_id;
        abort_if(! $clinicId, 403);

        // user_id/customer_id são propriedades públicas do Livewire: sempre reconfirma no
        // servidor que pertencem à clínica resolvida antes de gravar (proteção contra
        // adulteração, não validação de formulário — isso já foi coberto acima).
        abort_if(! User::where('clinic_id', $clinicId)->where('id', $this->user_id)->exists(), 403);

        if (! Customer::where('clinic_id', $clinicId)->where('id', $this->customer_id)->exists()) {
            $this->clearCustomer();
            $this->addError('customer_id', 'Selecione um paciente novamente.');
            return;
        }

        if ($this->procedure_id && ! Procedure::where('clinic_id', $clinicId)->where('id', $this->procedure_id)->exists()) {
            $this->procedure_id = null;
        }

        $scheduleDate = Carbon::parse("{$this->schedule_date} {$this->schedule_time}");

        if ($conflict = $this->findConflict($clinicId, $scheduleDate)) {
            $this->addError('schedule_time', "Profissional já tem um agendamento das {$conflict->schedule_date->format('H:i')} às {$conflict->endsAt()->format('H:i')} nesse horário.");
            return;
        }

        DB::transaction(function () use ($patientSchedule, $clinicId, $scheduleDate) {
            $patientSchedule->update([
                'clinic_id' => $clinicId,
                'user_id' => $this->user_id,
                'customer_id' => $this->customer_id,
                'procedure_id' => $this->procedure_id,
                'schedule_date' => $scheduleDate,
                'duration_minutes' => $this->duration_minutes,
                'tooth_number' => $this->tooth_number,
                'notes' => $this->notes,
                'status' => $this->status,
            ]);

            // Concluir o atendimento é o que tira o material da prateleira — faturar é só um
            // dos caminhos que concluem. "Concluir sem faturar" e o atendimento pago dentro
            // de um orçamento passam por aqui.
            if ($this->status === 'Completed') {
                MaterialWriteOff::forSchedule($patientSchedule->fresh(), Auth::id());
            }
        });

        session()->flash('status', 'Agendamento atualizado com sucesso!');

        return $this->redirectRoute('agendamentos.index', [
            'professionalId' => $this->user_id,
            'week' => $scheduleDate->copy()->startOfWeek()->format('Y-m-d'),
        ], navigate: true);
    }

    private function findConflict(int $clinicId, Carbon $start): ?PatientSchedule
    {
        $end = $start->copy()->addMinutes((int) $this->duration_minutes);

        return PatientSchedule::query()
            ->where('clinic_id', $clinicId)
            ->where('user_id', $this->user_id)
            ->where('id', '!=', $this->scheduleId)
            ->where('status', '!=', 'Cancelled')
            ->whereDate('schedule_date', $start->toDateString())
            ->get()
            ->first(fn (PatientSchedule $existing) => $existing->schedule_date->lt($end) && $existing->endsAt()->gt($start));
    }

    private function resolvedClinicId(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }

    public function render()
    {
        return view('livewire.agendamentos.edit');
    }
}
