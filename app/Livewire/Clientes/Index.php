<?php

namespace App\Livewire\Clientes;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    /** ativos | inativos | lixeira */
    #[Url]
    public string $situacao = 'ativos';

    /**
     * Ids marcados nas caixas de seleção. Vêm do navegador, então **nunca** são usados direto:
     * `pacientesSelecionados()` refaz a busca com o escopo da clínica e passa cada um pela
     * policy. Um id de outra clínica colocado aqui por request forjada simplesmente não volta.
     */
    public array $selecionados = [];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedSituacao()
    {
        // A lixeira é só de quem pode restaurar; um operator não precisa nem saber o que tem lá.
        if (! in_array($this->situacao, ['ativos', 'inativos', 'lixeira'], true)
            || ($this->situacao === 'lixeira' && ! Auth::user()->canManagePatients())) {
            $this->situacao = 'ativos';
        }

        $this->selecionados = [];
        $this->resetPage();
    }

    /** Mudar de página limpa a seleção: marcar "todos" vale só para o que está na tela. */
    public function updatedPage()
    {
        $this->selecionados = [];
    }

    public function limparSelecao()
    {
        $this->selecionados = [];
    }

    // ------------------------------------------------------------------ Ações em lote

    public function inativar()
    {
        $pacientes = $this->pacientesSelecionados('deactivate');

        $pacientes->each(fn (Customer $c) => $c->update(['is_active' => false]));

        $this->concluir($pacientes->count() . ' ' . ($pacientes->count() === 1 ? 'paciente inativado' : 'pacientes inativados') . '.');
    }

    public function reativar()
    {
        $pacientes = $this->pacientesSelecionados('deactivate');

        $pacientes->each(fn (Customer $c) => $c->update(['is_active' => true]));

        $this->concluir($pacientes->count() . ' ' . ($pacientes->count() === 1 ? 'paciente reativado' : 'pacientes reativados') . '.');
    }

    /**
     * Soft delete, nunca exclusão definitiva — o paciente carrega prontuário, que por lei
     * precisa ser guardado (ver `CustomerPolicy::forceDelete`).
     *
     * Quem tem atendimento marcado fica de fora: o horário continuaria ocupado na agenda
     * apontando para um paciente que ninguém mais consegue selecionar. O resto do lote segue.
     */
    public function moverParaLixeira()
    {
        $pacientes = $this->pacientesSelecionados('delete')->loadCount('upcomingAppointments');

        [$bloqueados, $liberados] = $pacientes->partition(fn (Customer $c) => $c->upcoming_appointments_count > 0);

        $liberados->each(fn (Customer $c) => $c->moveToTrash(Auth::user()));

        $mensagem = $liberados->count() . ' ' . ($liberados->count() === 1 ? 'paciente movido' : 'pacientes movidos') . ' para a lixeira.';

        if ($bloqueados->isNotEmpty()) {
            session()->flash('aviso', 'Não foram para a lixeira porque têm atendimento marcado: '
                . $bloqueados->pluck('name')->implode(', ')
                . '. Cancele ou conclua esses atendimentos antes.');
        }

        $this->concluir($mensagem);
    }

    public function restaurar()
    {
        $pacientes = $this->pacientesSelecionados('restore', lixeira: true);

        $pacientes->each(fn (Customer $c) => $c->restoreFromTrash());

        $this->concluir($pacientes->count() . ' ' . ($pacientes->count() === 1 ? 'paciente restaurado' : 'pacientes restaurados') . '.');
    }

    public function restaurarUm(int $customerId)
    {
        $this->selecionados = [$customerId];

        $this->restaurar();
    }

    /**
     * A única porta pela qual os ids do navegador viram registros.
     *
     * 1. papel: só `clinic_admin` e admin — as caixas nem aparecem pro operator, mas a
     *    checagem é aqui, porque esconder na tela não protege nada;
     * 2. escopo: a query já nasce limitada à clínica do usuário;
     * 3. policy: cada registro passa pela ability da ação.
     */
    private function pacientesSelecionados(string $ability, bool $lixeira = false): Collection
    {
        $user = Auth::user();

        abort_unless($user->canManagePatients(), 403);

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selecionados))));

        if ($ids === []) {
            return collect();
        }

        $pacientes = Customer::query()
            ->when($lixeira, fn (Builder $q) => $q->onlyTrashed())
            ->when(! $user->isAdmin(), fn (Builder $q) => $q->where('clinic_id', $user->clinic_id))
            ->whereIn('id', $ids)
            ->get();

        $pacientes->each(fn (Customer $c) => $this->authorize($ability, $c));

        return $pacientes;
    }

    private function concluir(string $mensagem): void
    {
        $this->selecionados = [];

        session()->flash('status', $mensagem);
    }

    // ------------------------------------------------------------------ Render

    public function render()
    {
        $user = Auth::user();

        // Admin enxerga todas as clínicas; demais papéis ficam restritos à própria clínica.
        abort_if(! $user->isAdmin() && ! $user->clinic_id, 403);

        $escopo = fn () => Customer::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('clinic_id', $user->clinic_id));

        $customers = $escopo()
            ->when($this->situacao === 'lixeira', fn (Builder $q) => $q->onlyTrashed()->with('deletedBy:id,name'))
            ->when($this->situacao === 'ativos', fn (Builder $q) => $q->where('is_active', true))
            ->when($this->situacao === 'inativos', fn (Builder $q) => $q->where('is_active', false))
            ->when($this->search, function (Builder $query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                      ->orWhere('cpf_cnpj', 'like', "%{$this->search}%")
                      ->orWhere('phone', 'like', "%{$this->search}%")
                      ->orWhere('email', 'like', "%{$this->search}%");
                });
            })
            ->orderBy($this->situacao === 'lixeira' ? 'deleted_at' : 'name', $this->situacao === 'lixeira' ? 'desc' : 'asc')
            ->paginate(10);

        return view('livewire.clientes.index', [
            'customers' => $customers,
            'podeGerenciar' => $user->canManagePatients(),
            'contagem' => [
                'ativos' => $escopo()->where('is_active', true)->count(),
                'inativos' => $escopo()->where('is_active', false)->count(),
                'lixeira' => $user->canManagePatients() ? $escopo()->onlyTrashed()->count() : 0,
            ],
        ]);
    }
}
