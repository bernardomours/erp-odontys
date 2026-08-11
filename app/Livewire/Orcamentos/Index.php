<?php

namespace App\Livewire\Orcamentos;

use App\Models\TreatmentPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    /** all | draft | approved | rejected | expired */
    #[Url]
    public string $situacao = 'all';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedSituacao()
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_financial, 403);
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        $base = TreatmentPlan::query()
            ->when(! $user->isAdmin(), fn (Builder $q) => $q->where('clinic_id', $user->clinic_id));

        $plans = (clone $base)
            ->with(['customer:id,name', 'professional:id,name'])
            ->when($this->search, fn (Builder $q) => $q
                ->whereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$this->search}%")))
            ->when($this->situacao !== 'all', fn (Builder $q) => $this->aplicarSituacao($q))
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.orcamentos.index', [
            'plans' => $plans,
            'resumo' => $this->resumo(clone $base),
        ]);
    }

    /**
     * "Vencido" não existe como valor no banco — é `draft` com `valid_until` no passado. O
     * filtro traduz isso em SQL em vez de materializar uma coluna que precisaria de cron.
     */
    private function aplicarSituacao(Builder $query): Builder
    {
        $hoje = now()->toDateString();

        return match ($this->situacao) {
            'expired' => $query->where('status', 'draft')->whereNotNull('valid_until')->whereDate('valid_until', '<', $hoje),
            'draft' => $query->where('status', 'draft')
                ->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $hoje)),
            'approved', 'rejected' => $query->where('status', $this->situacao),
            default => $query,
        };
    }

    /** Os números que respondem "o que está parado esperando resposta". */
    private function resumo(Builder $base): array
    {
        $hoje = now()->toDateString();

        $emAberto = (clone $base)->where('status', 'draft')
            ->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $hoje));

        return [
            'em_aberto' => (clone $emAberto)->count(),
            'em_aberto_valor' => (float) (clone $emAberto)->sum('total_amount'),
            'aprovado_valor' => (float) (clone $base)->where('status', 'approved')->sum('total_amount'),
            'vencidos' => (clone $base)->where('status', 'draft')
                ->whereNotNull('valid_until')->whereDate('valid_until', '<', $hoje)->count(),
        ];
    }
}
