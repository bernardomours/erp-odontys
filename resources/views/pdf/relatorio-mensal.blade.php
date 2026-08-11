@php
    // DomPDF renderiza CSS 2.1: nada de flexbox, grid ou conic-gradient. Layout em tabelas,
    // e os gráficos viram barras proporcionais — que num relatório impresso leem melhor que
    // pizza, porque dá pra comparar valor a valor.
    $money = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $resultado = $cards['resultado'] ?? 0;
    $positivo = $resultado >= 0;

    $barras = function ($colecao, string $cor) {
        $total = $colecao->sum('value');

        return $colecao->map(fn ($item) => [
            'name' => $item['name'],
            'value' => $item['value'],
            'pct' => $total > 0 ? $item['value'] / $total * 100 : 0,
            'color' => $cor,
        ]);
    };

    $entradasBarras = $barras($entradasPorCategoria, '#0f766e');
    $saidasBarras = $barras($saidasPorCategoria, '#b91c1c');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 34px 56px 34px; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
        }

        h1, h2, h3 { margin: 0; font-weight: normal; }

        .cabecalho { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
        .clinica { font-size: 9px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; }
        .titulo { font-size: 20px; font-weight: bold; color: #0f172a; margin-top: 3px; }
        .periodo { font-size: 12px; color: #475569; margin-top: 2px; }

        .secao { margin-bottom: 20px; }
        .secao-titulo {
            font-size: 11px; font-weight: bold; color: #0f172a;
            border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 10px;
        }
        .legenda { font-size: 9px; color: #94a3b8; font-weight: normal; }

        .destaque { border: 1px solid #cbd5e1; border-radius: 6px; padding: 14px 16px; }
        .destaque-rotulo { font-size: 9px; color: #64748b; text-transform: uppercase; letter-spacing: 0.8px; }
        .destaque-valor { font-size: 26px; font-weight: bold; margin-top: 4px; }
        .destaque-nota { font-size: 9px; color: #64748b; margin-top: 5px; }

        .card { border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; }
        .card-rotulo { font-size: 8.5px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .card-valor { font-size: 14px; font-weight: bold; margin-top: 3px; }
        .card-nota { font-size: 8px; color: #94a3b8; margin-top: 2px; }

        table { width: 100%; border-collapse: collapse; }
        .grade td { vertical-align: top; }

        .barra-fundo { background: #f1f5f9; height: 9px; border-radius: 4px; }
        .barra { height: 9px; border-radius: 4px; }

        .lista th {
            font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.5px;
            color: #64748b; text-align: left; font-weight: normal;
            border-bottom: 1px solid #cbd5e1; padding: 6px 6px;
        }
        .lista td { padding: 6px 6px; border-bottom: 1px solid #f1f5f9; font-size: 9.5px; }
        .num { text-align: right; }
        .verde { color: #0f766e; }
        .vermelho { color: #b91c1c; }
        .cinza { color: #64748b; }

        .vazio { color: #94a3b8; font-size: 9.5px; padding: 10px 0; }

        .rodape {
            position: fixed; bottom: -34px; left: 0; right: 0;
            font-size: 8px; color: #94a3b8;
            border-top: 1px solid #e2e8f0; padding-top: 6px;
        }
    </style>
</head>
<body>

<div class="rodape">
    <table>
        <tr>
            <td>{{ $clinic->name }} · Relatório de {{ $report->label() }}</td>
            <td style="text-align: right;">Emitido por {{ $emitidoPor }} em {{ now()->format('d/m/Y \à\s H:i') }}</td>
        </tr>
    </table>
</div>

<div class="cabecalho">
    <table>
        <tr>
            <td>
                <div class="clinica">{{ $clinic->name }}</div>
                <div class="titulo">Relatório Financeiro</div>
                <div class="periodo">{{ ucfirst($report->label()) }}</div>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <div style="font-size: 9px; color: #64748b;">
                    Período<br>
                    <span style="color: #1e293b;">
                        {{ \Carbon\Carbon::parse($report->bounds()[0])->format('d/m/Y') }}
                        a
                        {{ \Carbon\Carbon::parse($report->bounds()[1])->format('d/m/Y') }}
                    </span>
                </div>
            </td>
        </tr>
    </table>
</div>

@if($cards)
    {{-- Resultado: o número que responde "o mês fechou bem?" --}}
    <div class="secao">
        <table class="grade">
            <tr>
                <td style="width: 42%; padding-right: 10px;">
                    <div class="destaque">
                        <div class="destaque-rotulo">Resultado do mês</div>
                        <div class="destaque-valor {{ $positivo ? 'verde' : 'vermelho' }}">
                            {{ $positivo ? '' : '−' }}{{ $money(abs($resultado)) }}
                        </div>
                        <div class="destaque-nota">
                            {{ $positivo ? 'Entrou mais do que saiu no período.' : 'Saiu mais do que entrou no período.' }}
                        </div>
                    </div>
                </td>
                <td style="width: 29%; padding-right: 10px;">
                    <div class="card">
                        <div class="card-rotulo">Entradas</div>
                        <div class="card-valor verde">{{ $money($cards['entradas']) }}</div>
                        <div class="card-nota">Recebido no mês</div>
                    </div>
                </td>
                <td style="width: 29%;">
                    <div class="card">
                        <div class="card-rotulo">Saídas</div>
                        <div class="card-valor vermelho">{{ $money($cards['saidas']) }}</div>
                        <div class="card-nota">Pago no mês</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Em aberto: não é do mês, é saldo acumulado — a nota deixa isso explícito. --}}
    <div class="secao">
        <div class="secao-titulo">
            Em aberto
            <span class="legenda">— saldo acumulado, independente do mês selecionado</span>
        </div>
        <table class="grade">
            <tr>
                <td style="width: 50%; padding-right: 10px;">
                    <div class="card">
                        <div class="card-rotulo">Total a receber</div>
                        <div class="card-valor verde">{{ $money($cards['a_receber']) }}</div>
                        <div class="card-nota">Entradas ainda não recebidas</div>
                    </div>
                </td>
                <td style="width: 50%;">
                    <div class="card">
                        <div class="card-rotulo">Total a pagar</div>
                        <div class="card-valor vermelho">{{ $money($cards['a_pagar']) }}</div>
                        <div class="card-nota">Contas ainda não pagas</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Categorias em barras: dá pra comparar as fatias sem precisar de legenda. --}}
    <div class="secao">
        <table class="grade">
            <tr>
                <td style="width: 50%; padding-right: 14px;">
                    <div class="secao-titulo">Entradas por categoria</div>
                    @forelse($entradasBarras as $item)
                        <div style="margin-bottom: 9px;">
                            <table>
                                <tr>
                                    <td style="font-size: 9.5px;">{{ $item['name'] }}</td>
                                    <td class="num" style="font-size: 9.5px;">
                                        {{ $money($item['value']) }}
                                        <span class="cinza">({{ number_format($item['pct'], 0) }}%)</span>
                                    </td>
                                </tr>
                            </table>
                            <div class="barra-fundo" style="margin-top: 3px;">
                                <div class="barra" style="width: {{ max($item['pct'], 1) }}%; background: {{ $item['color'] }};"></div>
                            </div>
                        </div>
                    @empty
                        <div class="vazio">Nenhuma entrada recebida no período.</div>
                    @endforelse
                </td>
                <td style="width: 50%;">
                    <div class="secao-titulo">Saídas por categoria</div>
                    @forelse($saidasBarras as $item)
                        <div style="margin-bottom: 9px;">
                            <table>
                                <tr>
                                    <td style="font-size: 9.5px;">{{ $item['name'] }}</td>
                                    <td class="num" style="font-size: 9.5px;">
                                        {{ $money($item['value']) }}
                                        <span class="cinza">({{ number_format($item['pct'], 0) }}%)</span>
                                    </td>
                                </tr>
                            </table>
                            <div class="barra-fundo" style="margin-top: 3px;">
                                <div class="barra" style="width: {{ max($item['pct'], 1) }}%; background: {{ $item['color'] }};"></div>
                            </div>
                        </div>
                    @empty
                        <div class="vazio">Nenhuma saída paga no período.</div>
                    @endforelse
                </td>
            </tr>
        </table>
    </div>
@endif

@if($atendimentos)
    <div class="secao">
        <div class="secao-titulo">Atendimentos no período</div>
        <table class="grade">
            <tr>
                <td style="width: 33.3%; padding-right: 10px;">
                    <div class="card">
                        <div class="card-rotulo">Agendados</div>
                        <div class="card-valor">{{ $atendimentos['total'] }}</div>
                        <div class="card-nota">Exceto cancelados</div>
                    </div>
                </td>
                <td style="width: 33.3%; padding-right: 10px;">
                    <div class="card">
                        <div class="card-rotulo">Concluídos</div>
                        <div class="card-valor verde">{{ $atendimentos['concluidos'] }}</div>
                        <div class="card-nota">Atendimentos realizados</div>
                    </div>
                </td>
                <td style="width: 33.3%;">
                    <div class="card">
                        <div class="card-rotulo">Cancelados</div>
                        <div class="card-valor cinza">{{ $atendimentos['cancelados'] }}</div>
                        <div class="card-nota">Desmarcados no período</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
@endif

@if($cards)
    <div class="secao">
        <div class="secao-titulo">
            Movimentações
            <span class="legenda">— parcelas que vencem no período, pagas ou não</span>
        </div>

        @if($movimentacoes->isEmpty())
            <div class="vazio">Nenhuma movimentação registrada neste período.</div>
        @else
            <table class="lista">
                <thead>
                    <tr>
                        <th style="width: 14%;">Vencimento</th>
                        <th style="width: 40%;">Descrição</th>
                        <th style="width: 9%;">Parcela</th>
                        <th style="width: 12%;">Tipo</th>
                        <th style="width: 12%;">Situação</th>
                        <th style="width: 13%;" class="num">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($movimentacoes as $item)
                        <tr>
                            <td class="cinza">{{ $item->date->format('d/m/Y') }}</td>
                            <td>{{ $item->description }}</td>
                            <td class="cinza">{{ $item->installment ?? '—' }}</td>
                            <td class="{{ $item->type === 'entrada' ? 'verde' : 'vermelho' }}">
                                {{ $item->type === 'entrada' ? 'Entrada' : 'Saída' }}
                            </td>
                            <td class="{{ $item->status === 'overdue' ? 'vermelho' : 'cinza' }}">
                                {{ match($item->status) {
                                    'paid' => 'Paga',
                                    'overdue' => 'Vencida',
                                    default => 'A vencer',
                                } }}
                            </td>
                            <td class="num {{ $item->type === 'entrada' ? 'verde' : 'vermelho' }}">
                                {{ $item->type === 'entrada' ? '+' : '−' }} {{ $money($item->amount) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endif

</body>
</html>
