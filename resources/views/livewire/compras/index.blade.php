<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500 mb-1">Estoque</div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Compras</h1>
        </div>

        <a href="{{ route('compras.create') }}" wire:navigate class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Nova Compra
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

        <div class="p-4 border-b border-gray-100 flex justify-end">
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Pesquisar por produto..." class="block w-full pl-10 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-colors">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-600">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-semibold">Data</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Produto</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Fornecedor</th>
                        <th scope="col" class="px-6 py-4 font-semibold text-right">Qtd.</th>
                        <th scope="col" class="px-6 py-4 font-semibold text-right">Total</th>
                        @if($this->hasFinancial())
                            <th scope="col" class="px-6 py-4 font-semibold">Pagamento</th>
                            <th scope="col" class="px-6 py-4 text-right font-semibold">Ações</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($purchases as $purchase)
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4">{{ $purchase->purchase_date->format('d/m/Y') }}</td>
                            <td class="px-6 py-4 font-bold text-gray-900">{{ $purchase->product->name ?? '-' }}</td>
                            <td class="px-6 py-4">{{ $purchase->supplier->name ?? '-' }}</td>
                            <td class="px-6 py-4 text-right tabular-nums">{{ \App\Support\Quantity::format($purchase->quantity, $purchase->product->unit ?? null) }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-gray-900">R$ {{ number_format($purchase->total_cost, 2, ',', '.') }}</td>

                            @if($this->hasFinancial())
                            <td class="px-6 py-4">
                                @if($purchase->expense)
                                    @if($purchase->expense->status === 'paid')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Paga</span>
                                    @elseif($purchase->expense->isOverdue())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-700 border border-red-200">Vencida</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">A Vencer</span>
                                    @endif
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-right">
                                @if($purchase->expense)
                                    <a href="{{ route('saidas.edit', $purchase->expense) }}" wire:navigate class="text-blue-600 hover:text-blue-800 text-sm font-medium transition-colors">
                                        Ver Despesa
                                    </a>
                                @endif
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="px-6 py-8 text-center text-gray-500">
                                Nenhuma compra registrada.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($purchases->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $purchases->links() }}
            </div>
        @endif

    </div>
</div>
