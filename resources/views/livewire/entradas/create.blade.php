<div class="space-y-6">

    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('entradas.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Entradas</a>
            <span class="mx-1">></span>
            <span>Nova</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Nova Entrada</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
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

                <!-- Paciente (opcional) -->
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
                                placeholder="Buscar por nome ou CPF (deixe em branco se não houver cliente)..."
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
                    <input type="text" wire:model="description" placeholder="Ex: Limpeza dental, venda de kit clareador..." class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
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
                    <label class="block text-sm font-medium text-gray-700 mb-1">Forma de Pagamento <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="payment_plan" placeholder="Ex: Pix, Cartão, Dinheiro..." class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('payment_plan') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valor Total (R$) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="total_amount" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('total_amount') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Forma de Pagamento <span class="text-red-500">*</span></label>
                    <select wire:model.live="payment_condition" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="cash">À vista</option>
                        <option value="installment">Parcelado</option>
                    </select>
                    @error('payment_condition') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                @if($payment_condition === 'installment')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nº de Parcelas <span class="text-red-500">*</span></label>
                        <input type="number" min="2" max="36" wire:model.live="installments" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('installments') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Entrada / Sinal (R$) <span class="text-gray-400 font-normal">(opcional)</span></label>
                        <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="down_payment" placeholder="Sem entrada" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <p class="text-xs text-gray-400 mt-1">Vira a 1ª parcela; o saldo é dividido nas demais.</p>
                        @error('down_payment') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        {{ $payment_condition === 'installment' ? '1º Vencimento' : 'Data do Recebimento' }}
                        <span class="text-red-500">*</span>
                    </label>
                    <input type="date" wire:model.live="first_due_date" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @if($payment_condition === 'installment')
                        <p class="text-xs text-gray-400 mt-1">As demais vencem mês a mês a partir daí.</p>
                    @endif
                    @error('first_due_date') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="col-span-1 md:col-span-2">
                    <label class="flex items-center cursor-pointer w-fit">
                        <div class="relative">
                            <input type="checkbox" wire:model="first_received" class="sr-only">
                            <div class="block {{ $first_received ? 'bg-emerald-500' : 'bg-gray-300' }} w-10 h-6 rounded-full transition-colors"></div>
                            <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform {{ $first_received ? 'transform translate-x-4' : '' }}"></div>
                        </div>
                        <div class="ml-3 text-sm font-medium text-gray-700">
                            {{ $payment_condition === 'installment' ? 'Primeira parcela já recebida?' : 'Já recebido?' }}
                        </div>
                    </label>
                </div>

                @if($payment_condition === 'installment')
                    <div class="col-span-1 md:col-span-2">
                        <x-installment-preview :preview="$this->preview" />
                    </div>
                @endif
            </div>
        </div>

        <div class="p-6 border-t border-gray-100 bg-gray-50 flex items-center justify-end space-x-3">
            <a href="{{ route('entradas.index') }}" wire:navigate class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Cancelar
            </a>

            <button wire:click="save" class="px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Lançar Entrada
            </button>
        </div>
    </div>
</div>
