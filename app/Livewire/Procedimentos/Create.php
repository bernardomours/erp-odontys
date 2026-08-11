<?php

namespace App\Livewire\Procedimentos;

use App\Livewire\Concerns\ManagesProcedureMaterials;
use App\Models\Clinic;
use App\Models\Procedure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    use ManagesProcedureMaterials;

    public $clinic_id;
    public $name;
    public $base_price;
    public $duration_minutes = 30;
    public bool $is_active = true;

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);

        if (! $user->isAdmin()) {
            $this->clinic_id = $user->clinic_id;
        }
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

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'name' => 'required|max:255',
            'base_price' => 'required|numeric|min:0',
            'duration_minutes' => 'required|integer|min:5|max:600',
        ] + $this->regrasDosMateriais(), $this->mensagensDosMateriais());

        $clinicId = $user->isAdmin() ? $this->clinic_id : $user->clinic_id;

        abort_if(! $clinicId, 403);

        DB::transaction(function () use ($clinicId) {
            $procedure = Procedure::create([
                'clinic_id' => $clinicId,
                'name' => $this->name,
                'base_price' => $this->base_price,
                'duration_minutes' => $this->duration_minutes,
                'is_active' => $this->is_active,
            ]);

            $this->sincronizarMateriais($procedure);
        });

        session()->flash('status', 'Procedimento cadastrado com sucesso!');

        return $this->redirectRoute('procedimentos.index', navigate: true);
    }

    private function resolvedClinicId(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }

    public function render()
    {
        return view('livewire.procedimentos.create');
    }
}
