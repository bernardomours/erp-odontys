<?php

namespace App\Livewire\Procedimentos;

use App\Livewire\Concerns\ManagesProcedureMaterials;
use App\Models\Clinic;
use App\Models\Procedure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    use ManagesProcedureMaterials;

    #[Locked]
    public int $procedureId;

    public $clinic_id;
    public $name;
    public $base_price;
    public $duration_minutes;
    public bool $is_active = true;

    public function mount(Procedure $procedure)
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);

        $this->authorize('update', $procedure);

        $this->procedureId = $procedure->id;
        $this->clinic_id = $procedure->clinic_id;
        $this->name = $procedure->name;
        $this->base_price = $procedure->base_price;
        $this->duration_minutes = $procedure->duration_minutes;
        $this->is_active = $procedure->is_active;

        $this->carregarMateriais($procedure);
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function save()
    {
        $procedure = Procedure::findOrFail($this->procedureId);

        $this->authorize('update', $procedure);

        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'name' => 'required|max:255',
            'base_price' => 'required|numeric|min:0',
            'duration_minutes' => 'required|integer|min:5|max:600',
        ] + $this->regrasDosMateriais(), $this->mensagensDosMateriais());

        $clinicId = $user->isAdmin() ? $this->clinic_id : $procedure->clinic_id;

        DB::transaction(function () use ($procedure, $clinicId) {
            $procedure->update([
                'clinic_id' => $clinicId,
                'name' => $this->name,
                'base_price' => $this->base_price,
                'duration_minutes' => $this->duration_minutes,
                'is_active' => $this->is_active,
            ]);

            $this->sincronizarMateriais($procedure->refresh());
        });

        session()->flash('status', 'Procedimento atualizado com sucesso!');

        return $this->redirectRoute('procedimentos.index', navigate: true);
    }

    private function resolvedClinicId(): ?int
    {
        $user = Auth::user();

        return $user->isAdmin() ? $this->clinic_id : $user->clinic_id;
    }

    public function render()
    {
        return view('livewire.procedimentos.edit');
    }
}
