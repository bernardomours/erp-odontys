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

    <!-- Container da Tabela (Card) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        
        <!-- Barra de Ferramentas (Busca e Filtros) -->
        <div class="p-4 border-b border-gray-100 flex justify-end">
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Pesquisar..." class="block w-full pl-10 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-colors">
            </div>
        </div>

        <!-- Tabela -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-600">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-semibold">Nome</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Contato</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Nascimento</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Endereço</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Status</th>
                        @if(Auth::user()->role === 'admin')
                            <th scope="col" class="px-6 py-4 font-semibold">Clínica</th>
                        @endif
                        <th scope="col" class="px-6 py-4 text-right font-semibold">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <!-- Cliente & Documento -->
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900">{{ $customer->name }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $customer->cpf_cnpj ?? 'Sem documento' }}</div>
                            </td>
                            
                            <!-- Contato & Email -->
                            <td class="px-6 py-4">
                                <div class="flex items-center text-blue-600 font-medium">
                                    <svg class="w-3.5 h-3.5 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                    {{ $customer->phone ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $customer->email ?? 'Sem e-mail' }}</div>
                            </td>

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
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 border border-red-200">
                                        Inativo
                                    </span>
                                @endif
                            </td>

                            <!-- Clínica (Apenas Admin) -->
                            @if(Auth::user()->role === 'admin')
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ $customer->clinic->name ?? '-' }}
                                    </span>
                                </td>
                            @endif

                            <!-- Ações -->
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('clientes.show', $customer) }}" wire:navigate class="text-blue-600 hover:text-blue-800 text-sm font-medium transition-colors">
                                    Abrir prontuário
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="px-6 py-8 text-center text-gray-500">
                                Nenhum cliente encontrado.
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