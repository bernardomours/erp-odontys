@props(['itens', 'procedures', 'pendencias' => [], 'total', 'itensTotal', 'desconto', 'readonly' => false])

<div class="space-y-6">

    {{-- As pendências do odontograma: a razão de o orçamento nascer aqui e não do zero. --}}
    @if(! $readonly && count($pendencias) > 0)
        <div class="rounded-lg border border-blue-100 bg-blue-50/50 p-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-1">
                <h3 class="text-sm font-semibold text-blue-900">Pendências do odontograma</h3>
                <span class="text-xs text-blue-600">{{ count($pendencias) }} {{ count($pendencias) === 1 ? 'face marcada' : 'faces marcadas' }} como "a tratar"</span>
            </div>
            <p class="text-xs text-blue-700/70 mb-3">
                Marque o que entra nesta proposta — dente, face e valor vêm preenchidos.
            </p>

            <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                @foreach($pendencias as $pendencia)
                    <label class="flex items-center gap-3 px-3 py-2 bg-white rounded-lg border border-blue-100 cursor-pointer hover:border-blue-300 transition-colors">
                        <input type="checkbox" wire:model="pendenciasSelecionadas" value="{{ $pendencia['key'] }}"
                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-sm text-gray-900 flex-1 min-w-0 truncate">{{ $pendencia['label'] }}</span>
                        @if($pendencia['procedure_name'])
                            <span class="text-xs text-gray-500 truncate">{{ $pendencia['procedure_name'] }}</span>
                        @endif
                        @if($pendencia['base_price'] !== null)
                            <span class="text-xs text-gray-700 tabular-nums whitespace-nowrap">R$ {{ number_format($pendencia['base_price'], 2, ',', '.') }}</span>
                        @endif
                    </label>
                @endforeach
            </div>

            <button type="button" wire:click="importarPendencias"
                    class="mt-3 inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition-colors">
                Trazer para o orçamento
            </button>
        </div>
    @endif

    {{-- Itens --}}
    <div>
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
            <h3 class="text-sm font-semibold text-gray-700">Procedimentos orçados</h3>
            @error('itens') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-gray-500 uppercase tracking-wider border-b border-gray-100">
                    <tr>
                        <th class="py-2 text-left font-semibold">Procedimento</th>
                        <th class="py-2 text-left font-semibold w-40">Dente / Face</th>
                        <th class="py-2 text-right font-semibold w-20">Qtd</th>
                        <th class="py-2 text-right font-semibold w-32">Valor un.</th>
                        <th class="py-2 text-right font-semibold w-32">Total</th>
                        @unless($readonly)<th class="w-10"></th>@endunless
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($itens as $indice => $item)
                        @php
                            // Chaves com default: o array de itens é propriedade pública do
                            // Livewire e pode chegar incompleto de uma request forjada — a
                            // tela não pode quebrar com 500 por causa disso.
                            $item = $item + ['description' => '', 'tooth_number' => null, 'surface' => null, 'quantity' => 1, 'unit_price' => 0];
                            $linhaTotal = (float) $item['quantity'] * (float) $item['unit_price'];
                            $travado = $readonly || ! empty($item['scheduled']);
                        @endphp
                        <tr wire:key="item-{{ $indice }}" class="align-top">
                            <td class="py-2 pr-3">
                                @if($travado)
                                    <div class="font-medium text-gray-900 py-1.5">{{ $item['description'] }}</div>
                                    @if(! empty($item['scheduled']))
                                        <div class="text-xs text-gray-400">Já agendado — não é mais editável</div>
                                    @endif
                                @else
                                    <select wire:model.live="itens.{{ $indice }}.procedure_id"
                                            class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm mb-1">
                                        <option value="">Avulso (descrever abaixo)</option>
                                        @foreach($procedures as $procedure)
                                            <option value="{{ $procedure->id }}">{{ $procedure->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" wire:model="itens.{{ $indice }}.description" placeholder="Descrição"
                                           class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                    @error("itens.{$indice}.description") <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                                @endif
                            </td>

                            <td class="py-2 pr-3">
                                @if($travado)
                                    <span class="text-gray-500 text-xs">{{ $item['tooth_number'] ? 'Dente ' . $item['tooth_number'] : '—' }}</span>
                                @else
                                    <div class="flex gap-1">
                                        <input type="text" wire:model="itens.{{ $indice }}.tooth_number" placeholder="Dente" maxlength="3"
                                               class="w-16 border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm tabular-nums">
                                        <select wire:model="itens.{{ $indice }}.surface"
                                                class="flex-1 min-w-0 border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                            <option value="">Face</option>
                                            @foreach(\App\Support\Dentition::SURFACES as $face)
                                                <option value="{{ $face }}">{{ \App\Support\Dentition::surfaceLabel($face, $item['tooth_number'] ?: '11') }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </td>

                            <td class="py-2 pr-3 text-right">
                                @if($travado)
                                    <span class="tabular-nums text-gray-700">{{ \App\Support\Quantity::format((float) $item['quantity']) }}</span>
                                @else
                                    <input type="number" step="0.01" min="0.01" wire:model.live.debounce.400ms="itens.{{ $indice }}.quantity"
                                           class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm text-right tabular-nums">
                                @endif
                            </td>

                            <td class="py-2 pr-3 text-right">
                                @if($travado)
                                    <span class="tabular-nums text-gray-700">R$ {{ number_format((float) $item['unit_price'], 2, ',', '.') }}</span>
                                @else
                                    <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="itens.{{ $indice }}.unit_price"
                                           class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm text-right tabular-nums">
                                    @error("itens.{$indice}.unit_price") <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                                @endif
                            </td>

                            <td class="py-2 text-right font-medium text-gray-900 tabular-nums whitespace-nowrap pt-3.5">
                                R$ {{ number_format($linhaTotal, 2, ',', '.') }}
                            </td>

                            @unless($readonly)
                                <td class="py-2 text-right">
                                    @unless($travado)
                                        <button type="button" wire:click="removerItem({{ $indice }})"
                                                class="mt-2 p-1.5 text-gray-300 hover:text-red-600 transition-colors" title="Remover">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    @endunless
                                </td>
                            @endunless
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @unless($readonly)
            <button type="button" wire:click="adicionarItem"
                    class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-800 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Adicionar procedimento
            </button>
        @endunless
    </div>

    {{-- Fechamento --}}
    <div class="border-t border-gray-100 pt-4 flex justify-end">
        <div class="w-full sm:w-72 space-y-2 text-sm">
            <div class="flex justify-between text-gray-600">
                <span>Soma dos procedimentos</span>
                <span class="tabular-nums">R$ {{ number_format($itensTotal, 2, ',', '.') }}</span>
            </div>

            <div class="flex justify-between items-center gap-3">
                <span class="text-gray-600">Desconto</span>
                @if($readonly)
                    <span class="tabular-nums text-gray-600">− R$ {{ number_format((float) $desconto, 2, ',', '.') }}</span>
                @else
                    <div class="w-32">
                        <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="discount_amount"
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm text-right tabular-nums">
                    </div>
                @endif
            </div>
            @error('discount_amount') <div class="text-right text-xs text-red-500">{{ $message }}</div> @enderror

            <div class="flex justify-between pt-2 border-t border-gray-100 text-base font-bold text-gray-900">
                <span>Total</span>
                <span class="tabular-nums">R$ {{ number_format($total, 2, ',', '.') }}</span>
            </div>
        </div>
    </div>
</div>
