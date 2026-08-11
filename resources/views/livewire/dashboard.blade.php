@php
    $userName = explode(' ', Auth::user()->name)[0];
    $money = fn ($v) => 'R$ ' . number_format($v, 2, ',', '.');
@endphp

<div class="space-y-8">

    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ $this->greeting }}, {{ $userName }}</h1>
            <p class="text-sm text-gray-400 mt-1">{{ now()->locale('pt_BR')->translatedFormat('l, d \d\e F \d\e Y') }}</p>
        </div>

        @if(Auth::user()->isAdmin())
            <select wire:model.live="clinicId" class="border-gray-200 rounded-lg shadow-sm text-sm text-gray-600 focus:border-blue-500 focus:ring-blue-500">
                @forelse($this->clinics as $clinicOption)
                    <option value="{{ $clinicOption->id }}">{{ $clinicOption->name }}</option>
                @empty
                    <option value="">Nenhuma clínica cadastrada</option>
                @endforelse
            </select>
        @endif
    </div>

    @if(! $this->clinic)
        <div class="bg-white rounded-xl border border-gray-100 p-12 text-center text-gray-400 text-sm">
            Nenhuma clínica associada à sua conta ainda.
        </div>
    @elseif(! $this->clinic->has_financial && ! $this->clinic->has_scheduling)
        <div class="bg-white rounded-xl border border-gray-100 p-12 text-center text-gray-400 text-sm">
            Nenhum módulo contratado para esta clínica ainda.
        </div>
    @else

        @if($this->cards)
            <!-- Seletor de Mês -->
            <div class="flex flex-wrap items-center gap-2">
                <button wire:click="previousMonth" class="p-1.5 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                </button>
                <span class="text-sm font-semibold text-gray-700 capitalize w-40 text-center tabular-nums">{{ $this->monthLabel }}</span>
                <button wire:click="nextMonth" class="p-1.5 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                </button>
                @unless($this->isCurrentMonth)
                    <button wire:click="currentMonth" class="text-xs font-medium text-blue-600 hover:text-blue-800 transition-colors ml-1">Mês atual</button>
                @endunless

                <div class="flex-1"></div>

                {{-- Link normal (não wire:navigate): o PDF é uma resposta de arquivo, não uma
                     navegação do Livewire. Leva o mesmo mês que está na tela. --}}
                <a
                    href="{{ route('dashboard.relatorio', ['month' => $month, 'clinic' => $clinicId]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                    Exportar PDF
                </a>
            </div>

            <!-- Cards Informativos -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <a href="{{ route('entradas.index', ['month' => $month]) }}" wire:navigate class="bg-white rounded-xl border border-gray-100 p-5 hover:border-gray-200 transition-colors">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Entradas <span class="normal-case text-gray-300 font-normal">· {{ $this->monthLabel }}</span></div>
                    <div class="text-2xl font-bold text-gray-900 tabular-nums">{{ $money($this->cards['entradas']) }}</div>
                </a>

                <a href="{{ route('saidas.index', ['month' => $month]) }}" wire:navigate class="bg-white rounded-xl border border-gray-100 p-5 hover:border-gray-200 transition-colors">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Saídas <span class="normal-case text-gray-300 font-normal">· {{ $this->monthLabel }}</span></div>
                    <div class="text-2xl font-bold text-gray-900 tabular-nums">{{ $money($this->cards['saidas']) }}</div>
                </a>

                <a href="{{ route('entradas.index', ['status' => 'pending']) }}" wire:navigate class="bg-white rounded-xl border border-gray-100 p-5 hover:border-gray-200 transition-colors">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Total a Receber <span class="normal-case text-gray-300 font-normal">· em aberto</span></div>
                    <div class="text-2xl font-bold text-emerald-600 tabular-nums">{{ $money($this->cards['a_receber']) }}</div>
                </a>

                <a href="{{ route('saidas.index') }}" wire:navigate class="bg-white rounded-xl border border-gray-100 p-5 hover:border-gray-200 transition-colors">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Total a Pagar <span class="normal-case text-gray-300 font-normal">· em aberto</span></div>
                    <div class="text-2xl font-bold text-red-600 tabular-nums">{{ $money($this->cards['a_pagar']) }}</div>
                </a>
            </div>

            <!-- Gráficos de Categoria -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-white rounded-xl border border-gray-100 p-6">
                    <h3 class="text-sm font-semibold text-gray-700 mb-6">Entradas por Categoria <span class="text-gray-300 font-normal capitalize">· {{ $this->monthLabel }}</span></h3>
                    <x-donut-chart :data="$this->revenueByCategory" empty-message="Sem entradas registradas nesse mês." />
                </div>

                <div class="bg-white rounded-xl border border-gray-100 p-6">
                    <h3 class="text-sm font-semibold text-gray-700 mb-6">Saídas por Categoria <span class="text-gray-300 font-normal capitalize">· {{ $this->monthLabel }}</span></h3>
                    <x-donut-chart :data="$this->expenseByCategory" empty-message="Sem saídas registradas nesse mês." />
                </div>
            </div>
        @endif

        @if($this->appointmentCounts)
            <!-- Próximos Atendimentos -->
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-gray-700">Próximos Atendimentos</h3>
                    <a href="{{ route('agendamentos.index') }}" wire:navigate class="text-xs font-medium text-blue-600 hover:text-blue-800 transition-colors">Ver agenda →</a>
                </div>
                <div class="grid grid-cols-3 divide-x divide-gray-100">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-gray-900 tabular-nums">{{ $this->appointmentCounts['hoje'] }}</div>
                        <div class="text-xs text-gray-400 mt-1">Hoje</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-gray-900 tabular-nums">{{ $this->appointmentCounts['semana'] }}</div>
                        <div class="text-xs text-gray-400 mt-1">Próximos 7 dias</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-gray-900 tabular-nums">{{ $this->appointmentCounts['mes'] }}</div>
                        <div class="text-xs text-gray-400 mt-1">Este mês</div>
                    </div>
                </div>
            </div>
        @endif

        @if($this->cards)
            <!-- Histórico de Movimentação -->
            <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-700">Histórico de Movimentação <span class="text-gray-300 font-normal capitalize">· {{ $this->monthLabel }}</span></h3>
                </div>

                @if($this->timeline->isEmpty())
                    <div class="p-10 text-center text-sm text-gray-400">Nenhuma movimentação registrada nesse mês.</div>
                @else
                    <div class="max-h-96 overflow-y-auto divide-y divide-gray-50">
                        @foreach($this->timeline as $item)
                            <div class="flex items-center justify-between gap-4 px-5 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $item->type === 'entrada' ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                                    <div class="min-w-0">
                                        <div class="text-sm text-gray-800 truncate">
                                            {{ $item->description }}
                                            @if($item->installment)
                                                <span class="text-gray-400 tabular-nums">· {{ $item->installment }}</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-400">
                                            vence {{ $item->date->format('d/m/Y') }} ·
                                            {{ $item->type === 'entrada' ? 'Entrada' : 'Saída' }}
                                            @if($item->status === 'overdue')
                                                · <span class="text-red-500 font-medium">vencida</span>
                                            @elseif($item->status === 'upcoming')
                                                · a vencer
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="text-sm font-semibold tabular-nums shrink-0 {{ $item->type === 'entrada' ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $item->type === 'entrada' ? '+' : '−' }} {{ $money($item->amount) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

    @endif
</div>
