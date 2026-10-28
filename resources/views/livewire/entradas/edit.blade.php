@php $revenue = $this->revenue; @endphp

<div class="space-y-6">

    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('entradas.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Entradas</a>
            <span class="mx-1">></span>
            <span>Detalhe</span>
        </div>
        <div class="flex flex-wrap items-baseline gap-3">
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ $revenue->description }}</h1>
            <span class="text-lg font-semibold text-gray-500 tabular-nums">R$ {{ number_format($revenue->total_amount, 2, ',', '.') }}</span>
        </div>
    </div>

    @if($fromAppointment)
        <div class="bg-blue-50 text-blue-700 border border-blue-100 rounded-xl px-4 py-3 text-sm flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            Esta entrada foi gerada automaticamente pelo faturamento de um agendamento.
        </div>
    @endif

    @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-xl px-4 py-3 text-sm font-medium">
            {{ session('status') }}
        </div>
    @endif

    {{-- Quitado não tem o que receber; o histórico fica na lista de parcelas. --}}
    @if($revenue->pendingAmount() > 0)
        <x-painel-recebimento
            :revenue="$revenue"
            :itens="$this->itensEmAberto"
            :recebendo="$recebendo" />
    @endif

    <!-- Parcelas -->
    <x-installment-list :installments="$revenue->installments" :payable="$revenue" acao="Receber" />

    <!-- Dados do lançamento -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100">
            <h3 class="text-sm font-semibold text-gray-700">Dados do lançamento</h3>
            <p class="text-xs text-gray-400 mt-0.5">Valor e parcelamento não são editáveis: alterá-los reescreveria o histórico de caixa. Para corrigir, estorne as parcelas e lance de novo.</p>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                @if(Auth::user()->isAdmin())
                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Clínica <span class="text-red-500">*</span></label>
                        <select wire:model.live="clinic_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            <option value="">Selecione uma opção</option>
                            @foreach($this->clinics as $clinic)
                                <option value="{{ $clinic->id }}">{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                        @error('clinic_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div class="col-span-1 md:col-span-2" x-data="{ open: false }">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cliente <span class="text-gray-400 font-normal">(opcional)</span></label>

                    @if($customer_id)
                        <div class="flex items-center justify-between border border-gray-300 rounded-lg px-3 py-2 bg-gray-50">
                            <span class="text-sm text-gray-900 font-medium">{{ $customerSearch }}</span>
                            <button type="button" wire:click="clearCustomer" class="text-xs text-gray-500 hover:text-red-600 transition-colors">Trocar</button>
                        </div>
                    @else
                        <div class="relative">
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="customerSearch"
                                x-on:focus="open = true"
                                x-on:click.outside="open = false"
                                placeholder="Buscar por nome ou CPF..."
                                class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            >
                            @if($customerSearch && $this->customerResults->isNotEmpty())
                                <div x-show="open" class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-56 overflow-y-auto">
                                    @foreach($this->customerResults as $result)
                                        <button type="button" wire:click="selectCustomer({{ $result->id }})" x-on:click="open = false" class="w-full text-left px-4 py-2 text-sm hover:bg-blue-50 transition-colors">
                                            <div class="font-medium text-gray-900">{{ $result->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $result->cpf_cnpj ?? 'Sem documento' }}</div>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                    @error('customer_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="col-span-1 md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descrição <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="description" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('description') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Categoria</label>
                    <select wire:model="financial_category_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">Sem categoria</option>
                        @foreach($this->categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Forma de Pagamento</label>
                    <div class="w-full border border-gray-200 rounded-lg px-3 py-2 bg-gray-50 text-gray-500 sm:text-sm">
                        {{ $revenue->payment_plan }}
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Definida pelo parcelamento, que não muda depois de lançado.</p>
                </div>
            </div>
        </div>

        <div class="p-6 border-t border-gray-100 bg-gray-50 flex items-center justify-end space-x-3">
            <a href="{{ route('entradas.index') }}" wire:navigate class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors">
                Voltar
            </a>

            <button wire:click="save" class="px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 shadow-sm transition-colors">
                Salvar Alterações
            </button>
        </div>
    </div>
</div>
