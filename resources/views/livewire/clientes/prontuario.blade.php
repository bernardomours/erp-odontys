@php
    $customer = $this->customer;

    $abas = [
        'dados' => 'Dados do Paciente',
        'historico' => 'Histórico Clínico',
        'odontograma' => 'Odontograma',
    ];

    // Orçamento é módulo financeiro: a aba só existe pra quem contratou.
    if (auth()->user()->isAdmin() || auth()->user()->clinic?->has_financial) {
        $abas['orcamentos'] = 'Orçamentos';
    }
@endphp

<div class="space-y-6">

    <!-- Cabeçalho do paciente -->
    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('clientes.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Clientes</a>
            <span class="mx-1">/</span>
            <span>Prontuário</span>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ $customer->name }}</h1>

                @unless($customer->is_active)
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200">Inativo</span>
                @endunless

                @if($customer->isMinor())
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Menor de idade</span>
                @endif
            </div>

            <div class="flex items-center gap-4 text-sm text-gray-500 tabular-nums">
                @if($customer->birth_date)
                    <span>{{ $customer->birth_date->format('d/m/Y') }} · {{ $customer->birth_date->age }} anos</span>
                @endif
                @if($customer->phone)
                    <span>{{ $customer->phone }}</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Abas -->
    <div class="border-b border-gray-200">
        <nav class="flex gap-6 -mb-px">
            @foreach($abas as $chave => $rotulo)
                <button
                    wire:click="$set('aba', '{{ $chave }}')"
                    @class([
                        'pb-3 text-sm font-medium border-b-2 transition-colors',
                        'border-blue-600 text-blue-700' => $aba === $chave,
                        'border-transparent text-gray-500 hover:text-gray-800 hover:border-gray-300' => $aba !== $chave,
                    ])
                >
                    {{ $rotulo }}
                </button>
            @endforeach
        </nav>
    </div>

    <!-- Conteúdo da aba: cada uma é um componente próprio, então trocar de aba não
         re-renderiza (nem perde o estado) das outras. -->
    <div>
        @if($aba === 'dados')
            <livewire:clientes.prontuario.dados :customer-id="$customerId" :key="'dados-'.$customerId" />
        @elseif($aba === 'historico')
            <livewire:clientes.prontuario.historico :customer-id="$customerId" :key="'historico-'.$customerId" />
        @elseif($aba === 'orcamentos')
            <livewire:clientes.prontuario.orcamentos :customer-id="$customerId" :key="'orcamentos-'.$customerId" />
        @else
            <livewire:clientes.prontuario.odontograma :customer-id="$customerId" :key="'odontograma-'.$customerId" />
        @endif
    </div>
</div>
