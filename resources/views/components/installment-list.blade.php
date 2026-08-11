@props([
    'installments',
    'payable',
    'acao' => 'Receber',
])

@php
    $pago = $payable->paidAmount();
    $aberto = $payable->pendingAmount();
    $total = (float) $payable->total_amount;
    $pct = $total > 0 ? $pago / $total * 100 : 0;
@endphp

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
            <h3 class="text-sm font-semibold text-gray-700">Parcelas</h3>
            <span class="text-xs text-gray-400 tabular-nums">
                {{ $installments->count() }}
                {{ $installments->count() === 1 ? 'parcela' : 'parcelas' }}
                @if($ultimo = $payable->lastDueDate())
                    · última em {{ \Carbon\Carbon::parse($ultimo)->format('m/Y') }}
                @endif
            </span>
        </div>

        {{-- Quanto do total já foi quitado. --}}
        <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full bg-emerald-500 rounded-full transition-all" style="width: {{ $pct }}%"></div>
        </div>
        <div class="flex justify-between mt-2 text-xs tabular-nums">
            <span class="text-emerald-600 font-medium">R$ {{ number_format($pago, 2, ',', '.') }} quitado</span>
            <span class="text-gray-400">R$ {{ number_format($aberto, 2, ',', '.') }} em aberto</span>
        </div>
    </div>

    <div class="divide-y divide-gray-50">
        @foreach($installments as $installment)
            <div class="flex flex-wrap items-center gap-3 px-5 py-3 {{ $installment->isOverdue() ? 'bg-red-50/30' : '' }}">
                <span class="inline-flex items-center justify-center w-11 shrink-0 px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200 tabular-nums">
                    {{ $installment->label() }}
                </span>

                <div class="min-w-0">
                    <div class="text-sm text-gray-900 font-semibold tabular-nums">R$ {{ number_format($installment->amount, 2, ',', '.') }}</div>
                    <div class="text-xs text-gray-400 tabular-nums">
                        vence {{ $installment->due_date->format('d/m/Y') }}
                        @if($installment->isPaid() && $installment->payment_date)
                            · quitada em {{ $installment->payment_date->format('d/m/Y') }}
                            @if($installment->paidBy)
                                por {{ explode(' ', $installment->paidBy->name)[0] }}
                            @endif
                        @endif
                    </div>
                </div>

                <div class="flex-1"></div>

                @if($installment->isPaid())
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Quitada</span>
                    <button wire:click="markAsPending({{ $installment->id }})" class="text-xs font-medium text-gray-400 hover:text-gray-700 transition-colors">
                        Desfazer
                    </button>
                @else
                    @if($installment->isOverdue())
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-700 border border-red-200">Vencida</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Em aberto</span>
                    @endif
                    <button wire:click="markAsPaid({{ $installment->id }})" class="px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-500 text-white hover:bg-emerald-600 transition-colors">
                        {{ $acao }}
                    </button>
                @endif
            </div>
        @endforeach
    </div>
</div>
