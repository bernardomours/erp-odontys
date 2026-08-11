@php
    $situacoes = [
        'all' => 'Todos',
        'draft' => 'Em aberto',
        'approved' => 'Aprovados',
        'expired' => 'Vencidos',
        'rejected' => 'Recusados',
    ];
@endphp

<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500 mb-1">Financeiro</div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Orçamentos</h1>
        </div>

        <a href="{{ route('orcamentos.create') }}" wire:navigate class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Novo Orçamento
        </a>
    </div>

    {{-- O que está parado esperando resposta é a leitura comercial da tela. --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Aguardando resposta</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 tabular-nums">R$ {{ number_format($resumo['em_aberto_valor'], 2, ',', '.') }}</div>
            <div class="text-xs text-gray-400 mt-0.5">{{ $resumo['em_aberto'] }} {{ $resumo['em_aberto'] === 1 ? 'orçamento' : 'orçamentos' }}</div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Aprovado</div>
            <div class="mt-1 text-2xl font-bold text-green-700 tabular-nums">R$ {{ number_format($resumo['aprovado_valor'], 2, ',', '.') }}</div>
            <div class="text-xs text-gray-400 mt-0.5">já lançado no financeiro</div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Vencidos</div>
            <div class="mt-1 text-2xl font-bold {{ $resumo['vencidos'] > 0 ? 'text-amber-600' : 'text-gray-900' }} tabular-nums">{{ $resumo['vencidos'] }}</div>
            <div class="text-xs text-gray-400 mt-0.5">passaram da validade sem resposta</div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

        <div class="p-4 border-b border-gray-100 flex flex-col sm:flex-row gap-3 sm:items-center justify-between">
            <div class="flex flex-wrap gap-1">
                @foreach($situacoes as $chave => $rotulo)
                    <button wire:click="$set('situacao', '{{ $chave }}')" @class([
                        'px-3 py-1.5 rounded-lg text-xs font-medium transition-colors',
                        'bg-blue-50 text-blue-700 border border-blue-100' => $situacao === $chave,
                        'text-gray-500 hover:bg-gray-50 border border-transparent' => $situacao !== $chave,
                    ])>{{ $rotulo }}</button>
                @endforeach
            </div>

            <div class="relative w-full sm:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Buscar paciente..." class="block w-full pl-10 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-colors">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-600">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Nº</th>
                        <th class="px-6 py-4 font-semibold">Paciente</th>
                        <th class="px-6 py-4 font-semibold">Criado em</th>
                        <th class="px-6 py-4 font-semibold">Validade</th>
                        <th class="px-6 py-4 font-semibold">Situação</th>
                        <th class="px-6 py-4 text-right font-semibold">Total</th>
                        <th class="px-6 py-4 text-right font-semibold">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($plans as $plan)
                        @php $situacaoLinha = $plan->effectiveStatus(); @endphp
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4 font-bold text-gray-900 tabular-nums">{{ $plan->number }}</td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900">{{ $plan->customer->name ?? '—' }}</div>
                                @if($plan->professional)
                                    <div class="text-xs text-gray-400">{{ $plan->professional->name }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 tabular-nums">{{ $plan->created_at->format('d/m/Y') }}</td>
                            <td class="px-6 py-4 tabular-nums">{{ $plan->valid_until?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <span @class([
                                    'inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border',
                                    'bg-gray-100 text-gray-700 border-gray-200' => $situacaoLinha === 'draft',
                                    'bg-green-100 text-green-800 border-green-200' => $situacaoLinha === 'approved',
                                    'bg-red-50 text-red-700 border-red-200' => $situacaoLinha === 'rejected',
                                    'bg-amber-50 text-amber-700 border-amber-200' => $situacaoLinha === 'expired',
                                ])>{{ $plan->statusLabel() }}</span>
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-gray-900 tabular-nums whitespace-nowrap">
                                R$ {{ number_format($plan->total_amount, 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('orcamentos.pdf', $plan) }}" target="_blank" rel="noopener" class="text-gray-500 hover:text-gray-800 text-sm font-medium transition-colors mr-3">PDF</a>
                                <a href="{{ route('orcamentos.edit', $plan) }}" wire:navigate class="text-blue-600 hover:text-blue-800 text-sm font-medium transition-colors">Abrir</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="px-6 py-8 text-center text-gray-500">Nenhum orçamento encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($plans->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $plans->links() }}</div>
        @endif
    </div>
</div>
