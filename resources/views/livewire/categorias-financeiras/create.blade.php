<div class="space-y-6">

    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('categorias-financeiras.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Categorias</a>
            <span class="mx-1">></span>
            <span>Nova</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Nova Categoria</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if(Auth::user()->isAdmin())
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

                <div class="col-span-1 md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nome <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="name" placeholder="Ex: Consultas, Aluguel, Materiais..." class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    @error('name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipo <span class="text-red-500">*</span></label>
                    <select wire:model="type" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="revenue">Entrada</option>
                        <option value="expense">Saída</option>
                    </select>
                </div>

                <div class="flex items-end">
                    <label class="flex items-center cursor-pointer mb-2">
                        <div class="relative">
                            <input type="checkbox" wire:model="is_active" class="sr-only">
                            <div class="block {{ $is_active ? 'bg-blue-500' : 'bg-gray-300' }} w-10 h-6 rounded-full transition-colors"></div>
                            <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform {{ $is_active ? 'transform translate-x-4' : '' }}"></div>
                        </div>
                        <div class="ml-3 text-sm font-medium text-gray-700">Categoria Ativa?</div>
                    </label>
                </div>
            </div>
        </div>

        <div class="p-6 border-t border-gray-100 bg-gray-50 flex items-center justify-end space-x-3">
            <a href="{{ route('categorias-financeiras.index') }}" wire:navigate class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Cancelar
            </a>

            <button wire:click="save" class="px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Cadastrar
            </button>
        </div>
    </div>
</div>
