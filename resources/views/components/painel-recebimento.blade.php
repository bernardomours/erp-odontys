@props([
    'revenue',
    'itens',
    'recebendo' => false,
    'titulo' => 'Receber um valor',
])

{{--
    Receber uma parte do total, conforme o tratamento anda.

    Mora aqui, e não na view de cada tela, porque aparece em duas: na entrada
    (Financeiro) e no orçamento, que é onde a dentista já está marcando o que
    foi feito. Os `wire:` apontam para os métodos do trait
    `RegistraRecebimento`, então quem usar este componente precisa usá-lo.
--}}
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 flex flex-wrap items-center justify-between gap-3 {{ $recebendo ? 'border-b border-gray-100' : '' }}">
        <div>
            <h3 class="text-sm font-semibold text-gray-700">{{ $titulo }}</h3>
            <p class="text-xs text-gray-500 mt-0.5">
                Em aberto:
                <span class="font-semibold tabular-nums text-gray-700">R$ {{ number_format($revenue->pendingAmount(), 2, ',', '.') }}</span>
                @if($revenue->paidInstallmentsCount() > 0)
                    <span class="text-gray-400">
                        · já recebido R$ {{ number_format($revenue->paidAmount(), 2, ',', '.') }}
                        em {{ $revenue->paidInstallmentsCount() }}
                        {{ $revenue->paidInstallmentsCount() === 1 ? 'recebimento' : 'recebimentos' }}
                    </span>
                @endif
            </p>
        </div>

        @unless($recebendo)
            <button type="button" wire:click="abrirRecebimento"
                    class="px-4 py-2 rounded-lg text-sm font-semibold bg-emerald-500 text-white hover:bg-emerald-600 transition-colors">
                Registrar recebimento
            </button>
        @endunless
    </div>

    @if($recebendo)
        <form wire:submit.prevent="registrarRecebimento" class="p-5 space-y-5">

            @if($itens->isNotEmpty())
                <fieldset>
                    <legend class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                        Procedimentos pagos agora
                    </legend>
                    <p class="text-xs text-gray-500 mb-3">
                        Marque o que o paciente está pagando — o valor é somado sozinho.
                        Procedimento já pago não aparece aqui.
                    </p>

                    <div class="space-y-2 max-h-64 overflow-y-auto">
                        @foreach($itens as $item)
                            <label class="flex items-center gap-3 p-3 border border-gray-200 rounded-xl hover:bg-gray-50 cursor-pointer transition-colors">
                                <input type="checkbox" wire:model.live="itensSelecionados" value="{{ $item->id }}"
                                       class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="flex-1 text-sm text-gray-700">
                                    {{ $item->description }}
                                    @if($item->toothLabel())
                                        <span class="text-gray-400">· {{ $item->toothLabel() }}</span>
                                    @endif
                                </span>
                                <span class="text-sm font-semibold text-gray-900 tabular-nums">
                                    R$ {{ number_format($item->total, 2, ',', '.') }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="valor-recebido" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Valor recebido</label>
                    <input id="valor-recebido" type="number" step="0.01" min="0.01" wire:model="valorRecebido"
                           class="w-full border rounded-lg px-4 py-2.5 text-sm tabular-nums transition outline-none focus:ring-1 @error('valorRecebido') border-red-400 focus:border-red-500 focus:ring-red-500 @else border-gray-200 focus:border-blue-500 focus:ring-blue-500 @enderror">
                    @error('valorRecebido') <span class="text-red-600 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="data-recebimento" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Recebido em</label>
                    <input id="data-recebimento" type="date" wire:model="dataRecebimento"
                           class="w-full border rounded-lg px-4 py-2.5 text-sm transition outline-none focus:ring-1 @error('dataRecebimento') border-red-400 focus:border-red-500 focus:ring-red-500 @else border-gray-200 focus:border-blue-500 focus:ring-blue-500 @enderror">
                    @error('dataRecebimento') <span class="text-red-600 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" wire:loading.attr="disabled" wire:target="registrarRecebimento"
                        class="px-4 py-2 rounded-lg text-sm font-semibold bg-emerald-500 text-white hover:bg-emerald-600 transition-colors disabled:opacity-50">
                    <span wire:loading.remove wire:target="registrarRecebimento">Confirmar recebimento</span>
                    <span wire:loading wire:target="registrarRecebimento">Registrando...</span>
                </button>

                <button type="button" wire:click="cancelarRecebimento" class="text-sm text-gray-500 hover:text-gray-900 transition-colors">
                    Cancelar
                </button>
            </div>
        </form>
    @endif
</div>
