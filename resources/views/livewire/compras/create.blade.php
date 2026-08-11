<div class="space-y-6">

    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('compras.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Compras</a>
            <span class="mx-1">></span>
            <span>Nova</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Nova Compra</h1>
        <p class="text-sm text-gray-500 mt-1">Registra a compra, soma no estoque do produto e já lança a saída financeira — tudo de uma vez.</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 space-y-8">

            @if(Auth::user()->isAdmin())
                <div>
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

            <!-- Produto e Quantidade -->
            <div>
                <h3 class="text-sm font-semibold text-gray-700 mb-4">O que foi comprado</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Produto <span class="text-red-500">*</span></label>
                        <select wire:model="product_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            <option value="">Selecione uma opção</option>
                            @foreach($this->products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->unit }})</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-400 mt-1">Não achou? <a href="{{ route('produtos.create') }}" wire:navigate class="text-blue-600 hover:underline">Cadastre o produto</a> primeiro.</p>
                        @error('product_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fornecedor</label>
                        <select wire:model="supplier_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            <option value="">Sem fornecedor</option>
                            @foreach($this->suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantidade <span class="text-red-500">*</span></label>
                        <input type="number" step="0.001" min="0.001" wire:model.live="quantity" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('quantity') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Custo Unitário (R$) <span class="text-red-500">*</span></label>
                        <input type="number" step="0.01" min="0" wire:model.live="unit_cost" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('unit_cost') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Total</label>
                        <div class="w-full border border-gray-200 rounded-lg px-3 py-2 bg-gray-50 text-gray-900 font-semibold sm:text-sm">
                            R$ {{ number_format($this->totalCost, 2, ',', '.') }}
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Data da Compra <span class="text-red-500">*</span></label>
                        <input type="date" wire:model="purchase_date" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('purchase_date') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Lote <span class="text-gray-400 font-normal">(opcional)</span></label>
                        <input type="text" wire:model="batch" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Validade <span class="text-gray-400 font-normal">(opcional)</span></label>
                        <input type="date" wire:model="expiration_date" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>
                </div>
            </div>

            <!-- Pagamento: só existe se a compra vai virar despesa. Sem o módulo financeiro
                 a compra ainda vale, porque é ela que repõe o estoque. -->
            @if($this->launchesExpense())
            <div>
                <h3 class="text-sm font-semibold text-gray-700 mb-4">Pagamento (saída financeira)</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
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
                        <label class="block text-sm font-medium text-gray-700 mb-1">Vencimento <span class="text-red-500">*</span></label>
                        <input type="date" wire:model="due_date" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('due_date') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Forma de Pagamento <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="payment_plan" placeholder="Pix, Boleto, Cartão..." class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        @error('payment_plan') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="col-span-1 md:col-span-3">
                        <label class="flex items-center cursor-pointer w-fit">
                            <div class="relative">
                                <input type="checkbox" wire:model.live="paid_now" class="sr-only">
                                <div class="block {{ $paid_now ? 'bg-blue-500' : 'bg-gray-300' }} w-10 h-6 rounded-full transition-colors"></div>
                                <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform {{ $paid_now ? 'transform translate-x-4' : '' }}"></div>
                            </div>
                            <div class="ml-3 text-sm font-medium text-gray-700">Já foi pago?</div>
                        </label>
                    </div>

                    @if($paid_now)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Data do Pagamento</label>
                            <input type="date" wire:model="payment_date" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        </div>
                    @endif
                </div>
            </div>
            @else
                <p class="text-xs text-gray-400">
                    Esta compra entra no estoque. O lançamento no contas a pagar faz parte do
                    módulo financeiro, que não está contratado.
                </p>
            @endif

        </div>

        <div class="p-6 border-t border-gray-100 bg-gray-50 flex items-center justify-end space-x-3">
            <a href="{{ route('compras.index') }}" wire:navigate class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                Cancelar
            </a>

            <button wire:click="save" wire:loading.attr="disabled" class="px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1 disabled:opacity-50">
                Registrar Compra
            </button>
        </div>
    </div>
</div>
