<?php

namespace App\Livewire;

use App\Models\Clinic;
use App\Models\PatientSchedule;
use App\Support\MonthlyReport;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public $clinicId;

    #[Url]
    public string $month = '';

    public function mount()
    {
        $user = Auth::user();

        $this->clinicId = $user->isAdmin()
            ? Clinic::orderBy('name')->value('id')
            : $user->clinic_id;

        if (! $this->month) {
            $this->month = now()->format('Y-m');
        }
    }

    public function previousMonth()
    {
        $this->month = Carbon::parse($this->month . '-01')->subMonth()->format('Y-m');
    }

    public function nextMonth()
    {
        $this->month = Carbon::parse($this->month . '-01')->addMonth()->format('Y-m');
    }

    public function currentMonth()
    {
        $this->month = now()->format('Y-m');
    }

    public function getIsCurrentMonthProperty(): bool
    {
        return $this->month === now()->format('Y-m');
    }

    public function getMonthLabelProperty(): string
    {
        return Carbon::parse($this->month . '-01')->locale('pt_BR')->translatedFormat('F \d\e Y');
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getClinicProperty(): ?Clinic
    {
        // clinicId é propriedade pública do Livewire: pra não-admin, nunca confia no valor
        // vindo do cliente (mesmo não havendo select renderizado pra esse papel), sempre usa
        // a clínica do usuário autenticado.
        $user = Auth::user();
        $clinicId = $user->isAdmin() ? $this->clinicId : $user->clinic_id;

        return $clinicId ? Clinic::find($clinicId) : null;
    }

    public function getGreetingProperty(): string
    {
        $hour = now()->hour;

        return match (true) {
            $hour < 12 => 'Bom dia',
            $hour < 18 => 'Boa tarde',
            default => 'Boa noite',
        };
    }

    /** Mesma fonte de números do PDF exportado — ver App\Support\MonthlyReport. */
    public function getReportProperty(): ?MonthlyReport
    {
        return $this->clinic ? new MonthlyReport($this->clinic, $this->month) : null;
    }

    public function getCardsProperty(): ?array
    {
        return $this->report?->cards();
    }

    public function getRevenueByCategoryProperty()
    {
        return $this->report?->revenueByCategory() ?? collect();
    }

    public function getExpenseByCategoryProperty()
    {
        return $this->report?->expenseByCategory() ?? collect();
    }

    public function getAppointmentCountsProperty(): ?array
    {
        $clinic = $this->clinic;

        if (! $clinic || ! $clinic->has_scheduling) {
            return null;
        }

        $base = PatientSchedule::where('clinic_id', $clinic->id)->where('status', '!=', 'Cancelled');

        return [
            'hoje' => (clone $base)->whereDate('schedule_date', now()->toDateString())->count(),
            'semana' => (clone $base)->whereBetween('schedule_date', [now(), now()->addDays(7)])->count(),
            'mes' => (clone $base)->whereBetween('schedule_date', [now(), now()->endOfMonth()])->count(),
        ];
    }

    public function getTimelineProperty()
    {
        return $this->report?->timeline() ?? collect();
    }

    public function render()
    {
        return view('livewire.dashboard');
    }
}
