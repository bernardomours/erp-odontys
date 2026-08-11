@props(['data', 'emptyMessage' => 'Sem dados no período.'])

@php
    $palette = ['#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#F43F5E', '#06B6D4', '#84CC16', '#6B7280'];
    $total = $data->sum('value');
    $segments = [];
    $cursor = 0;

    foreach ($data as $i => $item) {
        if ($total <= 0) {
            break;
        }

        $pct = $item['value'] / $total * 100;

        $segments[] = [
            'name' => $item['name'],
            'value' => $item['value'],
            'pct' => $pct,
            'color' => $palette[$i % count($palette)],
            'start' => $cursor,
            'end' => $cursor + $pct,
        ];

        $cursor += $pct;
    }

    $gradient = collect($segments)->map(fn ($s) => "{$s['color']} {$s['start']}% {$s['end']}%")->implode(', ');
@endphp

<div>
    @if($total > 0)
        <div class="flex items-center gap-8">
            <div class="relative w-28 h-28 shrink-0 rounded-full" style="background: conic-gradient({{ $gradient }});">
                <div class="absolute inset-[10px] bg-white rounded-full flex flex-col items-center justify-center">
                    <span class="text-[9px] text-gray-400 uppercase tracking-wider">Total</span>
                    <span class="text-xs font-bold text-gray-900">R$ {{ number_format($total, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="flex-1 space-y-2.5 min-w-0">
                @foreach($segments as $s)
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $s['color'] }}"></span>
                            <span class="text-gray-600 truncate">{{ $s['name'] }}</span>
                        </div>
                        <span class="text-gray-900 font-medium shrink-0 tabular-nums">{{ number_format($s['pct'], 0) }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="flex items-center justify-center h-28 text-sm text-gray-400">
            {{ $emptyMessage }}
        </div>
    @endif
</div>
