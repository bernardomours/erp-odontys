<?php

namespace App\Livewire\CategoriasFinanceiras;

use App\Models\Clinic;
use App\Models\FinancialCategory;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    #[Locked]
    public int $categoryId;

    public $clinic_id;
    public $name;
    public $type;
    public bool $is_active = true;

    public function mount(FinancialCategory $financialCategory)
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);

        $this->authorize('update', $financialCategory);

        $this->categoryId = $financialCategory->id;
        $this->clinic_id = $financialCategory->clinic_id;
        $this->name = $financialCategory->name;
        $this->type = $financialCategory->type;
        $this->is_active = $financialCategory->is_active;
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function save()
    {
        $category = FinancialCategory::findOrFail($this->categoryId);

        $this->authorize('update', $category);

        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'name' => 'required|max:255',
            'type' => 'required|in:revenue,expense',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $category->clinic_id;

        $category->update([
            'clinic_id' => $clinicId,
            'name' => $this->name,
            'type' => $this->type,
            'is_active' => $this->is_active,
        ]);

        session()->flash('status', 'Categoria atualizada com sucesso!');

        return $this->redirectRoute('categorias-financeiras.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.categorias-financeiras.edit');
    }
}
