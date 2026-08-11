<?php

namespace App\Livewire\CategoriasFinanceiras;

use App\Models\Clinic;
use App\Models\FinancialCategory;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public $clinic_id;
    public $name;
    public $type = 'revenue';
    public bool $is_active = true;

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);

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
            'type' => 'required|in:revenue,expense',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $user->clinic_id;

        abort_if(! $clinicId, 403);

        FinancialCategory::create([
            'clinic_id' => $clinicId,
            'name' => $this->name,
            'type' => $this->type,
            'is_active' => $this->is_active,
        ]);

        session()->flash('status', 'Categoria cadastrada com sucesso!');

        return $this->redirectRoute('categorias-financeiras.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.categorias-financeiras.create');
    }
}
