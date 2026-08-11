<div class="space-y-6">

    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('procedimentos.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Procedimentos</a>
            <span class="mx-1">></span>
            <span>Criar</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Cadastrar Procedimento</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if(Auth::user()->isAdmin())
                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Clínica <span class="text-red-500">*</span></label>
                        {{-- .live: a lista de materiais depende da clínica escolhida. Sem
                             isso ela nunca carregava para o admin. --}}
                        <select wire:model.live="clinic_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            <option value="">Selecione uma opção</option>
                            @foreach($this->clinics as $clinic)
                                <option value="{{ $clinic->id }}">{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                        @error('clinic_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div class="col-span-1 md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nome do Procedimento <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="name" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valor Base (R$) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" wire:model="base_price" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('base_price') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Duração Padrão (minutos) <span class="text-red-500">*</span></label>
                    <input type="number" step="5" min="5" max="600" wire:model="duration_minutes" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    <p class="text-xs text-gray-400 mt-1">Usada para pré-preencher a duração ao agendar este procedimento.</p>
                    @error('duration_minutes') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="col-span-1 md:col-span-2 mt-2">
                    <label class="flex items-center cursor-pointer w-fit">
                        <div class="relative">
                            <input type="checkbox" wire:model="is_active" class="sr-only">
                            <div class="block {{ $is_active ? 'bg-blue-500' : 'bg-gray-300' }} w-10 h-6 rounded-full transition-colors"></div>
                            <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform {{ $is_active ? 'transform translate-x-4' : '' }}"></div>
                        </div>
                        <div class="ml-3 text-sm font-medium text-gray-700">Procedimento Ativo?</div>
                    </label>
                </div>

                {{-- A receita só serve pra dar baixa no estoque, e estoque é módulo
                     financeiro. Sem ele, a seção seria uma promessa que a clínica não tem
                     como cumprir (nem consegue cadastrar produto). --}}
                @if($this->canManageMaterials())
                    <div class="col-span-1 md:col-span-2 pt-6 mt-2 border-t border-gray-100">
                        <x-procedure-materials :materiais="$materiais" :produtos="$this->produtos" :clinica-escolhida="$this->hasClinicSelected()" />
                    </div>
                @endif
            </div>
        </div>

        <div class="p-6 border-t border-gray-100 bg-gray-50 flex items-center justify-end space-x-3">
            <a href="{{ route('procedimentos.index') }}" wire:navigate class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Cancelar
            </a>

            <button wire:click="save" class="px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Cadastrar
            </button>
        </div>
    </div>
</div>
