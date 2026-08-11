<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500 mb-1">Financeiro / Estoque</div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Produtos</h1>
        </div>

        <a href="{{ route('produtos.create') }}" wire:navigate class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Novo Produto
        </a>
    </div>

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
                        <th scope="col" class="px-6 py-4 font-semibold">Produto</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Unidade</th>
                        <th scope="col" class="px-6 py-4 font-semibold text-right">Estoque Atual</th>
                        <th scope="col" class="px-6 py-4 font-semibold text-right">Estoque Mínimo</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Situação</th>
                        @if(Auth::user()->isAdmin())
                            <th scope="col" class="px-6 py-4 font-semibold">Clínica</th>
                        @endif
                        <th scope="col" class="px-6 py-4 text-right font-semibold">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($products as $product)
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4 font-bold text-gray-900">{{ $product->name }}</td>
                            <td class="px-6 py-4">{{ $product->unit }}</td>
                            <td class="px-6 py-4 text-right font-semibold tabular-nums {{ $product->isLowStock() ? 'text-red-600' : 'text-gray-900' }}">
                                {{ \App\Support\Quantity::format($product->current_stock) }}
                            </td>
                            <td class="px-6 py-4 text-right text-gray-400 tabular-nums">{{ \App\Support\Quantity::format($product->minimum_stock) }}</td>

                            <td class="px-6 py-4">
                                @if($product->isNegativeStock())
                                    {{-- Negativo = consumo registrado passou do cadastrado. Não é "acabou":
                                         é sinal de que o número no sistema não bate com a prateleira. --}}
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-600 text-white border border-red-600" title="O consumo registrado ultrapassou o estoque cadastrado. Confira a contagem física.">Conferir contagem</span>
                                @elseif($product->isLowStock())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 border border-red-200">Estoque baixo</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 border border-green-200">Normal</span>
                                @endif
                            </td>

                            @if(Auth::user()->isAdmin())
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ $product->clinic->name ?? '-' }}
                                    </span>
                                </td>
                            @endif

                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('produtos.edit', $product) }}" wire:navigate class="text-blue-600 hover:text-blue-800 text-sm font-medium transition-colors">
                                    Editar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="px-6 py-8 text-center text-gray-500">
                                Nenhum produto cadastrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $products->links() }}
            </div>
        @endif

    </div>
</div>
