<div class="space-y-4">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-gray-900">Orçamentos</h2>
            <p class="text-sm text-gray-500">Propostas apresentadas a este paciente.</p>
        </div>

        <a href="{{ route('orcamentos.create', ['customer' => $customer->id]) }}" wire:navigate
           class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
            Novo Orçamento
        </a>
    </div>

    @forelse($planos as $plano)
        @php
            $situacao = $plano->effectiveStatus();
            $andamento = $plano->progress();
        @endphp

        <a href="{{ route('orcamentos.edit', $plano) }}" wire:navigate
           class="block bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-blue-200 transition-colors">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-gray-900">Orçamento nº {{ $plano->number }}</span>
                        <span @class([
                            'inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border',
                            'bg-gray-100 text-gray-700 border-gray-200' => $situacao === 'draft',
                            'bg-green-100 text-green-800 border-green-200' => $situacao === 'approved',
                            'bg-red-50 text-red-700 border-red-200' => $situacao === 'rejected',
                            'bg-amber-50 text-amber-700 border-amber-200' => $situacao === 'expired',
                        ])>{{ $plano->statusLabel() }}</span>
                    </div>

                    <div class="text-xs text-gray-400 mt-1">
                        {{ $plano->created_at->format('d/m/Y') }}
                        · {{ $plano->items->count() }} {{ $plano->items->count() === 1 ? 'procedimento' : 'procedimentos' }}
                        @if($plano->isApproved())
                            · {{ $andamento['done'] }} de {{ $andamento['total'] }} concluídos
                        @elseif($plano->valid_until)
                            · válido até {{ $plano->valid_until->format('d/m/Y') }}
                        @endif
                    </div>
                </div>

                <div class="text-right">
                    <div class="text-lg font-bold text-gray-900 tabular-nums">R$ {{ number_format($plano->total_amount, 2, ',', '.') }}</div>
                    @if($plano->discount_amount > 0)
                        <div class="text-xs text-gray-400 tabular-nums">desconto de R$ {{ number_format($plano->discount_amount, 2, ',', '.') }}</div>
                    @endif
                </div>
            </div>
        </a>
    @empty
        <div class="bg-white rounded-xl shadow-sm border border-dashed border-gray-200 px-6 py-10 text-center">
            <p class="text-sm text-gray-500">Nenhum orçamento para este paciente ainda.</p>
            <p class="text-xs text-gray-400 mt-1">
                As faces marcadas como "a tratar" no odontograma aparecem prontas para virar itens da proposta.
            </p>
        </div>
    @endforelse
</div>
