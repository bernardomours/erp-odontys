<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500 mb-1">Financeiro</div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Saídas · Contas a Pagar</h1>
        </div>

        <a href="{{ route('saidas.create') }}" wire:navigate class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Nova Saída
        </a>
    </div>

    <!-- Resumo do período (por vencimento) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <button wire:click="$set('status', 'overdue')" class="text-left bg-white rounded-xl shadow-sm border {{ $status === 'overdue' ? 'border-red-300 ring-1 ring-red-200' : 'border-gray-100' }} p-5 hover:border-red-200 transition-colors">
            <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Vencidas</div>
            <div class="text-2xl font-bold text-red-600 tabular-nums">R$ {{ number_format($totalOverdue, 2, ',', '.') }}</div>
        </button>
        <button wire:click="$set('status', 'upcoming')" class="text-left bg-white rounded-xl shadow-sm border {{ $status === 'upcoming' ? 'border-amber-300 ring-1 ring-amber-200' : 'border-gray-100' }} p-5 hover:border-amber-200 transition-colors">
            <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">A Vencer</div>
            <div class="text-2xl font-bold text-amber-600 tabular-nums">R$ {{ number_format($totalUpcoming, 2, ',', '.') }}</div>
        </button>
        <button wire:click="$set('status', 'paid')" class="text-left bg-white rounded-xl shadow-sm border {{ $status === 'paid' ? 'border-emerald-300 ring-1 ring-emerald-200' : 'border-gray-100' }} p-5 hover:border-emerald-200 transition-colors">
            <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Pago no Período</div>
            <div class="text-2xl font-bold text-emerald-600 tabular-nums">R$ {{ number_format($totalPaid, 2, ',', '.') }}</div>
        </button>
    </div>

    <!-- Filtros -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-col md:flex-row md:items-center gap-3">
        <div>
            <input type="month" wire:model.live="month" class="border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
            <span class="text-xs text-gray-400 ml-1">por vencimento</span>
        </div>

        @if($month)
            <button wire:click="clearPeriod" class="text-xs text-blue-600 hover:text-blue-800 font-medium">Ver todos os períodos</button>
        @endif

        <select wire:model.live="status" class="border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
            <option value="">Todas as situações</option>
            <option value="overdue">Vencidas</option>
            <option value="upcoming">A vencer</option>
            <option value="paid">Pagas</option>
        </select>

        <div class="flex-1"></div>

        <div class="relative w-full md:w-72">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </div>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Buscar por fornecedor ou descrição..." class="block w-full pl-10 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-colors">
        </div>
    </div>

    <!-- Tabela -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-600">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-semibold">Descrição</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Fornecedor</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Parcela</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Vencimento</th>
                        <th scope="col" class="px-6 py-4 font-semibold text-right">Valor</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Situação</th>
                        <th scope="col" class="px-6 py-4 text-right font-semibold">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($installments as $installment)
                        @php $expense = $installment->expense; @endphp
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900">{{ $expense->description ?? 'Sem descrição' }}</div>
                                <div class="text-xs text-gray-400 mt-0.5 flex items-center gap-1.5">
                                    @if($expense?->category)
                                        {{ $expense->category->name }}
                                    @endif
                                    @if($expense?->productPurchase)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 text-blue-600 border border-blue-100 text-[10px] font-medium">Compra de Produto</span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-6 py-4">{{ $expense?->supplier->name ?? '-' }}</td>

                            <td class="px-6 py-4">
                                @if($installment->total > 1)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200 tabular-nums">{{ $installment->label() }}</span>
                                @else
                                    <span class="text-gray-300 text-xs">À vista</span>
                                @endif
                            </td>

                            <td class="px-6 py-4 tabular-nums {{ $installment->isOverdue() ? 'text-red-600 font-semibold' : '' }}">
                                {{ $installment->due_date->format('d/m/Y') }}
                            </td>

                            <td class="px-6 py-4 text-right font-semibold text-gray-900 tabular-nums">
                                R$ {{ number_format($installment->amount, 2, ',', '.') }}
                            </td>

                            <td class="px-6 py-4">
                                @if($installment->isPaid())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Paga</span>
                                @elseif($installment->isOverdue())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-700 border border-red-200">Vencida</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">A vencer</span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                                @if($installment->isPaid())
                                    <button wire:click="markAsPending({{ $installment->id }})" class="text-gray-500 hover:text-gray-700 text-sm font-medium transition-colors">
                                        Desfazer
                                    </button>
                                @else
                                    <button wire:click="markAsPaid({{ $installment->id }})" class="text-emerald-600 hover:text-emerald-800 text-sm font-medium transition-colors">
                                        Pagar
                                    </button>
                                @endif

                                @if($expense)
                                    <a href="{{ route('saidas.edit', $expense) }}" wire:navigate class="text-blue-600 hover:text-blue-800 text-sm font-medium transition-colors">
                                        Abrir
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="px-6 py-8 text-center text-gray-500">
                                Nenhuma parcela encontrada nesse período.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($installments->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $installments->links() }}
            </div>
        @endif
    </div>
</div>
