<?php

namespace App\Livewire\Saidas;

use App\Models\Installment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Lista PARCELAS a pagar, organizadas por vencimento — é a visão que responde "o que vence
 * essa semana", que é o uso real de contas a pagar.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $month = '';

    #[Url]
    public string $status = '';

    public string $search = '';

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        if (! $this->month) {
            $this->month = now()->format('Y-m');
        }
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedMonth()
    {
        $this->resetPage();
    }

    public function updatedStatus()
    {
        $this->resetPage();
    }

    public function clearPeriod()
    {
        $this->month = '';
        $this->resetPage();
    }

    public function markAsPaid(int $installmentId)
    {
        $installment = Installment::expenses()->findOrFail($installmentId);

        $this->authorize('update', $installment);

        $installment->markAsPaid(now()->toDateString(), Auth::id());
    }

    public function markAsPending(int $installmentId)
    {
        $installment = Installment::expenses()->findOrFail($installmentId);

        $this->authorize('update', $installment);

        $installment->markAsPending();
    }

    public function render()
    {
        $user = Auth::user();
        $hoje = now()->toDateString();

        $base = Installment::query()
            ->expenses()
            ->when(! $user->isAdmin(), fn (Builder $q) => $q->where('clinic_id', $user->clinic_id))
            ->when($this->month, fn (Builder $q) => $q
                ->whereYear('due_date', substr($this->month, 0, 4))
                ->whereMonth('due_date', substr($this->month, 5, 2)))
            ->when($this->search, fn (Builder $q) => $q->whereHas('expense', function (Builder $e) {
                $e->where('description', 'like', "%{$this->search}%")
                    ->orWhereHas('supplier', fn (Builder $s) => $s->where('name', 'like', "%{$this->search}%"));
            }))
            ->when($this->status === 'paid', fn (Builder $q) => $q->paid())
            ->when($this->status === 'overdue', fn (Builder $q) => $q->overdue())
            ->when($this->status === 'upcoming', fn (Builder $q) => $q->upcoming());

        return view('livewire.saidas.index', [
            'installments' => $base->clone()
                ->with(['expense.supplier:id,name', 'expense.category:id,name', 'expense.productPurchase:id'])
                ->orderBy('due_date')
                ->paginate(15),
            'totalOverdue' => (clone $base)->where('status', 'pending')->whereDate('due_date', '<', $hoje)->sum('amount'),
            'totalUpcoming' => (clone $base)->where('status', 'pending')->whereDate('due_date', '>=', $hoje)->sum('amount'),
            'totalPaid' => (clone $base)->where('status', 'paid')->sum('amount'),
        ]);
    }
}
