<div class="space-y-6">

    <!-- Cabeçalho da Página -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500 mb-1">
                <span>Procedimentos</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Procedimentos</h1>
        </div>

        <a href="{{ route('procedimentos.create') }}" wire:navigate class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Cadastrar Procedimento
        </a>
    </div>

    <!-- Container da Tabela (Card) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

        <div class="p-4 border-b border-gray-100 flex justify-end">
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Pesquisar..." class="block w-full pl-10 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-colors">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-600">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-semibold">Procedimento</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Valor Base</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Duração</th>
                        @if($this->canManageMaterials())
                            <th scope="col" class="px-6 py-4 font-semibold">Materiais</th>
                        @endif
                        <th scope="col" class="px-6 py-4 font-semibold">Status</th>
                        @if(Auth::user()->isAdmin())
                            <th scope="col" class="px-6 py-4 font-semibold">Clínica</th>
                        @endif
                        <th scope="col" class="px-6 py-4 text-right font-semibold">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($procedures as $procedure)
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4 font-bold text-gray-900">{{ $procedure->name }}</td>

                            <td class="px-6 py-4">
                                R$ {{ number_format($procedure->base_price, 2, ',', '.') }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $procedure->duration_minutes }} min
                            </td>

                            @if($this->canManageMaterials())
                            <td class="px-6 py-4">
                                @if($procedure->products_count > 0)
                                    <button wire:click="verMateriais({{ $procedure->id }})"
                                            class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100 hover:bg-blue-100 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        {{ $procedure->products_count }} {{ $procedure->products_count === 1 ? 'material' : 'materiais' }}
                                    </button>
                                @else
                                    <span class="text-xs text-gray-300">Sem materiais</span>
                                @endif
                            </td>
                            @endif

                            <td class="px-6 py-4">
                                @if($procedure->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 border border-green-200">Ativo</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 border border-red-200">Inativo</span>
                                @endif
                            </td>

                            @if(Auth::user()->isAdmin())
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ $procedure->clinic->name ?? '-' }}
                                    </span>
                                </td>
                            @endif

                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('procedimentos.edit', $procedure) }}" wire:navigate class="text-blue-600 hover:text-blue-800 text-sm font-medium transition-colors">
                                    Editar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="px-6 py-8 text-center text-gray-500">
                                Nenhum procedimento encontrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($procedures->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $procedures->links() }}
            </div>
        @endif

    </div>

    <!-- Pré-visualização da receita do procedimento -->
    @if($this->preview)
        @php $procedure = $this->preview; @endphp

        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40"
             wire:click.self="fecharPreview"
             x-data
             x-on:keydown.escape.window="$wire.fecharPreview()">

            <div class="bg-white rounded-xl shadow-xl border border-gray-100 w-full max-w-lg max-h-[85vh] flex flex-col">

                <div class="flex items-start justify-between gap-4 p-5 border-b border-gray-100">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-gray-900 truncate">{{ $procedure->name }}</h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Materiais baixados do estoque a cada atendimento faturado.
                        </p>
                    </div>
                    <button wire:click="fecharPreview" class="shrink-0 p-1 text-gray-300 hover:text-gray-700 transition-colors" aria-label="Fechar">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="overflow-y-auto">
                    <table class="w-full text-sm">
                        <thead class="text-xs text-gray-500 uppercase tracking-wider bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-5 py-2.5 text-left font-semibold">Material</th>
                                <th class="px-5 py-2.5 text-right font-semibold">Consumo</th>
                                <th class="px-5 py-2.5 text-right font-semibold">Em estoque</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach($procedure->products as $material)
                                @php
                                    $gasto = (float) $material->pivot->quantity;
                                    $estoque = (float) $material->current_stock;
                                    $rende = $gasto > 0 ? floor($estoque / $gasto) : null;
                                @endphp
                                <tr>
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-gray-900">{{ $material->name }}</div>
                                        @if($rende !== null)
                                            <div class="text-xs text-gray-400 mt-0.5">
                                                {{-- Traduz o estoque para a pergunta que o profissional realmente faz. --}}
                                                Dá para {{ max($rende, 0) }} {{ $rende === 1.0 ? 'atendimento' : 'atendimentos' }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right text-gray-900 tabular-nums whitespace-nowrap">
                                        {{ \App\Support\Quantity::format($gasto, $material->unit) }}
                                    </td>
                                    <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap {{ $estoque < $gasto ? 'text-red-600 font-medium' : 'text-gray-500' }}">
                                        {{ \App\Support\Quantity::format($estoque, $material->unit) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between gap-3 p-5 border-t border-gray-100 bg-gray-50">
                    <a href="{{ route('procedimentos.edit', $procedure) }}" wire:navigate class="text-sm font-medium text-blue-600 hover:text-blue-800 transition-colors">
                        Editar materiais
                    </a>
                    <button wire:click="fecharPreview" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                        Fechar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
