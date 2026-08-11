@php
    use App\Support\Dentition;

    $statuses = $this->statusPorFace;
    $resumo = $this->resumo;

    [$denteSel, $faceSel] = $selecionada ? explode(':', $selecionada) : [null, null];
@endphp

<div class="space-y-4">

    @if(session('odontograma-salvo'))
        <div class="bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg px-4 py-2.5 text-sm">
            {{ session('odontograma-salvo') }}
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">

        <!-- Arcadas -->
        <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100">

            <div class="p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-gray-700">Odontograma</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Clique em uma face do dente para registrar.</p>
                </div>

                <!-- Troca de dentição -->
                <div class="inline-flex rounded-lg border border-gray-200 p-0.5">
                    @foreach([Dentition::PERMANENT => 'Permanente', Dentition::DECIDUOUS => 'Decídua'] as $valor => $rotulo)
                        <button
                            wire:click="trocarDentition('{{ $valor }}')"
                            @class([
                                'px-3 py-1 text-xs font-medium rounded-md transition-colors',
                                'bg-gray-900 text-white' => $dentition === $valor,
                                'text-gray-500 hover:text-gray-800' => $dentition !== $valor,
                            ])
                        >
                            {{ $rotulo }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Resumo -->
            <div class="px-5 py-3 border-b border-gray-100 flex flex-wrap items-center gap-5 text-xs">
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm border border-gray-300 bg-white"></span>
                    <span class="text-gray-500">Hígido</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm" style="background:#ef4444"></span>
                    <span class="text-gray-500">A tratar</span>
                    <span class="font-semibold text-gray-900 tabular-nums">{{ $resumo['planned'] }}</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm" style="background:#3b82f6"></span>
                    <span class="text-gray-500">Tratado</span>
                    <span class="font-semibold text-gray-900 tabular-nums">{{ $resumo['done'] }}</span>
                </div>
            </div>

            <div class="p-5 overflow-x-auto">
                <div class="min-w-[600px] w-fit mx-auto">

                    <!-- Arcada superior -->
                    <div class="flex justify-center items-end gap-3">
                        <div class="flex gap-1">
                            @foreach($arcadas['upper']['right'] as $dente)
                                <x-tooth :number="$dente" :statuses="$statuses" :selected="$selecionada" />
                            @endforeach
                        </div>

                        <div class="w-px self-stretch border-l border-dashed border-gray-200"></div>

                        <div class="flex gap-1">
                            @foreach($arcadas['upper']['left'] as $dente)
                                <x-tooth :number="$dente" :statuses="$statuses" :selected="$selecionada" />
                            @endforeach
                        </div>
                    </div>

                    <!-- Linha média entre as arcadas -->
                    <div class="border-t border-dashed border-gray-200 my-3"></div>

                    <!-- Arcada inferior -->
                    <div class="flex justify-center items-start gap-3">
                        <div class="flex gap-1">
                            @foreach($arcadas['lower']['right'] as $dente)
                                <x-tooth :number="$dente" :statuses="$statuses" :selected="$selecionada" flip />
                            @endforeach
                        </div>

                        <div class="w-px self-stretch border-l border-dashed border-gray-200"></div>

                        <div class="flex gap-1">
                            @foreach($arcadas['lower']['left'] as $dente)
                                <x-tooth :number="$dente" :statuses="$statuses" :selected="$selecionada" flip />
                            @endforeach
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Painel de registro: fica ao lado, não sobre o odontograma, pra o profissional
             continuar vendo a arcada enquanto registra. -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 xl:sticky xl:top-6">
            @if(! $selecionada)
                <div class="p-8 text-center">
                    <div class="mx-auto w-10 h-10 rounded-full bg-gray-50 border border-gray-100 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/></svg>
                    </div>
                    <p class="text-sm text-gray-400">Selecione uma face de um dente<br>para registrar um procedimento.</p>
                </div>
            @else
                <div class="p-5 border-b border-gray-100 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Dente {{ $denteSel }}</div>
                        <div class="text-base font-bold text-gray-900">{{ Dentition::surfaceLabel($faceSel, $denteSel) }}</div>
                    </div>
                    <button wire:click="fecharPainel" class="text-gray-300 hover:text-gray-600 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Situação</label>
                        <div class="space-y-1.5">
                            @foreach(['planned' => ['A tratar', '#ef4444'], 'done' => ['Tratado', '#3b82f6'], 'healthy' => ['Hígido (limpar)', null]] as $valor => [$rotulo, $cor])
                                <label @class([
                                    'flex items-center gap-2.5 px-3 py-2 rounded-lg border cursor-pointer transition-colors',
                                    'border-gray-900 bg-gray-50' => $status === $valor,
                                    'border-gray-200 hover:border-gray-300' => $status !== $valor,
                                ])>
                                    <input type="radio" wire:model.live="status" value="{{ $valor }}" class="text-gray-900 focus:ring-gray-900 border-gray-300">
                                    @if($cor)
                                        <span class="w-2.5 h-2.5 rounded-sm" style="background: {{ $cor }}"></span>
                                    @else
                                        <span class="w-2.5 h-2.5 rounded-sm border border-gray-300 bg-white"></span>
                                    @endif
                                    <span class="text-sm text-gray-700">{{ $rotulo }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('status') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    @if($status !== 'healthy')
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Procedimento</label>
                            <select wire:model="procedure_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                <option value="">Não especificado</option>
                                @foreach($this->procedures as $procedure)
                                    <option value="{{ $procedure->id }}">{{ $procedure->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($status === 'done')
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Realizado em</label>
                            <input type="date" wire:model="performed_at" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                            <p class="text-[11px] text-gray-400 mt-1">Em branco, assume hoje.</p>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Observação</label>
                        <textarea wire:model="notes" rows="3" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm"></textarea>
                        @error('notes') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <button wire:click="registrar" class="w-full px-4 py-2 bg-gray-900 text-white rounded-lg text-sm font-semibold hover:bg-gray-800 transition-colors">
                        Registrar
                    </button>
                </div>

                <!-- Histórico da face -->
                @if($this->historicoDaFace->isNotEmpty())
                    <div class="border-t border-gray-100">
                        <div class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Histórico desta face</div>
                        <div class="max-h-64 overflow-y-auto divide-y divide-gray-50">
                            @foreach($this->historicoDaFace as $registro)
                                <div class="px-5 py-2.5 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span @class([
                                            'w-1.5 h-1.5 rounded-full shrink-0',
                                            'bg-red-500' => $registro->status === 'planned',
                                            'bg-blue-500' => $registro->status === 'done',
                                            'bg-gray-300' => $registro->status === 'healthy',
                                        ])></span>
                                        <span class="font-medium text-gray-700">{{ $registro->statusLabel() }}</span>
                                        <span class="text-gray-400 tabular-nums ml-auto">{{ $registro->created_at->format('d/m/Y') }}</span>
                                    </div>
                                    <div class="text-gray-400 mt-0.5 pl-3.5">
                                        {{ $registro->procedure->name ?? 'Sem procedimento' }}
                                        · {{ $registro->professional->name ?? 'Autor não registrado' }}
                                    </div>
                                    @if($registro->notes)
                                        <div class="text-gray-500 mt-1 pl-3.5">{{ $registro->notes }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
