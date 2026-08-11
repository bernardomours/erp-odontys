<?php

namespace App\Livewire\Produtos;

use App\Models\Clinic;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public $clinic_id;
    public $name;
    public $unit = 'un';
    public $minimum_stock = 5;
    public $current_stock = 0;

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
            'unit' => 'required|max:10',
            // Decimal: a unidade pode ser kg/ml, então 0,8 precisa passar.
            'minimum_stock' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $user->clinic_id;

        abort_if(! $clinicId, 403);

        Product::create([
            'clinic_id' => $clinicId,
            'name' => $this->name,
            'unit' => $this->unit,
            'minimum_stock' => $this->minimum_stock,
            'current_stock' => $this->current_stock,
        ]);

        session()->flash('status', 'Produto cadastrado com sucesso!');

        return $this->redirectRoute('produtos.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.produtos.create');
    }
}
