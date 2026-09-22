<div class="space-y-6">
    
    <!-- Cabeçalho -->
    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('clientes.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Clientes</a> 
            <span class="mx-1">></span> 
            <span>Criar</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Criar Cliente</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        
        <!-- Wizard Header (Abas) -->
        <div class="border-b border-gray-100 bg-gray-50/50 flex flex-wrap sm:flex-nowrap">
            <!-- Passo 1 -->
            <div class="flex-1 p-4 flex items-center border-r border-gray-100 {{ $currentStep === 1 ? 'bg-white shadow-sm ring-1 ring-gray-900/5 relative z-10' : 'opacity-70' }}">
                <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $currentStep === 1 ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-500' }} border border-transparent mr-4">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold {{ $currentStep === 1 ? 'text-blue-600' : 'text-gray-700' }}">Dados Pessoais</h3>
                    <p class="text-xs text-gray-500">Identificação e contato.</p>
                </div>
            </div>

            <!-- Passo 2 (Condicional) -->
            @if($requiresGuardian)
                <div class="flex-1 p-4 flex items-center border-r border-gray-100 {{ $currentStep === 2 ? 'bg-white shadow-sm ring-1 ring-gray-900/5 relative z-10' : 'opacity-70' }}">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $currentStep === 2 ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-500' }} border border-transparent mr-4">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold {{ $currentStep === 2 ? 'text-blue-600' : 'text-gray-700' }}">Responsável</h3>
                        <p class="text-xs text-gray-500">Menores de 18 anos.</p>
                    </div>
                </div>
            @endif

            <!-- Passo 3 -->
            <div class="flex-1 p-4 flex items-center {{ $currentStep === 3 ? 'bg-white shadow-sm ring-1 ring-gray-900/5 relative z-10' : 'opacity-70' }}">
                <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $currentStep === 3 ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-500' }} border border-transparent mr-4">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold {{ $currentStep === 3 ? 'text-blue-600' : 'text-gray-700' }}">Endereço</h3>
                    <p class="text-xs text-gray-500">Dados de localização.</p>
                </div>
            </div>
        </div>

        <!-- Formulários -->
        <div class="p-6">
            
            <!-- STEP 1: Dados Pessoais -->
            @if($currentStep === 1)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if(Auth::user()->role === 'admin')
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Clínica <span class="text-red-500">*</span></label>
                            <select wire:model="clinic_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                                <option value="">Selecione uma opção</option>
                                @foreach($this->clinics as $clinic)
                                    <option value="{{ $clinic->id }}">{{ $clinic->name }}</option>
                                @endforeach
                            </select>
                            @error('clinic_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome Completo <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="name" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">CPF/CNPJ <span class="text-red-500">*</span></label>
                        <input type="text" x-mask:dynamic="$input.length > 14 ? '99.999.999/9999-99' : '999.999.999-99'" wire:model="cpf_cnpj" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('cpf_cnpj') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Data de Nascimento</label>
                        <input type="date" wire:model.live.debounce.500ms="birth_date" min="1900-01-01" max="{{ now()->format('Y-m-d') }}" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('birth_date') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    @unless($requiresGuardian)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Telefone/WhatsApp</label>
                            <input type="text" x-mask:dynamic="$input.length > 14 ? '(99) 99999-9999' : '(99) 9999-9999'" wire:model="phone" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" wire:model="email" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        </div>
                    @else
                        <div class="col-span-1 md:col-span-2 bg-blue-50 text-blue-700 p-3 rounded-lg text-xs border border-blue-100">
                            Paciente menor de idade: o contato (telefone/e-mail) será o do responsável, informado no próximo passo.
                        </div>
                    @endunless

                    <div class="col-span-1 md:col-span-2 mt-2">
                        <label class="flex items-center cursor-pointer">
                            <div class="relative">
                                <input type="checkbox" wire:model="is_active" class="sr-only">
                                <div class="block {{ $is_active ? 'bg-blue-500' : 'bg-gray-300' }} w-10 h-6 rounded-full transition-colors"></div>
                                <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform {{ $is_active ? 'transform translate-x-4' : '' }}"></div>
                            </div>
                            <div class="ml-3 text-sm font-medium text-gray-700">
                                Cadastro Ativo?
                            </div>
                        </label>
                    </div>
                </div>
            @endif

            <!-- STEP 2: Responsável -->
            @if($currentStep === 2)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="col-span-1 md:col-span-2 bg-blue-50 text-blue-700 p-4 rounded-lg text-sm mb-2 border border-blue-100">
                        O paciente possui menos de 18 anos. É obrigatório vincular um responsável legal.
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome do Responsável <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="guardian_name" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('guardian_name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">CPF do Responsável <span class="text-red-500">*</span></label>
                        <input type="text" x-mask:dynamic="$input.length > 14 ? '99.999.999/9999-99' : '999.999.999-99'" wire:model="guardian_cpf" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('guardian_cpf') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Telefone do Responsável</label>
                        <input type="text" wire:model="guardian_phone" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>
                </div>
            @endif

            <!-- STEP 3: Endereço -->
            @if($currentStep === 3)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">CEP <span class="text-red-500">*</span></label>
                        <input type="text" x-mask="99999-999" wire:model.live.blur="zip_code" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('zip_code') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Rua/Logradouro <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="street" class="w-full bg-gray-50 border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Número <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="number" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Complemento</label>
                        <input type="text" wire:model="complement" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Bairro <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="neighborhood" class="w-full bg-gray-50 border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cidade <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="city" class="w-full bg-gray-50 border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Estado (UF) <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="state" class="w-full bg-gray-50 border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>
                </div>
            @endif

        </div>

        <!-- Footer (Botões de Ação) -->
        <div class="p-6 border-t border-gray-100 bg-gray-50 flex items-center justify-between">
            <div>
                @if($currentStep > 1)
                    <button wire:click="prevStep" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                        Anterior
                    </button>
                @endif
            </div>
            
            <div class="flex space-x-3">
                <a href="{{ route('clientes.index') }}" wire:navigate class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                    Cancelar
                </a>
                
                @if($currentStep === 3)
                    <button wire:click="save" class="px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                        Criar Cliente
                    </button>
                @else
                    <button wire:click="nextStep" class="px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                        Próximo
                    </button>
                @endif
            </div>
        </div>

    </div>
</div>