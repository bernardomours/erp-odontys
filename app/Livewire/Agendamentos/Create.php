<?php

namespace App\Livewire\Agendamentos;

use App\Livewire\Concerns\SearchesCustomers;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\PatientSchedule;
use App\Models\Procedure;
use App\Models\TreatmentPlanItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    use SearchesCustomers;

    public $clinic_id;
    public $user_id;
    public $procedure_id;
    public $schedule_date;
    public $schedule_time;
    public $duration_minutes = 30;
    public $tooth_number;
    public $notes;
    public $status = 'Scheduled';

    /** Item de orçamento que originou este agendamento (via ?plan_item=). */
    #[Locked]
    public ?int $planItemId = null;

    #[Locked]
    public ?string $planItemLabel = null;

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);

        if (! $user->isAdmin()) {
            $this->clinic_id = $user->clinic_id;
        }

        $this->user_id = request()->query('professional_id') ?: (! $user->isAdmin() ? $user->id : null);
        $this->schedule_date = request()->query('date') ?: now()->format('Y-m-d');
        $this->schedule_time = request()->query('time') ?: '';

        $this->preencherDoOrcamento(request()->query('plan_item'));
    }

    /**
     * Pré-preenche a partir de um item do orçamento. O id vem da URL, então o plano passa
     * pela policy antes de qualquer dado dele aparecer na tela.
     */
    private function preencherDoOrcamento($planItemId): void
    {
        if (! $planItemId) {
            return;
        }

        $item = TreatmentPlanItem::with(['treatmentPlan', 'procedure'])->find($planItemId);

        if (! $item) {
            return;
        }

        $this->authorize('update', $item->treatmentPlan);

        // Item já agendado: reabrir o Create pelo mesmo link criaria um segundo agendamento
        // pro mesmo procedimento do orçamento.
        abort_if($item->isScheduled(), 403, 'Este item do orçamento já foi agendado.');

        $this->planItemId = $item->id;
        $this->planItemLabel = trim($item->description . ' · ' . ($item->toothLabel() ?? ''), ' ·');
        $this->clinic_id = $item->clinic_id;
        $this->customer_id = $item->treatmentPlan->customer_id;
        $this->customerSearch = $item->treatmentPlan->customer->name;
        $this->procedure_id = $item->procedure_id;
        $this->tooth_number = $item->tooth_number;

        if ($item->procedure) {
            $this->duration_minutes = $item->procedure->duration_minutes;
        }
    }

    public function updatedClinicId()
    {
        $this->reset(['user_id', 'procedure_id', 'customer_id', 'customerSearch']);
    }

    public function updatedProcedureId($value)
    {
        $procedure = Procedure::where('clinic_id', $this->resolvedClinicId())->find($value);

        if ($procedure) {
            $this->duration_minutes = $procedure->duration_minutes;
        }
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getProfessionalsProperty()
    {
        $clinicId = $this->resolvedClinicId();

        return $clinicId
            ? User::where('clinic_id', $clinicId)->orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getProceduresProperty()
    {
        $clinicId = $this->resolvedClinicId();

        return $clinicId
            ? Procedure::where('clinic_id', $clinicId)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'duration_minutes'])
            : collect();
    }

    public function save()
    {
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

        $clinicId = $this->resolvedClinicId();
        abort_if(! $clinicId, 403);

        // user_id/customer_id/procedure_id são propriedades públicas do Livewire: sempre
        // reconfirma no servidor que pertencem à clínica resolvida antes de gravar. Isso só
        // falha por adulteração (não por esquecimento do usuário, já coberto acima), então
        // aqui sim é um abort de segurança, não validação de formulário.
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

        $schedule = PatientSchedule::create([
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

        $this->amarrarAoOrcamento($schedule, $clinicId);

        session()->flash('status', 'Agendamento criado com sucesso!');

        return $this->redirectRoute('agendamentos.index', [
            'professionalId' => $this->user_id,
            'week' => $scheduleDate->copy()->startOfWeek()->format('Y-m-d'),
        ], navigate: true);
    }

    /**
     * Amarra o agendamento recém-criado ao item do orçamento. Revalida a clínica: o
     * planItemId veio da URL, e um item de outra clínica não pode encostar neste agendamento.
     */
    private function amarrarAoOrcamento(PatientSchedule $schedule, int $clinicId): void
    {
        if (! $this->planItemId) {
            return;
        }

        TreatmentPlanItem::where('id', $this->planItemId)
            ->where('clinic_id', $clinicId)
            ->whereNull('patient_schedule_id')
            ->update(['patient_schedule_id' => $schedule->id]);
    }

    private function findConflict(int $clinicId, Carbon $start): ?PatientSchedule
    {
        $end = $start->copy()->addMinutes((int) $this->duration_minutes);

        return PatientSchedule::query()
            ->where('clinic_id', $clinicId)
            ->where('user_id', $this->user_id)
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
        return view('livewire.agendamentos.create');
    }
}
