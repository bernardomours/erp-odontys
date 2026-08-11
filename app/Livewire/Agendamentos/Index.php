<?php

namespace App\Livewire\Agendamentos;

use App\Models\Clinic;
use App\Models\PatientSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public const START_HOUR = 7;

    public const END_HOUR = 20;

    public const SLOT_MINUTES = 30;

    #[Url]
    public ?string $week = null;

    #[Url(as: 'clinic')]
    public ?int $clinicId = null;

    #[Url(as: 'professionalId')]
    public ?int $professionalId = null;

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        if (! $this->week) {
            $this->week = now()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        }

        if ($user->isAdmin()) {
            $this->clinicId = $this->clinicId ?: Clinic::orderBy('name')->value('id');
        } else {
            $this->clinicId = $user->clinic_id;
        }

        if (! $this->professionalId || ! $this->professionalBelongsToClinic($this->professionalId)) {
            $this->professionalId = (! $user->isAdmin() && $user->clinic_id === $this->clinicId)
                ? $user->id
                : User::where('clinic_id', $this->clinicId)->orderBy('name')->value('id');
        }
    }

    public function updatedClinicId()
    {
        $this->professionalId = User::where('clinic_id', $this->clinicId)->orderBy('name')->value('id');
    }

    public function goToToday()
    {
        $this->week = now()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
    }

    public function previousWeek()
    {
        $this->week = Carbon::parse($this->week)->subWeek()->format('Y-m-d');
    }

    public function nextWeek()
    {
        $this->week = Carbon::parse($this->week)->addWeek()->format('Y-m-d');
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getProfessionalsProperty()
    {
        return $this->clinicId
            ? User::where('clinic_id', $this->clinicId)->orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function getWeekDaysProperty()
    {
        $start = Carbon::parse($this->week);

        return collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));
    }

    public function getAppointmentsByDayProperty()
    {
        if (! $this->clinicId || ! $this->professionalId) {
            return collect();
        }

        $start = Carbon::parse($this->week)->startOfDay();
        $end = $start->copy()->addDays(6)->endOfDay();

        return PatientSchedule::query()
            ->where('clinic_id', $this->clinicId)
            ->where('user_id', $this->professionalId)
            ->whereBetween('schedule_date', [$start, $end])
            ->with(['customer:id,name', 'procedure:id,name'])
            ->orderBy('schedule_date')
            ->get()
            ->groupBy(fn (PatientSchedule $appointment) => $appointment->schedule_date->format('Y-m-d'));
    }

    private function professionalBelongsToClinic(int $professionalId): bool
    {
        return User::where('clinic_id', $this->clinicId)->where('id', $professionalId)->exists();
    }

    public function render()
    {
        return view('livewire.agendamentos.index');
    }
}
