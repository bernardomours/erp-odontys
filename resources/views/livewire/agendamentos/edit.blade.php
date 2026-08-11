<div class="space-y-6">

    <div>
        <div class="text-sm text-gray-500 mb-1 flex items-center">
            <a href="{{ route('agendamentos.index') }}" wire:navigate class="hover:text-blue-600 transition-colors">Agenda</a>
            <span class="mx-1">></span>
            <span>Editar Agendamento</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Editar Agendamento</h1>
    </div>

    <!-- Ações rápidas de status -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-wrap items-center gap-3">
        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mr-1">Status atual:</span>
        <span @class([
            'inline-flex items-center px-2.5 py-1 rounded text-xs font-medium border',
            'bg-blue-50 text-blue-700 border-blue-200' => $status === 'Scheduled',
            'bg-teal-50 text-teal-700 border-teal-200' => $status === 'Confirmed',
            'bg-gray-100 text-gray-600 border-gray-200' => $status === 'Completed',
            'bg-red-50 text-red-700 border-red-200' => $status === 'Cancelled',
        ])>
            {{ match($status) { 'Scheduled' => 'Agendado', 'Confirmed' => 'Confirmado', 'Completed' => 'Concluído', 'Cancelled' => 'Cancelado', default => $status } }}
        </span>

        <div class="flex-1"></div>

        @if($alreadyBilled)
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                Faturado
            </span>
        @endif

        @unless($alreadyBilled)
            @if($status !== 'Confirmed')
                <button wire:click="setStatus('Confirmed')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-teal-50 text-teal-700 border border-teal-200 hover:bg-teal-100 transition-colors">
                    Confirmar
                </button>
            @endif
            @if($this->canBill())
                <button wire:click="openBilling" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition-colors shadow-sm">
                    Faturar e Finalizar
                </button>
            @endif
            @if($status !== 'Completed')
                <button wire:click="setStatus('Completed')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-100 text-gray-700 border border-gray-200 hover:bg-gray-200 transition-colors">
                    Concluir sem faturar
                </button>
            @endif
        @endunless
        @if($status !== 'Cancelled')
            <button wire:click="setStatus('Cancelled')" wire:confirm="Cancelar este agendamento?" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-red-50 text-red-700 border border-red-200 hover:bg-red-100 transition-colors">
                Cancelar
            </button>
        @endif
    </div>

    <!-- Painel de Faturamento -->
    @if($showBilling)
        <div class="bg-white rounded-xl shadow-sm border border-emerald-200 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-emerald-50/50">
                <h3 class="text-sm font-bold text-emerald-800">Faturar e Finalizar Atendimento</h3>
                <p class="text-xs text-emerald-700/80 mt-0.5">Isso vai lançar uma entrada no financeiro e marcar o agendamento como concluído.</p>
            </div>
            <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" wire:model="billing_amount" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                    @error('billing_amount') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Categoria</label>
                    <select wire:model="billing_financial_category_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        <option value="">Sem categoria</option>
                        @foreach($this->billingCategories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Parcelas</label>
                    <input type="number" min="1" max="36" wire:model="billing_installments" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                    @error('billing_installments') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="col-span-1 md:col-span-3">
                    <label class="flex items-center cursor-pointer w-fit">
                        <div class="relative">
                            <input type="checkbox" wire:model="billing_received_now" class="sr-only">
                            <div class="block {{ $billing_received_now ? 'bg-emerald-500' : 'bg-gray-300' }} w-10 h-6 rounded-full transition-colors"></div>
                            <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform {{ $billing_received_now ? 'transform translate-x-4' : '' }}"></div>
                        </div>
                        <div class="ml-3 text-sm font-medium text-gray-700">Pagamento já recebido agora?</div>
                    </label>
                </div>

                @if($this->billingMaterials->isNotEmpty())
                    <div class="col-span-1 md:col-span-3 rounded-lg border border-gray-200 overflow-hidden">
                        <div class="px-4 py-2.5 bg-gray-50 border-b border-gray-200">
                            <span class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Materiais que sairão do estoque</span>
                        </div>
                        <div class="divide-y divide-gray-50">
                            @foreach($this->billingMaterials as $material)
                                @php
                                    $usar = (float) $material->pivot->quantity;
                                    $resta = (float) $material->current_stock - $usar;
                                @endphp
                                <div class="flex items-center gap-3 px-4 py-2 text-sm">
                                    <span class="text-gray-700">{{ $material->name }}</span>
                                    <span class="flex-1"></span>
                                    <span class="text-gray-900 font-medium tabular-nums">−{{ \App\Support\Quantity::format($usar, $material->unit) }}</span>
                                    <span class="w-32 text-right text-xs tabular-nums {{ $resta < 0 ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                                        resta {{ \App\Support\Quantity::format($resta, $material->unit) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
            <div class="p-5 border-t border-gray-100 bg-gray-50 flex items-center justify-end gap-3">
                <button wire:click="$set('showBilling', false)" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors">
                    Cancelar
                </button>
                <button wire:click="confirmBilling" wire:loading.attr="disabled" wire:target="confirmBilling" class="px-5 py-2 bg-emerald-500 text-white rounded-lg text-sm font-semibold hover:bg-emerald-600 shadow-sm transition-colors disabled:opacity-50">
                    Confirmar Faturamento
                </button>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                @if(Auth::user()->isAdmin())
                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Clínica <span class="text-red-500">*</span></label>
                        <select wire:model="clinic_id" disabled class="w-full border-gray-300 rounded-lg shadow-sm bg-gray-50 sm:text-sm">
                            @foreach($this->clinics as $clinic)
                                <option value="{{ $clinic->id }}">{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-400 mt-1">A clínica de um agendamento não pode ser alterada após criado.</p>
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

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select wire:model="status" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="Scheduled">Agendado</option>
                        <option value="Confirmed">Confirmado</option>
                        <option value="Completed">Concluído</option>
                        <option value="Cancelled">Cancelado</option>
                    </select>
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
                Salvar Alterações
            </button>
        </div>
    </div>
</div>
