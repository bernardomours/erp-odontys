@props(['preview'])

@php
    $soma = collect($preview)->sum('amount');
@endphp

@if(count($preview))
    <div class="border border-gray-200 rounded-lg overflow-hidden">
        <div class="px-4 py-2.5 bg-gray-50 border-b border-gray-200 flex items-baseline justify-between">
            <span class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Parcelas que serão geradas</span>
            <span class="text-xs text-gray-500 tabular-nums">Total R$ {{ number_format($soma, 2, ',', '.') }}</span>
        </div>

        <div class="max-h-56 overflow-y-auto divide-y divide-gray-50">
            @foreach($preview as $parcela)
                <div class="flex items-center gap-3 px-4 py-2 text-sm">
                    <span class="w-11 shrink-0 text-xs text-gray-400 tabular-nums">{{ $parcela['number'] }}/{{ $parcela['total'] }}</span>
                    <span class="text-gray-900 font-medium tabular-nums">R$ {{ number_format($parcela['amount'], 2, ',', '.') }}</span>
                    <div class="flex-1"></div>
                    <span class="text-xs text-gray-400 tabular-nums">{{ \Carbon\Carbon::parse($parcela['due_date'])->format('d/m/Y') }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif
