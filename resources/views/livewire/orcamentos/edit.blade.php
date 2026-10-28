@php
    $plan = $this->plan;
    $andamento = $plan->progress();
@endphp

<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500 mb-1 flex items-center">
                <a href="{{ route('orcamentos.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Orçamentos</a>
                <span class="mx-1">/</span>
                <span>nº {{ $plan->number }}</span>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Orçamento nº {{ $plan->number }}</h1>

                @php $situacao = $plan->effectiveStatus(); @endphp
                <span @class([
                    'inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border',
                    'bg-gray-100 text-gray-700 border-gray-200' => $situacao === 'draft',
                    'bg-green-100 text-green-800 border-green-200' => $situacao === 'approved',
                    'bg-red-50 text-red-700 border-red-200' => $situacao === 'rejected',
                    'bg-amber-50 text-amber-700 border-amber-200' => $situacao === 'expired',
                ])>{{ $plan->statusLabel() }}</span>
            </div>
            <p class="text-sm text-gray-500 mt-1">
                <a href="{{ route('clientes.show', $plan->customer_id) }}" wire:navigate class="hover:text-blue-600 transition-colors">{{ $plan->customer->name }}</a>
                @if($plan->valid_until)
                    · válido até {{ $plan->valid_until->format('d/m/Y') }}
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('orcamentos.pdf', $plan) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                Baixar PDF
            </a>

            @unless($approved)
                <button wire:click="openApproval"
                        class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Aprovar orçamento
                </button>
            @endunless
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    @error('approval') <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div> @enderror

    {{-- Painel de aprovação: é aqui que a proposta vira dinheiro a receber. --}}
    @if($showApproval && ! $approved)
        <div class="bg-white rounded-xl shadow-sm border-2 border-green-200 p-6 space-y-5">
            <div>
                <h2 class="text-base font-bold text-gray-900">Aprovar e lançar no financeiro</h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    Vai ser criada uma entrada de <strong class="text-gray-900 tabular-nums">R$ {{ number_format($plan->total_amount, 2, ',', '.') }}</strong>
                    para {{ $plan->customer->name }}. Depois de aprovado, os valores do orçamento não são mais editáveis.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Categoria</label>
                    <select wire:model="approval_financial_category_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">Sem categoria</option>
                        @foreach($this->categories as $categoria)
                            <option value="{{ $categoria->id }}">{{ $categoria->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Forma de pagamento</label>
                    <select wire:model.live="payment_condition" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="cash">À vista</option>
                        <option value="installment">Parcelado</option>
                    </select>
                </div>

                @if($this->isInstallment())
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nº de parcelas</label>
                        <input type="number" min="2" max="36" wire:model.live.debounce.400ms="installments"
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm tabular-nums">
                        @error('installments') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Entrada <span class="text-gray-400 font-normal">(opcional)</span></label>
                        <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="down_payment" placeholder="0,00"
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm tabular-nums">
                        @error('down_payment') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Primeiro vencimento</label>
                    <input type="date" wire:model.live="first_due_date" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('first_due_date') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="flex items-end">
                    <label class="flex items-center gap-2 text-sm text-gray-700 pb-2">
                        <input type="checkbox" wire:model="first_received" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        Primeira parcela já recebida
                    </label>
                </div>
            </div>

            @if($this->isInstallment())
                <x-installment-preview :preview="$this->preview" />
            @endif

            <div class="flex items-center justify-end gap-3 pt-1">
                <button wire:click="cancelApproval" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                    Cancelar
                </button>
                <button wire:click="aprovar" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Confirmar aprovação
                </button>
            </div>
        </div>
    @endif

    {{-- Aprovado: o painel some e dá lugar ao que aconteceu com o dinheiro. --}}
    @if($approved && $plan->revenue)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Lançamento gerado</div>
                    <div class="text-sm text-gray-900">
                        {{ $plan->revenue->payment_plan }}
                        @if($plan->revenue->paidInstallmentsCount() > 0)
                            {{-- A contagem é derivada aqui, e não gravada no rótulo: condição
                                 de pagamento é o que foi acertado, não um número que cresce. --}}
                            <span class="text-gray-400">· {{ $plan->revenue->paidInstallmentsCount() }}
                                {{ $plan->revenue->paidInstallmentsCount() === 1 ? 'recebimento' : 'recebimentos' }}</span>
                        @endif
                        <span class="text-gray-400">·</span>
                        <span class="tabular-nums">R$ {{ number_format($plan->revenue->total_amount, 2, ',', '.') }}</span>
                        <span class="text-gray-400">·</span>
                        <span class="text-green-700 tabular-nums">R$ {{ number_format($plan->revenue->paidAmount(), 2, ',', '.') }} recebido</span>
                    </div>
                </div>
                <a href="{{ route('entradas.edit', $plan->revenue) }}" wire:navigate class="text-sm font-medium text-blue-600 hover:text-blue-800 transition-colors">
                    Ver parcelas
                </a>
            </div>
        </div>
    @endif

    {{-- Itens --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        @if($approved)
            <x-treatment-plan-items
                :itens="$itens"
                :procedures="$this->procedures"
                :itens-total="$this->itensTotal"
                :desconto="$discount_amount"
                :total="$this->total"
                readonly />
        @else
            <form wire:submit="save">
                <x-treatment-plan-items
                    :itens="$itens"
                    :procedures="$this->procedures"
                    :pendencias="$this->pendencias"
                    :itens-total="$this->itensTotal"
                    :desconto="$discount_amount"
                    :total="$this->total" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6 pt-6 border-t border-gray-100">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Proposta válida até</label>
                        <input type="date" wire:model="valid_until" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Observações</label>
                        <textarea wire:model="notes" rows="2" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 mt-6">
                    @if($plan->status === 'draft')
                        <button type="button" wire:click="recusar" wire:confirm="Marcar este orçamento como recusado?"
                                class="text-sm font-medium text-gray-500 hover:text-red-600 transition-colors">
                            Marcar como recusado
                        </button>
                    @elseif($plan->status === 'rejected')
                        <button type="button" wire:click="reabrir" class="text-sm font-medium text-blue-600 hover:text-blue-800 transition-colors">
                            Reabrir orçamento
                        </button>
                    @else
                        <span></span>
                    @endif

                    <button type="submit" class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                        Salvar alterações
                    </button>
                </div>
            </form>
        @endif
    </div>

    {{-- Execução: só faz sentido depois de aprovado. --}}
    @if($approved)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-baseline justify-between gap-3">
                <h2 class="text-base font-bold text-gray-900">Execução do tratamento</h2>
                <span class="text-sm text-gray-500 tabular-nums">{{ $andamento['done'] }} de {{ $andamento['total'] }} concluídos</span>
            </div>

            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-50">
                    @foreach($plan->items as $item)
                        <tr>
                            <td class="px-6 py-3">
                                <div class="font-medium text-gray-900">{{ $item->description }}</div>
                                @if($item->toothLabel())
                                    <div class="text-xs text-gray-400">{{ $item->toothLabel() }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                @if($item->isDone())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 border border-green-200">Concluído</span>
                                @elseif($item->isScheduled())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                        Agendado {{ $item->patientSchedule->schedule_date->format('d/m/Y H:i') }}
                                    </span>
                                @else
                                    <a href="{{ route('agendamentos.create', ['plan_item' => $item->id]) }}" wire:navigate
                                       class="text-sm font-medium text-blue-600 hover:text-blue-800 transition-colors">
                                        Agendar
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="px-6 py-3 border-t border-gray-100 bg-gray-50 text-xs text-gray-500">
                Estes atendimentos já estão faturados no orçamento — ao concluí-los, o material sai do estoque
                normalmente, mas não há novo faturamento.
            </p>
        </div>
    @endif

    {{--
        Receber fica aqui, logo abaixo da execução, porque é aqui que ela está.

        O orçamento é lançado inteiro e o paciente paga conforme os
        procedimentos acontecem — R$ 550 numa visita, R$ 150 na outra. A
        dentista acabou de olhar o que foi feito nesta tela; mandá-la abrir o
        Financeiro para registrar o que recebeu é o caminho que não se percorre,
        e aí o pagamento não entra no sistema.

        Mesmo painel e mesmo código da tela da entrada (trait
        `RegistraRecebimento`): conta de dinheiro em duas cópias diverge no
        primeiro ajuste.
    --}}
    @if($approved && $plan->revenue && $plan->revenue->pendingAmount() > 0)
        <x-painel-recebimento
            :revenue="$plan->revenue"
            :itens="$this->itensEmAberto"
            :recebendo="$recebendo"
            titulo="Receber do paciente" />
    @endif
</div>
