@props(['materiais', 'produtos', 'clinicaEscolhida' => true])

<div>
    <div class="flex flex-wrap items-baseline justify-between gap-2 mb-1">
        <h3 class="text-sm font-semibold text-gray-700">Materiais consumidos</h3>
        <span class="text-xs text-gray-400">Opcional</span>
    </div>
    <p class="text-xs text-gray-400 mb-4">
        O que este procedimento gasta a cada atendimento. Ao faturar, essas quantidades saem do
        estoque automaticamente.
    </p>

    @if(! $clinicaEscolhida)
        {{-- Distinção que importa: sem clínica escolhida não dá pra saber quais produtos
             listar. Dizer "nenhum produto cadastrado" aqui manda o usuário cadastrar um
             produto que já existe. --}}
        <div class="rounded-lg border border-dashed border-gray-200 px-4 py-6 text-center">
            <p class="text-sm text-gray-400">
                Escolha a clínica acima para ver os produtos disponíveis.
            </p>
        </div>
    @elseif($produtos->isEmpty())
        <div class="rounded-lg border border-dashed border-gray-200 px-4 py-6 text-center">
            <p class="text-sm text-gray-400">
                Nenhum produto cadastrado ainda.
                <a href="{{ route('produtos.create') }}" wire:navigate class="text-blue-600 hover:underline">Cadastre um produto</a>
                para montar a lista de materiais.
            </p>
        </div>
    @else
        <div class="space-y-2">
            @foreach($materiais as $indice => $material)
                <div class="flex flex-wrap items-start gap-2" wire:key="material-{{ $indice }}">
                    <div class="flex-1 min-w-[200px]">
                        <select wire:model="materiais.{{ $indice }}.product_id"
                                class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                            <option value="">Selecione o material</option>
                            @foreach($produtos as $produto)
                                <option value="{{ $produto->id }}">
                                    {{ $produto->name }} ({{ $produto->unit }}) — em estoque: {{ \App\Support\Quantity::format($produto->current_stock) }}
                                </option>
                            @endforeach
                        </select>
                        @error("materiais.{$indice}.product_id") <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="w-32">
                        <input type="number" step="0.001" min="0.001"
                               wire:model="materiais.{{ $indice }}.quantity"
                               placeholder="Qtd."
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        @error("materiais.{$indice}.quantity") <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <button type="button" wire:click="removerMaterial({{ $indice }})"
                            class="mt-1.5 p-1.5 text-gray-300 hover:text-red-600 transition-colors" title="Remover material">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            @endforeach
        </div>

        <button type="button" wire:click="adicionarMaterial"
                class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-800 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Adicionar material
        </button>

        <p class="mt-3 text-xs text-gray-400">
            A unidade é a do produto — se o algodão é cadastrado em kg, informe 0,8 para 800 g.
        </p>
    @endif
</div>
