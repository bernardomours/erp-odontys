@php
    $statusStyles = [
        'Scheduled' => ['bg-blue-50 text-blue-700 border-blue-200', 'Agendado'],
        'Confirmed' => ['bg-teal-50 text-teal-700 border-teal-200', 'Confirmado'],
        'Completed' => ['bg-gray-100 text-gray-600 border-gray-200', 'Concluído'],
        'Cancelled' => ['bg-red-50 text-red-700 border-red-200', 'Cancelado'],
    ];
@endphp

<div class="space-y-4">

    @if(session('historico-salvo'))
        <div class="bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg px-4 py-2.5 text-sm">
            {{ session('historico-salvo') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-semibold text-gray-700">Histórico do Paciente</h3>
                <p class="text-xs text-gray-400 mt-0.5">
                    Atendimentos e procedimentos marcados no odontograma, do mais recente ao mais antigo.
                </p>
            </div>
            <span class="text-xs text-gray-400 tabular-nums">
                {{ $this->atendimentos->count() }} atendimento(s) · {{ $this->procedimentosNoOdontograma->count() }} no odontograma
            </span>
        </div>

        @if($this->linhaDoTempo->isEmpty())
            <div class="p-12 text-center text-sm text-gray-400">
                Este paciente ainda não tem atendimentos nem procedimentos registrados.
            </div>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($this->linhaDoTempo as $evento)

                {{--
                    Procedimento marcado como tratado no odontograma.

                    Entra aqui porque o histórico lia só `PatientSchedule`:
                    quem atendia sem passar pela agenda marcava o dente e não
                    via nada no prontuário.
                --}}
                @if($evento['tipo'] === 'dente')
                    {{-- Forma de bloco de propósito: a forma inline com parênteses
                         é casada como abertura do bloco que existe mais abaixo
                         nesta view, e o Blade engole tudo que estiver no meio. --}}
                    @php $registro = $evento['registro']; @endphp

                    <div class="p-5 hover:bg-gray-50/50 transition-colors" wire:key="dente-{{ $registro->id }}">
                        <div class="flex flex-wrap items-start gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-sm font-semibold text-gray-900 tabular-nums">
                                        {{ $evento['data']->format('d/m/Y') }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border bg-sky-50 text-sky-700 border-sky-200">
                                        Odontograma
                                    </span>
                                </div>

                                <div class="text-sm text-gray-600">
                                    {{ $registro->procedure->name ?? 'Procedimento não informado' }}
                                    <span class="text-gray-400">
                                        · dente {{ $registro->tooth_number }} · {{ $registro->surfaceLabel() }}
                                    </span>
                                </div>

                                <div class="text-xs text-gray-400 mt-0.5">
                                    {{ $registro->professional->name ?? 'Profissional não informado' }}
                                </div>

                                @if($registro->notes)
                                    <div class="mt-3 text-sm text-gray-700 bg-gray-50 border border-gray-100 rounded-lg p-3 whitespace-pre-line">{{ $registro->notes }}</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @continue
                @endif

                @php
                    $atendimento = $evento['registro'];
                    [$badge, $rotulo] = $statusStyles[$atendimento->status] ?? ['bg-gray-100 text-gray-600 border-gray-200', $atendimento->status];
                    $editando = $editandoId === $atendimento->id;
                @endphp

                    <div wire:key="atendimento-{{ $atendimento->id }}" class="p-5 {{ $editando ? 'bg-blue-50/30' : 'hover:bg-gray-50/50' }} transition-colors">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-sm font-semibold text-gray-900 tabular-nums">
                                        {{ $atendimento->schedule_date->format('d/m/Y') }}
                                        <span class="text-gray-400 font-normal">às {{ $atendimento->schedule_date->format('H:i') }}</span>
                                    </span>

                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border {{ $badge }}">{{ $rotulo }}</span>
                                </div>

                                <div class="text-sm text-gray-600">
                                    {{ $atendimento->procedure->name ?? 'Sem procedimento definido' }}
                                    @if($atendimento->tooth_number)
                                        <span class="text-gray-400">· dente {{ $atendimento->tooth_number }}</span>
                                    @endif
                                </div>

                                <div class="text-xs text-gray-400 mt-0.5">
                                    {{ $atendimento->professional->name ?? 'Profissional não informado' }}
                                </div>
                            </div>

                            @unless($editando)
                                <button wire:click="editar({{ $atendimento->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 transition-colors shrink-0">
                                    {{ $atendimento->clinical_evolution ? 'Editar evolução' : 'Registrar evolução' }}
                                </button>
                            @endunless
                        </div>

                        <!-- Evolução clínica -->
                        <div class="mt-3">
                            @if($editando)
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Evolução Clínica</label>
                                <textarea
                                    wire:model="evolucao"
                                    rows="4"
                                    placeholder="Descreva o que foi realizado no atendimento, materiais utilizados, intercorrências e orientações dadas ao paciente."
                                    class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                ></textarea>
                                @error('evolucao') <span class="text-xs text-red-500">{{ $message }}</span> @enderror

                                <div class="flex items-center justify-end gap-2 mt-2">
                                    <button wire:click="cancelar" class="px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-xs font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                                        Cancelar
                                    </button>
                                    <button wire:click="salvarEvolucao" class="px-4 py-1.5 bg-blue-500 text-white rounded-lg text-xs font-semibold hover:bg-blue-600 transition-colors">
                                        Salvar Evolução
                                    </button>
                                </div>
                            @elseif($atendimento->clinical_evolution)
                                <div class="text-sm text-gray-700 bg-gray-50 border border-gray-100 rounded-lg p-3 whitespace-pre-line">{{ $atendimento->clinical_evolution }}</div>
                            @else
                                <div class="text-sm text-gray-300 italic">Sem evolução registrada.</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
