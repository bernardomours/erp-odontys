@php
    $startHour = $this::START_HOUR;
    $endHour = $this::END_HOUR;
    $slotMinutes = $this::SLOT_MINUTES;
    $totalMinutes = ($endHour - $startHour) * 60;
    $slotCount = (int) ($totalMinutes / $slotMinutes);
    $pxPerSlot = 44;
    $totalHeight = $slotCount * $pxPerSlot;
    $pxPerMinute = $pxPerSlot / $slotMinutes;

    $statusStyles = [
        'Scheduled' => ['bg' => 'bg-blue-50', 'border' => 'border-blue-300', 'text' => 'text-blue-800', 'label' => 'Agendado'],
        'Confirmed' => ['bg' => 'bg-teal-50', 'border' => 'border-teal-300', 'text' => 'text-teal-800', 'label' => 'Confirmado'],
        'Completed' => ['bg' => 'bg-gray-100', 'border' => 'border-gray-300', 'text' => 'text-gray-600', 'label' => 'Concluído'],
        'Cancelled' => ['bg' => 'bg-red-50', 'border' => 'border-red-200', 'text' => 'text-red-400 line-through', 'label' => 'Cancelado'],
    ];
@endphp

<div class="space-y-6">

    <!-- Cabeçalho -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500 mb-1">Agenda</div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Agendamentos</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Link externo pro portal gov.br: abre em outra aba e leva rel="noopener" pra
                 página de destino não conseguir manipular a nossa via window.opener. --}}
            <a
                href="https://sso.acesso.gov.br/login?client_id=www.gov.br&authorization_id=19e4b0e3ef5"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-gray-300 text-sm font-medium text-gray-700 rounded-lg shadow-sm hover:bg-gray-50 hover:text-gray-900 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
            >
                Emitir NF · Via GOV
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            </a>

            <a
                href="{{ route('agendamentos.create', ['professional_id' => $professionalId, 'date' => now()->format('Y-m-d')]) }}"
                wire:navigate
                class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
            >
                Novo Agendamento
            </a>
        </div>
    </div>

    <!-- Barra de controle -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-col md:flex-row md:items-center gap-4">

        @if(Auth::user()->isAdmin())
            <select wire:model.live="clinicId" class="border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                @foreach($this->clinics as $clinic)
                    <option value="{{ $clinic->id }}">{{ $clinic->name }}</option>
                @endforeach
            </select>
        @endif

        <select wire:model.live="professionalId" class="border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
            @foreach($this->professionals as $professional)
                <option value="{{ $professional->id }}">{{ $professional->name }}</option>
            @endforeach
        </select>

        <div class="flex-1"></div>

        <div class="flex items-center gap-2">
            <button wire:click="previousWeek" class="p-2 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
            </button>

            <button wire:click="goToToday" class="px-3 py-2 rounded-lg border border-gray-200 text-sm font-medium text-gray-600 hover:bg-gray-50 transition-colors">
                Hoje
            </button>

            <button wire:click="nextWeek" class="p-2 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
            </button>

            <span class="text-sm font-semibold text-gray-700 ml-2">
                {{ $this->weekDays->first()->locale('pt_BR')->translatedFormat('d \d\e M') }} – {{ $this->weekDays->last()->locale('pt_BR')->translatedFormat('d \d\e M \d\e Y') }}
            </span>
        </div>
    </div>

    @if($this->professionals->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center text-gray-500">
            Nenhum profissional cadastrado nessa clínica ainda.
        </div>
    @else
        <!-- Grade Semanal -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <div class="min-w-[900px]">

                    <!-- Cabeçalho dos dias -->
                    <div class="grid grid-cols-[56px_repeat(7,1fr)] border-b border-gray-100 sticky top-0 bg-white z-10">
                        <div></div>
                        @foreach($this->weekDays as $day)
                            <div class="text-center py-3 border-l border-gray-100 {{ $day->isToday() ? 'bg-blue-50/50' : '' }}">
                                <div class="text-[11px] font-semibold uppercase tracking-wider {{ $day->isToday() ? 'text-blue-600' : 'text-gray-400' }}">
                                    {{ $day->locale('pt_BR')->translatedFormat('D') }}
                                </div>
                                <div class="text-lg font-bold {{ $day->isToday() ? 'text-blue-600' : 'text-gray-800' }}">
                                    {{ $day->format('d') }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Corpo: coluna de horários + 7 colunas de dias -->
                    <div class="grid grid-cols-[56px_repeat(7,1fr)] max-h-[70vh] overflow-y-auto">

                        <!-- Coluna de horários -->
                        <div class="relative" style="height: {{ $totalHeight }}px">
                            @for ($i = 0; $i <= $slotCount; $i += 2)
                                <div class="absolute left-0 right-1 text-right text-[10px] text-gray-400 -translate-y-1/2 pr-1" style="top: {{ $i * $pxPerSlot }}px">
                                    {{ sprintf('%02d:00', $startHour + ($i * $slotMinutes / 60)) }}
                                </div>
                            @endfor
                        </div>

                        @foreach($this->weekDays as $day)
                            @php $dayKey = $day->format('Y-m-d'); @endphp
                            <div class="relative border-l border-gray-100 {{ $day->isToday() ? 'bg-blue-50/20' : '' }}" style="height: {{ $totalHeight }}px">

                                <!-- Linhas de grade + alvos de clique pra criar agendamento -->
                                @for ($i = 0; $i < $slotCount; $i++)
                                    @php
                                        $slotMinute = $startHour * 60 + $i * $slotMinutes;
                                        $slotTime = sprintf('%02d:%02d', intdiv($slotMinute, 60), $slotMinute % 60);
                                    @endphp
                                    <a
                                        href="{{ route('agendamentos.create', ['professional_id' => $professionalId, 'date' => $dayKey, 'time' => $slotTime]) }}"
                                        wire:navigate
                                        class="absolute left-0 right-0 border-t border-gray-50 hover:bg-blue-50 transition-colors"
                                        style="top: {{ $i * $pxPerSlot }}px; height: {{ $pxPerSlot }}px"
                                    ></a>
                                @endfor

                                <!-- Indicador de "agora" -->
                                @if($day->isToday() && now()->hour >= $startHour && now()->hour < $endHour)
                                    <div class="absolute left-0 right-0 border-t-2 border-red-400 z-20 pointer-events-none" style="top: {{ (now()->hour * 60 + now()->minute - $startHour * 60) * $pxPerMinute }}px">
                                        <div class="w-1.5 h-1.5 rounded-full bg-red-400 -mt-[3px] -ml-[3px]"></div>
                                    </div>
                                @endif

                                <!-- Blocos de agendamento -->
                                @foreach($this->appointmentsByDay->get($dayKey, collect()) as $appointment)
                                    @php
                                        $minutesFromStart = ($appointment->schedule_date->hour * 60 + $appointment->schedule_date->minute) - ($startHour * 60);
                                        $top = max(0, $minutesFromStart) * $pxPerMinute;
                                        $height = max(20, $appointment->duration_minutes * $pxPerMinute - 2);
                                        $style = $statusStyles[$appointment->status] ?? $statusStyles['Scheduled'];
                                    @endphp
                                    <a
                                        href="{{ route('agendamentos.edit', $appointment) }}"
                                        wire:navigate
                                        class="absolute left-1 right-1 rounded-md px-2 py-1 text-[11px] leading-tight overflow-hidden border shadow-sm hover:shadow-md hover:z-30 transition-all {{ $style['bg'] }} {{ $style['border'] }} {{ $style['text'] }}"
                                        style="top: {{ $top }}px; height: {{ $height }}px; z-index: 10"
                                        title="{{ $appointment->customer->name }} · {{ $style['label'] }}"
                                    >
                                        <div class="font-semibold truncate">{{ $appointment->schedule_date->format('H:i') }} · {{ $appointment->customer->name }}</div>
                                        @if($height > 30 && $appointment->procedure)
                                            <div class="truncate opacity-80">{{ $appointment->procedure->name }}</div>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Legenda -->
        <div class="flex flex-wrap gap-4 text-xs text-gray-500 px-1">
            @foreach($statusStyles as $style)
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full border {{ $style['bg'] }} {{ $style['border'] }}"></span>
                    {{ $style['label'] }}
                </div>
            @endforeach
        </div>
    @endif
</div>
