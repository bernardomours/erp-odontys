@props([
    'number',
    'statuses' => [],
    'selected' => null,
    'flip' => false,
])

@php
    use App\Support\Dentition;

    // Vermelho = a tratar, azul = tratado: convenção odontológica corrente no Brasil.
    $fill = ['planned' => '#ef4444', 'done' => '#3b82f6', 'healthy' => '#ffffff'];

    $statusOf = fn (string $surface) => $statuses["{$number}:{$surface}"] ?? null;
    $faceFill = fn (string $surface) => $fill[$statusOf($surface) ?? ''] ?? '#ffffff';
    $isSelected = fn (string $surface) => $selected === "{$number}:{$surface}";

    // A silhueta resume o dente: fica vermelha se qualquer face estiver pendente, azul se só
    // houver tratamento concluído. Serve pra bater o olho na arcada e achar o que falta.
    $marcados = array_filter(array_map($statusOf, Dentition::SURFACES));
    $silhueta = match (true) {
        in_array('planned', $marcados, true) => '#ef4444',
        in_array('done', $marcados, true) => '#3b82f6',
        default => '#94a3b8',
    };

    /*
     * Silhuetas em viewBox 28x44, sempre com a coroa embaixo e a raiz pra cima (arcada
     * superior). Na inferior o grupo é espelhado no eixo Y, que é como a carta odontológica
     * é lida: as coroas das duas arcadas se encontram no meio.
     *
     * Anteriores e pré-molares são um contorno contínuo (coroa e raiz no mesmo traço, com o
     * estreitamento do colo no meio); o molar é a coroa mais as raízes divergentes.
     */
    $shapes = [
        'incisor' => [
            'M10.2,39.5 C9.4,36 9.2,30.5 10,26.5 C10.4,24.5 10.8,22.5 11.2,20.5 C11.8,15 12.6,8.5 13.4,4.2 C13.7,2.6 14.3,2.6 14.6,4.2 C15.4,8.5 16.2,15 16.8,20.5 C17.2,22.5 17.6,24.5 18,26.5 C18.8,30.5 18.6,36 17.8,39.5 C16.6,41.2 11.4,41.2 10.2,39.5 Z',
        ],
        'canine' => [
            'M9.5,37.5 C8.7,34 8.6,28.5 9.5,24.5 C9.9,22.5 10.3,20.5 10.7,18.5 C11.3,13 12.2,6.5 13.2,2.8 C13.5,1.4 14.5,1.4 14.8,2.8 C15.8,6.5 16.7,13 17.3,18.5 C17.7,20.5 18.1,22.5 18.5,24.5 C19.4,28.5 19.3,34 18.5,37.5 C17.8,39.8 15.6,41.8 14,42.2 C12.4,41.8 10.2,39.8 9.5,37.5 Z',
        ],
        'premolar' => [
            'M8,37 C7.2,33 7.2,27 8.4,23.5 C8.9,21.5 9.4,19.5 9.9,17.5 C10.5,12.5 11.6,6.5 12.7,3.2 C13.1,1.8 14.9,1.8 15.3,3.2 C16.4,6.5 17.5,12.5 18.1,17.5 C18.6,19.5 19.1,21.5 19.6,23.5 C20.8,27 20.8,33 20,37 C19,39.4 16.6,40.6 14,39.6 C11.4,40.6 9,39.4 8,37 Z',
        ],
        'molar' => [
            'M4.5,24 C4.5,21.8 6.5,20.8 8.5,20.8 L19.5,20.8 C21.5,20.8 23.5,21.8 23.5,24 C24.2,28 24.2,33.5 23,36.8 C21.5,39.4 17.8,40.8 14,40.8 C10.2,40.8 6.5,39.4 5,36.8 C3.8,33.5 3.8,28 4.5,24 Z',
            'M8.6,21 C7.6,17 6,10.5 5.4,5.5 C5.2,3.4 6.8,3 7.4,5.2 C8.6,10 10,16.5 10.8,21 Z',
            'M12.8,21 C12.8,16 13.2,9 13.6,4.4 C13.8,2.8 14.2,2.8 14.4,4.4 C14.8,9 15.2,16 15.2,21 Z',
            'M17.2,21 C18,16.5 19.4,10 20.6,5.2 C21.2,3 22.8,3.4 22.6,5.5 C22,10.5 20.4,17 19.4,21 Z',
        ],
    ];

    $paths = $shapes[Dentition::toothType($number)];

    // As cinco regiões cobrem exatamente o quadrado 40x40, sem sobra: quatro trapézios em
    // volta e a face de mastigação no centro. A geometria é a mesma pra todo dente — muda só
    // o nome dessa face central (incisal/oclusal), em Dentition::surfaceLabel().
    $regions = [
        ['d' => 'M0,0 L40,0 L28,12 L12,12 Z', 'surface' => $flip ? 'lingual' : 'vestibular'],
        ['d' => 'M0,40 L12,28 L28,28 L40,40 Z', 'surface' => $flip ? 'vestibular' : 'lingual'],
        ['d' => 'M0,0 L12,12 L12,28 L0,40 Z', 'surface' => 'distal'],
        ['d' => 'M40,0 L40,40 L28,28 L28,12 Z', 'surface' => 'mesial'],
        ['d' => 'M12,12 L28,12 L28,28 L12,28 Z', 'surface' => 'oclusal'],
    ];

    // e() no $number: hoje ele vem sempre de Dentition (lista fechada), mas isto sai por
    // {!! !!} e o componente é reutilizável — um dia alguém passa um valor de fora e vira
    // XSS dentro do prontuário. Escapar custa nada.
    $numeroHtml = '<span class="text-[10px] font-medium tabular-nums transition-colors ' . ($marcados ? 'text-gray-700' : 'text-gray-400') . ' group-hover:text-gray-900">' . e($number) . '</span>';

    $silhuetaHtml = '<svg viewBox="0 0 28 44" class="w-[26px] h-[38px] shrink-0">'
        . '<g' . ($flip ? ' transform="translate(0,44) scale(1,-1)"' : '') . '>'
        . collect($paths)->map(fn ($d) => '<path d="' . $d . '" fill="none" stroke="' . $silhueta . '" stroke-width="1.3" stroke-linejoin="round" stroke-linecap="round" />')->implode('')
        . '</g></svg>';
@endphp

<div class="flex flex-col items-center gap-1 group">
    @if($flip)
        {{-- Arcada inferior: faces em cima, silhueta embaixo, número por último. --}}
        <svg viewBox="0 0 40 40" class="w-6 h-6 shrink-0">
            @foreach($regions as $region)
                <path
                    d="{{ $region['d'] }}"
                    fill="{{ $faceFill($region['surface']) }}"
                    stroke="{{ $isSelected($region['surface']) ? '#0f172a' : '#cbd5e1' }}"
                    stroke-width="{{ $isSelected($region['surface']) ? 3 : 1 }}"
                    wire:click="selecionar('{{ $number }}', '{{ $region['surface'] }}')"
                    class="cursor-pointer hover:brightness-95 transition-[filter]"
                ><title>{{ $number }} · {{ Dentition::surfaceLabel($region['surface'], $number) }}</title></path>
            @endforeach
        </svg>

        {!! $silhuetaHtml !!}
        {!! $numeroHtml !!}
    @else
        {{-- Arcada superior: número, silhueta, faces. --}}
        {!! $numeroHtml !!}
        {!! $silhuetaHtml !!}

        <svg viewBox="0 0 40 40" class="w-6 h-6 shrink-0">
            @foreach($regions as $region)
                <path
                    d="{{ $region['d'] }}"
                    fill="{{ $faceFill($region['surface']) }}"
                    stroke="{{ $isSelected($region['surface']) ? '#0f172a' : '#cbd5e1' }}"
                    stroke-width="{{ $isSelected($region['surface']) ? 3 : 1 }}"
                    wire:click="selecionar('{{ $number }}', '{{ $region['surface'] }}')"
                    class="cursor-pointer hover:brightness-95 transition-[filter]"
                ><title>{{ $number }} · {{ Dentition::surfaceLabel($region['surface'], $number) }}</title></path>
            @endforeach
        </svg>
    @endif
</div>
