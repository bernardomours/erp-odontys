<div class="space-y-6">

    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('agendamentos.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Agenda</a>
            <span class="mx-1">></span>
            <span>Novo Agendamento</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Novo Agendamento</h1>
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

                <!-- Paciente -->
                <div class="col-span-1 md:col-span-2" x-data="{ open: false }">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Paciente <span class="text-red-500">*</span></label>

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
                                        <button
                                            type="button"
                                            wire:click="selectCustomer({{ $result->id }})"
                                            x-on:click="open = false"
                                            class="w-full text-left px-4 py-2 text-sm hover:bg-blue-50 transition-colors"
                                        >
                                            <div class="font-medium text-gray-900">{{ $result->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $result->cpf_cnpj ?? 'Sem documento' }}</div>
                                        </button>
                                    @endforeach
                                </div>
                            @elseif(mb_strlen($customerSearch) >= 2)
                                <div x-show="open" class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg px-4 py-3 text-sm text-gray-500">
                                    Nenhum paciente encontrado.
                                </div>
                            @endif
                        </div>
                    @endif
                    @error('customer_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Profissional <span class="text-red-500">*</span></label>
                    <select wire:model="user_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">Selecione uma opção</option>
                        @foreach($this->professionals as $professional)
                            <option value="{{ $professional->id }}">{{ $professional->name }}</option>
                        @endforeach
                    </select>
                    @error('user_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Procedimento</label>
                    <select wire:model.live="procedure_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">Selecione uma opção</option>
                        @foreach($this->procedures as $procedure)
                            <option value="{{ $procedure->id }}">{{ $procedure->name }} ({{ $procedure->duration_minutes }} min)</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Data <span class="text-red-500">*</span></label>
                    <input type="date" wire:model="schedule_date" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('schedule_date') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Horário <span class="text-red-500">*</span></label>
                    <input type="time" wire:model="schedule_time" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('schedule_time') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Duração (minutos) <span class="text-red-500">*</span></label>
                    <input type="number" step="5" min="5" max="600" wire:model="duration_minutes" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('duration_minutes') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Dente(s)</label>
                    <input type="text" wire:model="tooth_number" placeholder="Ex: 11, 12" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                </div>

                <div class="col-span-1 md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Observações</label>
                    <textarea wire:model="notes" rows="3" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"></textarea>
                </div>
            </div>
        </div>

        <div class="p-6 border-t border-gray-100 bg-gray-50 flex items-center justify-end space-x-3">
            <a href="{{ route('agendamentos.index') }}" wire:navigate class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Cancelar
            </a>

            <button wire:click="save" class="px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Agendar
            </button>
        </div>
    </div>
</div>
