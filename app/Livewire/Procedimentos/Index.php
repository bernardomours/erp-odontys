<?php

namespace App\Livewire\Procedimentos;

use App\Models\Procedure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    /** Procedimento com a receita aberta na pré-visualização. */
    #[Locked]
    public ?int $previewId = null;

    public function updatedSearch()
    {
        $this->resetPage();
    }

    /** Estoque acompanha a agenda — a mesma trava de Produtos, Compras e da receita. */
    public function canManageMaterials(): bool
    {
        $user = Auth::user();

        return $user->isAdmin() || (bool) $user->clinic?->has_scheduling;
    }

    public function verMateriais(int $procedureId)
    {
        abort_unless($this->canManageMaterials(), 403);

        $procedure = Procedure::findOrFail($procedureId);

        $this->authorize('view', $procedure);

        $this->previewId = $procedure->id;
    }

    public function fecharPreview()
    {
        $this->previewId = null;
    }

    public function getPreviewProperty(): ?Procedure
    {
        if (! $this->previewId || ! $this->canManageMaterials()) {
            return null;
        }

        $procedure = Procedure::with('products:id,name,unit,current_stock')->find($this->previewId);

        if (! $procedure) {
            return null;
        }

        $this->authorize('view', $procedure);

        return $procedure;
    }

    public function render()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        $procedures = Procedure::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('clinic_id', $user->clinic_id))
            ->when($this->search, fn (Builder $query) => $query->where('name', 'like', "%{$this->search}%"))
            // withCount pra mostrar "N materiais" sem carregar a receita de cada linha.
            ->withCount('products')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.procedimentos.index', [
            'procedures' => $procedures,
        ]);
    }
}
