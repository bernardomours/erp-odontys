@php
    // DomPDF renderiza CSS 2.1: nada de flexbox ou grid. Layout em tabelas, mesma base do
    // relatório mensal.
    $money = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');

    $endereco = collect([
        $clinic->street,
        $clinic->number,
        $clinic->neighborhood,
        $clinic->city ? $clinic->city . ($clinic->state ? '/' . $clinic->state : '') : null,
    ])->filter()->implode(' · ');

    $parcelas = $plan->revenue?->installments ?? collect();
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 30px 36px 60px 36px; }

        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e293b; margin: 0; }
        h1, h2 { margin: 0; font-weight: normal; }

        .cabecalho { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .clinica { font-size: 12px; font-weight: bold; color: #0f172a; }
        .clinica-info { font-size: 8.5px; color: #64748b; margin-top: 2px; }
        .titulo { font-size: 20px; font-weight: bold; color: #0f172a; }
        .numero { font-size: 9px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; }

        .secao { margin-bottom: 18px; }
        .secao-titulo {
            font-size: 10.5px; font-weight: bold; color: #0f172a;
            border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 9px;
        }

        .campo-rotulo { font-size: 8px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
        .campo-valor { font-size: 10px; color: #1e293b; margin-top: 1px; }

        table { width: 100%; border-collapse: collapse; }
        .lista th {
            font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.5px;
            color: #64748b; text-align: left; font-weight: normal;
            border-bottom: 1px solid #cbd5e1; padding: 6px 6px;
        }
        .lista td { padding: 7px 6px; border-bottom: 1px solid #f1f5f9; font-size: 9.5px; }
        .num { text-align: right; }
        .cinza { color: #64748b; }
        .dente { font-size: 8.5px; color: #94a3b8; }

        .totais { width: 46%; margin-left: 54%; }
        .totais td { padding: 4px 6px; font-size: 10px; }
        .totais .total-linha td {
            border-top: 1px solid #0f172a; font-size: 13px; font-weight: bold;
            padding-top: 7px;
        }

        .observacao {
            border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px;
            font-size: 9.5px; color: #475569;
        }

        .aviso { font-size: 8.5px; color: #94a3b8; margin-top: 5px; }

        .assinatura { margin-top: 42px; }
        .linha-assinatura { border-top: 1px solid #94a3b8; padding-top: 5px; font-size: 9px; color: #64748b; }

        .rodape {
            position: fixed; bottom: -38px; left: 0; right: 0;
            font-size: 8px; color: #94a3b8;
            border-top: 1px solid #e2e8f0; padding-top: 6px;
        }
    </style>
</head>
<body>

<div class="rodape">
    <table>
        <tr>
            <td>{{ $clinic->name }} · Orçamento nº {{ $plan->number }}</td>
            <td style="text-align: right;">Emitido por {{ $emitidoPor }} em {{ now()->format('d/m/Y \à\s H:i') }}</td>
        </tr>
    </table>
</div>

<div class="cabecalho">
    <table>
        <tr>
            <td>
                <div class="clinica">{{ $clinic->name }}</div>
                @if($clinic->tax_id)
                    <div class="clinica-info">CNPJ {{ $clinic->tax_id }}</div>
                @endif
                @if($endereco)
                    <div class="clinica-info">{{ $endereco }}</div>
                @endif
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <div class="numero">Orçamento nº {{ $plan->number }}</div>
                <div class="titulo">Plano de Tratamento</div>
            </td>
        </tr>
    </table>
</div>

{{-- Paciente --}}
<div class="secao">
    <table>
        <tr>
            <td style="width: 50%;">
                <div class="campo-rotulo">Paciente</div>
                <div class="campo-valor">{{ $customer->name }}</div>
            </td>
            <td style="width: 25%;">
                <div class="campo-rotulo">CPF</div>
                <div class="campo-valor">{{ $customer->cpf_cnpj ?: '—' }}</div>
            </td>
            <td style="width: 25%;">
                <div class="campo-rotulo">Emitido em</div>
                <div class="campo-valor">{{ $plan->created_at->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>
</div>

{{-- Procedimentos --}}
<div class="secao">
    <div class="secao-titulo">Procedimentos propostos</div>

    <table class="lista">
        <thead>
            <tr>
                <th>Procedimento</th>
                <th class="num" style="width: 60px;">Qtd</th>
                <th class="num" style="width: 90px;">Valor un.</th>
                <th class="num" style="width: 90px;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($plan->items as $item)
                <tr>
                    <td>
                        {{ $item->description }}
                        @if($item->toothLabel())
                            <div class="dente">{{ $item->toothLabel() }}</div>
                        @endif
                    </td>
                    <td class="num cinza">{{ \App\Support\Quantity::format((float) $item->quantity) }}</td>
                    <td class="num cinza">{{ $money($item->unit_price) }}</td>
                    <td class="num">{{ $money($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totais">
        <tr>
            <td class="cinza">Soma dos procedimentos</td>
            <td class="num cinza">{{ $money($plan->items_total) }}</td>
        </tr>
        @if($plan->discount_amount > 0)
            <tr>
                <td class="cinza">Desconto</td>
                <td class="num cinza">− {{ $money($plan->discount_amount) }}</td>
            </tr>
        @endif
        <tr class="total-linha">
            <td>Total</td>
            <td class="num">{{ $money($plan->total_amount) }}</td>
        </tr>
    </table>
</div>

{{-- Condições de pagamento: só existem depois de aprovado, quando as parcelas foram geradas. --}}
@if($parcelas->isNotEmpty())
    <div class="secao">
        <div class="secao-titulo">Condições de pagamento — {{ $plan->revenue->payment_plan }}</div>

        <table class="lista">
            <thead>
                <tr>
                    <th style="width: 70px;">Parcela</th>
                    <th>Vencimento</th>
                    <th class="num" style="width: 100px;">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach($parcelas as $parcela)
                    <tr>
                        <td class="cinza">{{ $parcela->number }}/{{ $parcela->total }}</td>
                        <td>{{ \Carbon\Carbon::parse($parcela->due_date)->format('d/m/Y') }}</td>
                        <td class="num">{{ $money($parcela->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

{{-- Validade e observações --}}
<div class="secao">
    <div class="observacao">
        @if($plan->valid_until)
            <strong>Esta proposta é válida até {{ $plan->valid_until->format('d/m/Y') }}.</strong>
            Após essa data, os valores podem ser revistos.
        @else
            Os valores desta proposta podem ser revistos a qualquer momento.
        @endif

        @if($plan->notes)
            <div style="margin-top: 7px;">{{ $plan->notes }}</div>
        @endif
    </div>

    <div class="aviso">
        O plano pode ser ajustado durante o tratamento conforme a evolução clínica do caso.
        Alterações de procedimento serão apresentadas em novo orçamento.
    </div>
</div>

{{-- Aceite --}}
<div class="assinatura">
    <table>
        <tr>
            <td style="width: 48%;">
                <div class="linha-assinatura">
                    {{ $customer->name }}@if($customer->cpf_cnpj) · CPF {{ $customer->cpf_cnpj }}@endif
                </div>
            </td>
            <td style="width: 4%;"></td>
            <td style="width: 48%;">
                <div class="linha-assinatura">
                    {{ $plan->professional?->name ?? $clinic->name }} · Responsável pelo tratamento
                </div>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
