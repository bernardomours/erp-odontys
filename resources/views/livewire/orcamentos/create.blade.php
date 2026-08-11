<div class="space-y-6">

    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('orcamentos.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Orçamentos</a>
            <span class="mx-1">/</span>
            <span>Novo</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Novo Orçamento</h1>
    </div>

    <form wire:submit="save" class="space-y-6">

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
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
                    <label class="block text-sm font-medium text-gray-700 mb-1">Paciente <span class="text-red-500">*</span></label>

                    @if($customer_id)
                        <div class="flex items-center justify-between border border-gray-300 rounded-lg px-3 py-2 bg-gray-50">
                            <span class="text-sm text-gray-900 font-medium">{{ $customerSearch }}</span>
                            <button type="button" wire:click="clearCustomer" class="text-xs text-gray-500 hover:text-red-600 transition-colors">Trocar</button>
                        </div>
                    @else
                        <div class="relative">
                            <input type="text" wire:model.live.debounce.300ms="customerSearch"
                                   x-on:focus="open = true" x-on:click.outside="open = false"
                                   placeholder="Buscar por nome ou CPF..."
                                   class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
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

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Proposta válida até</label>
                    <input type="date" wire:model="valid_until" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    <p class="mt-1 text-xs text-gray-400">Passada essa data, o orçamento aparece como vencido na listagem.</p>
                    @error('valid_until') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Observações</label>
                    <textarea wire:model="notes" rows="2" placeholder="Condições combinadas, orientações..."
                              class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"></textarea>
                    @error('notes') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <x-treatment-plan-items
                :itens="$itens"
                :procedures="$this->procedures"
                :pendencias="$this->pendencias"
                :itens-total="$this->itensTotal"
                :desconto="$discount_amount"
                :total="$this->total" />
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('orcamentos.index') }}" wire:navigate class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                Cancelar
            </a>
            <button type="submit" class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Criar Orçamento
            </button>
        </div>
    </form>
</div>
