<?php

namespace App\Livewire\CategoriasFinanceiras;

use App\Models\FinancialCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        $categories = FinancialCategory::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('clinic_id', $user->clinic_id))
            ->when($this->search, fn (Builder $query) => $query->where('name', 'like', "%{$this->search}%"))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.categorias-financeiras.index', [
            'categories' => $categories,
        ]);
    }
}
