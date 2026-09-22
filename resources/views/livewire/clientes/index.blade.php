@php
    $abas = ['ativos' => 'Ativos', 'inativos' => 'Inativos'];

    // A lixeira só aparece pra quem pode restaurar.
    if ($podeGerenciar) {
        $abas['lixeira'] = 'Lixeira';
    }

    $naLixeira = $situacao === 'lixeira';
    $idsDaPagina = $customers->pluck('id')->map(fn ($id) => (string) $id)->values();
    $qtdSelecionados = count($selecionados);
@endphp

<div class="space-y-6">

    <!-- Cabeçalho da Página -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500 mb-1">
                <a href="{{ route('clientes.index') }}"><span>Clientes</span> <span class="mx-1">></span></a> <span>Listar</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Clientes</h1>
        </div>

        <a href="{{ route('clientes.create') }}" wire:navigate class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Cadastrar Cliente
        </a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    @if (session('aviso'))
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('aviso') }}</div>
    @endif

    <!-- Container da Tabela (Card) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

        <!-- Abas + busca -->
        <div class="px-4 pt-3 border-b border-gray-100 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <nav class="flex gap-6 -mb-px">
                @foreach ($abas as $chave => $rotulo)
                    <button
                        wire:click="$set('situacao', '{{ $chave }}')"
                        @class([
                            'pb-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2',
                            'border-blue-600 text-blue-700' => $situacao === $chave,
                            'border-transparent text-gray-500 hover:text-gray-800' => $situacao !== $chave,
                        ])
                    >
                        {{ $rotulo }}
                        <span class="text-xs tabular-nums {{ $situacao === $chave ? 'text-blue-500' : 'text-gray-400' }}">{{ $contagem[$chave] }}</span>
                    </button>
                @endforeach
            </nav>

            <div class="relative w-full sm:w-72 pb-3">
                <div class="absolute inset-y-0 left-0 pl-3 pb-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Pesquisar..." class="block w-full pl-10 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-colors">
            </div>
        </div>

        <!-- Barra de ações em lote: só aparece com algo marcado. -->
        @if ($podeGerenciar && $qtdSelecionados > 0)
            <div class="px-4 py-2.5 bg-blue-50 border-b border-blue-100 flex flex-wrap items-center gap-3 text-sm">
                <span class="font-medium text-blue-900 tabular-nums">
                    {{ $qtdSelecionados }} {{ $qtdSelecionados === 1 ? 'selecionado' : 'selecionados' }}
                </span>

                <span class="flex-1"></span>

                @if ($naLixeira)
                    <button wire:click="restaurar" class="px-3 py-1.5 bg-white border border-gray-300 rounded-lg font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                        Restaurar
                    </button>
                @else
                    @if ($situacao === 'ativos')
                        <button wire:click="inativar" class="px-3 py-1.5 bg-white border border-gray-300 rounded-lg font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                            Inativar
                        </button>
                    @else
                        <button wire:click="reativar" class="px-3 py-1.5 bg-white border border-gray-300 rounded-lg font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                            Reativar
                        </button>
                    @endif

                    <button wire:click="moverParaLixeira"
                            wire:confirm="Mover {{ $qtdSelecionados }} {{ $qtdSelecionados === 1 ? 'paciente' : 'pacientes' }} para a lixeira? O prontuário é preservado e dá para restaurar depois."
                            class="px-3 py-1.5 bg-white border border-red-200 rounded-lg font-medium text-red-600 hover:bg-red-50 transition-colors">
                        Mover para a lixeira
                    </button>
                @endif

                <button wire:click="limparSelecao" class="px-2 py-1.5 text-gray-500 hover:text-gray-800 transition-colors">
                    Cancelar
                </button>
            </div>
        @endif

        @if ($naLixeira)
            <p class="px-6 py-3 text-xs text-gray-500 bg-gray-50 border-b border-gray-100">
                Pacientes na lixeira não aparecem em buscas nem podem ser agendados, mas o prontuário e o
                histórico continuam guardados. Não há exclusão definitiva: prontuário é registro que a
                clínica precisa manter.
            </p>
        @endif

        <!-- Tabela -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-600">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-100">
                    <tr>
                        @if ($podeGerenciar)
                            <th scope="col" class="pl-6 pr-2 py-4 w-10">
                                {{-- Marca/desmarca a página inteira. Os ids vão pro servidor, que
                                     revalida cada um — isto é só conveniência de tela. --}}
                                <input type="checkbox"
                                       x-data="{ ids: @js($idsDaPagina) }"
                                       x-bind:checked="ids.length > 0 && ids.every(id => $wire.selecionados.map(String).includes(id))"
                                       x-on:change="$wire.set('selecionados', $event.target.checked ? ids : [])"
                                       @disabled($customers->isEmpty())
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                       aria-label="Selecionar todos desta página">
                            </th>
                        @endif
                        <th scope="col" class="px-6 py-4 font-semibold">Nome</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Contato</th>
                        @if ($naLixeira)
                            <th scope="col" class="px-6 py-4 font-semibold">Excluído</th>
                        @else
                            <th scope="col" class="px-6 py-4 font-semibold">Nascimento</th>
                            <th scope="col" class="px-6 py-4 font-semibold">Endereço</th>
                            <th scope="col" class="px-6 py-4 font-semibold">Status</th>
                        @endif
                        @if(Auth::user()->isAdmin())
                            <th scope="col" class="px-6 py-4 font-semibold">Clínica</th>
                        @endif
                        <th scope="col" class="px-6 py-4 text-right font-semibold">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($customers as $customer)
                        <tr wire:key="paciente-{{ $customer->id }}"
                            @class([
                                'transition-colors',
                                'bg-blue-50/40' => in_array((string) $customer->id, array_map('strval', $selecionados), true),
                                'hover:bg-gray-50/50' => ! in_array((string) $customer->id, array_map('strval', $selecionados), true),
                            ])>
                            @if ($podeGerenciar)
                                <td class="pl-6 pr-2 py-4">
                                    <input type="checkbox" wire:model.live="selecionados" value="{{ $customer->id }}"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                           aria-label="Selecionar {{ $customer->name }}">
                                </td>
                            @endif

                            <!-- Cliente & Documento -->
                            <td class="px-6 py-4">
                                <div class="font-bold {{ $naLixeira ? 'text-gray-500' : 'text-gray-900' }}">{{ $customer->name }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $customer->cpf_cnpj ?? 'Sem documento' }}</div>
                            </td>

                            <!-- Contato & Email -->
                            <td class="px-6 py-4">
                                <div class="flex items-center {{ $naLixeira ? 'text-gray-500' : 'text-blue-600' }} font-medium">
                                    <svg class="w-3.5 h-3.5 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                    {{ $customer->phone ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $customer->email ?? 'Sem e-mail' }}</div>
                            </td>

                            @if ($naLixeira)
                                <!-- Quando e por quem: a primeira pergunta quando um paciente some. -->
                                <td class="px-6 py-4">
                                    <div class="text-gray-700 tabular-nums">{{ $customer->deleted_at->format('d/m/Y H:i') }}</div>
                                    <div class="text-xs text-gray-500 mt-0.5">por {{ $customer->deletedBy->name ?? 'usuário removido' }}</div>
                                </td>
                            @else
                                <!-- Nascimento -->
                                <td class="px-6 py-4">
                                    {{ $customer->birth_date ? \Carbon\Carbon::parse($customer->birth_date)->format('d/m/Y') : '-' }}
                                </td>

                                <!-- Endereço -->
                                <td class="px-6 py-4 max-w-xs truncate" title="{{ $customer->street ? "{$customer->street}, {$customer->number}" . ($customer->complement ? " ({$customer->complement})" : '') . " - {$customer->neighborhood}, {$customer->city}/{$customer->state}" : '-' }}">
                                    @if($customer->street)
                                        {{ $customer->street }}, {{ $customer->number }}
                                        {{ $customer->complement ? "({$customer->complement})" : '' }} -
                                        {{ $customer->neighborhood }}, {{ $customer->city }}/{{ $customer->state }}
                                    @else
                                        -
                                    @endif
                                </td>

                                <!-- Status -->
                                <td class="px-6 py-4">
                                    @if($customer->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 border border-green-200">
                                            Ativo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200">
                                            Inativo
                                        </span>
                                    @endif
                                </td>
                            @endif

                            <!-- Clínica (Apenas Admin) -->
                            @if(Auth::user()->isAdmin())
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ $customer->clinic->name ?? '-' }}
                                    </span>
                                </td>
                            @endif

                            <!-- Ações -->
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @if ($naLixeira)
                                    <button wire:click="restaurarUm({{ $customer->id }})" class="text-blue-600 hover:text-blue-800 text-sm font-medium transition-colors">
                                        Restaurar
                                    </button>
                                @else
                                    <a href="{{ route('clientes.show', $customer) }}" wire:navigate class="text-blue-600 hover:text-blue-800 text-sm font-medium transition-colors">
                                        Abrir prontuário
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="px-6 py-8 text-center text-gray-500">
                                @if ($naLixeira)
                                    A lixeira está vazia.
                                @elseif ($situacao === 'inativos')
                                    Nenhum paciente inativo.
                                @else
                                    Nenhum cliente encontrado.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        @if($customers->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $customers->links() }}
            </div>
        @endif

    </div>
</div>
