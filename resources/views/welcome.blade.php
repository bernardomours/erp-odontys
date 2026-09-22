<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Odontys — Sistema de gestão para clínicas odontológicas</title>
    <meta name="description" content="Agenda, prontuário com odontograma e financeiro com parcelamento numa plataforma só. Feito para clínicas odontológicas.">

    <link rel="icon" href="{{ asset('images/favicon.png') }}" type="image/png">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|playfair-display:400i,600,600i,700" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        .serif { font-family: 'Playfair Display', Georgia, serif; }

        .rule { border-color: #e2e8f0; }

        .eyebrow {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .tab {
            color: #64748b;
            border-bottom: 2px solid transparent;
            transition: color .2s, border-color .2s;
        }
        .tab:hover { color: #0f172a; }
        .tab[aria-selected="true"] { color: #0f172a; border-bottom-color: #0f172a; }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        .reveal { opacity: 0; transform: translateY(10px); transition: opacity .5s ease-out, transform .5s ease-out; }
        .reveal.is-visible { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1; transform: none; transition: none; }
            html { scroll-behavior: auto; }
        }
    </style>
</head>
<body class="bg-white text-slate-600 font-sans antialiased overflow-x-hidden">

@if (session('success'))
    <div id="toast" class="fixed top-5 right-5 z-[9999] flex items-start gap-3 max-w-sm p-4 bg-white border border-slate-900 transition-all duration-500" role="status">
        <div class="mt-0.5 shrink-0 w-5 h-5 text-emerald-600">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5Zm3.707 8.207-4 4a1 1 0 0 1-1.414 0l-2-2a1 1 0 0 1 1.414-1.414L9 10.586l3.293-3.293a1 1 0 0 1 1.414 1.414Z"/></svg>
        </div>
        <p class="text-sm text-slate-700">{{ session('success') }}</p>
        <button type="button" onclick="this.parentElement.remove()" class="ms-auto -mt-1 -me-1 p-1 text-slate-300 hover:text-slate-600 transition-colors" aria-label="Fechar">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <script>
        setTimeout(() => {
            const t = document.getElementById('toast');
            if (t) { t.style.opacity = '0'; t.style.transform = 'translateX(1rem)'; setTimeout(() => t.remove(), 500); }
        }, 6000);
    </script>
@endif

<header id="navbar" class="fixed top-0 inset-x-0 z-50 bg-white border-b border-transparent transition-colors duration-300">
    <div class="mx-auto max-w-[1180px] px-6 lg:px-10 h-[72px] flex items-center justify-between gap-6">
        <a href="#topo" class="flex items-center shrink-0" aria-label="Odontys, início">
            <img src="{{ asset('images/topbar_icon.webp') }}" alt="Odontys" class="h-12 w-auto object-contain mix-blend-multiply">
        </a>

        <nav class="hidden md:flex items-center gap-9 text-[13px] tracking-wide text-slate-500">
            @foreach ([
                'produto' => 'Produto',
                'como-funciona' => 'Como funciona',
                'financeiro' => 'Financeiro',
                'planos' => 'Planos',
            ] as $id => $label)
                <a href="#{{ $id }}" class="hover:text-slate-900 transition-colors">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 sm:gap-6 text-[13px]">
            @auth
                <a href="{{ route('dashboard') }}" class="px-5 py-2.5 bg-slate-900 text-white font-medium hover:bg-slate-700 transition-colors">
                    Ir para o sistema
                </a>
            @else
                <a href="{{ route('login') }}" class="text-slate-500 hover:text-slate-900 transition-colors">Entrar</a>
                <button onclick="openModal()" class="px-5 py-2.5 bg-slate-900 text-white font-medium hover:bg-slate-700 transition-colors">
                    Falar com a gente
                </button>
            @endauth
        </div>
    </div>
</header>

<main id="topo">

    <section class="pt-[136px] pb-20 sm:pt-[176px] sm:pb-28">
        <div class="mx-auto max-w-[1180px] px-6 lg:px-10">

            <p class="eyebrow mb-8">Sistema de gestão odontológica</p>

            <h1 class="text-[2.6rem] sm:text-6xl lg:text-[4.25rem] font-semibold text-slate-900 tracking-[-0.03em] leading-[1.04] max-w-4xl">
                A clínica inteira em um sistema só —
                <span class="serif italic font-normal">da cadeira ao caixa.</span>
            </h1>

            <hr class="rule mt-14 mb-10">

            <div class="grid lg:grid-cols-12 gap-10 lg:gap-16 items-start">
                <p class="lg:col-span-7 text-[17px] sm:text-lg text-slate-600 leading-[1.75]">
                    Agenda, prontuário e financeiro que conversam entre si. Ao concluir um atendimento,
                    o faturamento e as parcelas são lançados na hora — sem planilha paralela, sem
                    digitar a mesma informação duas vezes.
                </p>

                <div class="lg:col-span-5">
                    <div class="flex flex-col sm:flex-row gap-3">
                        <button onclick="openModal()" class="inline-flex items-center justify-center px-7 py-3.5 bg-slate-900 text-white text-[15px] font-medium hover:bg-slate-700 transition-colors">
                            Agendar uma demonstração
                        </button>
                        <a href="#produto" class="inline-flex items-center justify-center px-7 py-3.5 border border-slate-300 text-slate-700 text-[15px] font-medium hover:border-slate-900 hover:text-slate-900 transition-colors">
                            Ver o sistema por dentro
                        </a>
                    </div>

                    <p class="mt-5 text-[13px] text-slate-400">
                        Implantação com treinamento incluída · Sem fidelidade
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section id="produto" class="pb-24 sm:pb-32 scroll-mt-24">
        <div class="mx-auto max-w-[1180px] px-6 lg:px-10">

            <div class="flex items-center gap-8 border-b rule overflow-x-auto no-scrollbar" role="tablist" aria-label="Telas do sistema">
                @foreach ([
                    ['Dashboard', 'Resultado do mês, categorias e movimentações'],
                    ['Agenda', 'Semana por profissional, com bloqueio de conflito'],
                    ['Entradas', 'Parcelas a receber, por vencimento'],
                    ['Saídas', 'Contas a pagar, com vencidas em destaque'],
                ] as $i => [$nome, $desc])
                    <button
                        onclick="goToSlide({{ $i }})"
                        role="tab"
                        data-tab="{{ $i }}"
                        aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                        class="tab shrink-0 pb-3.5 -mb-px text-sm font-medium"
                    >{{ $nome }}</button>
                @endforeach
            </div>

            <div class="mt-8 border rule">
                <div id="carousel" class="relative aspect-[16/10] sm:aspect-[16/9] bg-slate-50 overflow-hidden">
                    <div id="track" class="flex h-full transition-transform duration-500 ease-out">
                        @foreach ([
                            ['page-dashboard.png', 'Dashboard financeiro do Odontys'],
                            ['page-agendamentos.png', 'Agenda semanal por profissional'],
                            ['page-entradas.png', 'Contas a receber por vencimento'],
                            ['page-saidas.png', 'Contas a pagar com vencidas em destaque'],
                        ] as $i => [$arquivo, $alt])
                            <img src="{{ asset('images/' . $arquivo) }}" alt="{{ $alt }}"
                                 loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                                 class="w-full h-full shrink-0 object-cover object-top">
                        @endforeach
                    </div>

                    <button onclick="prevSlide()" aria-label="Tela anterior"
                            class="absolute left-4 top-1/2 -translate-y-1/2 w-9 h-9 grid place-items-center bg-white text-slate-700 border rule opacity-0 focus:opacity-100 hover:border-slate-900 transition-opacity duration-200" data-nav>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button onclick="nextSlide()" aria-label="Próxima tela"
                            class="absolute right-4 top-1/2 -translate-y-1/2 w-9 h-9 grid place-items-center bg-white text-slate-700 border rule opacity-0 focus:opacity-100 hover:border-slate-900 transition-opacity duration-200" data-nav>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            <p id="tab-caption" class="mt-4 text-[13px] text-slate-400">Resultado do mês, categorias e movimentações</p>
        </div>
    </section>

    <section id="como-funciona" class="py-24 sm:py-32 border-t rule scroll-mt-20">
        <div class="mx-auto max-w-[1180px] px-6 lg:px-10">

            <div class="grid lg:grid-cols-12 gap-10 lg:gap-16 mb-16 reveal">
                <p class="eyebrow lg:col-span-3 lg:pt-2">Fluxo</p>
                <div class="lg:col-span-9 max-w-2xl">
                    <h2 class="text-3xl sm:text-[2.6rem] font-semibold text-slate-900 tracking-[-0.025em] leading-[1.12] mb-5">
                        Um atendimento, do começo ao fim
                    </h2>
                    <p class="text-[17px] text-slate-600 leading-[1.75]">
                        Cada etapa alimenta a seguinte. O que foi feito na cadeira vira registro clínico
                        e lançamento financeiro sem retrabalho.
                    </p>
                </div>
            </div>

            <ol class="grid sm:grid-cols-3 border-t rule">
                @foreach ([
                    ['01', 'Agenda', 'A grade da semana mostra a agenda de cada profissional. Ao marcar, o sistema recusa horário que se sobrepõe a outro atendimento — o conflito é barrado antes de virar problema.'],
                    ['02', 'Atendimento', 'No prontuário, o odontograma registra face a face do dente o que precisa ser tratado e o que já foi. Cada mudança fica no histórico, com autor e data.'],
                    ['03', 'Faturamento', 'Ao concluir, "Faturar e Finalizar" gera a entrada e as parcelas na mesma ação, e marca o atendimento como realizado.'],
                ] as $i => $etapa)
                    <li class="reveal pt-8 pb-2 sm:pr-10 {{ $i > 0 ? 'sm:pl-10 sm:border-l rule border-t sm:border-t-0' : '' }}">
                        <span class="serif text-2xl text-slate-300 leading-none tabular-nums">{{ $etapa[0] }}</span>
                        <h3 class="mt-5 mb-3 text-lg font-semibold text-slate-900">{{ $etapa[1] }}</h3>
                        <p class="text-slate-600 leading-[1.75] text-[15px]">{{ $etapa[2] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="funcionalidades" class="py-24 sm:py-32 border-t rule scroll-mt-20">
        <div class="mx-auto max-w-[1180px] px-6 lg:px-10">

            <div class="grid lg:grid-cols-12 gap-10 lg:gap-16 mb-16 reveal">
                <p class="eyebrow lg:col-span-3 lg:pt-2">Módulos</p>
                <div class="lg:col-span-9 max-w-2xl">
                    <h2 class="text-3xl sm:text-[2.6rem] font-semibold text-slate-900 tracking-[-0.025em] leading-[1.12] mb-5">
                        O que está dentro
                    </h2>
                    <p class="text-[17px] text-slate-600 leading-[1.75]">
                        Módulos liberados conforme o seu contrato. Você paga pelo que usa e ativa o
                        resto quando fizer sentido.
                    </p>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-x-16 border-t rule">
                @foreach ([
                    ['Prontuário e odontograma', 'Registro por face do dente na notação FDI, arcada permanente e decídua. Vermelho para tratar, azul para tratado — e todo o histórico de cada face preservado.'],
                    ['Agenda por profissional', 'Grade semanal com duração vinda do procedimento, indicador de horário atual e bloqueio automático de conflito.'],
                    ['Contas a receber', 'Parcelas com vencimento próprio. Sinal de entrada opcional, e a divisão fecha no centavo com o valor do tratamento.'],
                    ['Contas a pagar', 'Organizadas por vencimento, com as vencidas em destaque. Vencimento, pagamento e lançamento são datas distintas — e a tela deixa claro qual é qual.'],
                    ['Estoque e compras', 'Registrar a compra soma no estoque e lança a saída financeira numa ação só. Alerta de estoque mínimo por produto.'],
                    ['Relatório em PDF', 'O fechamento do mês em uma página: resultado, categorias e movimentações — pronto para imprimir ou enviar ao contador.'],
                ] as $i => [$titulo, $desc])
                    <div class="reveal flex gap-6 py-8 border-b rule">
                        <span class="shrink-0 w-6 pt-1 text-[12px] tabular-nums text-slate-300">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 mb-2">{{ $titulo }}</h3>
                            <p class="text-slate-600 leading-[1.75] text-[15px]">{{ $desc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="financeiro" class="py-24 sm:py-32 bg-[#0f172a] text-white scroll-mt-20">
        <div class="mx-auto max-w-[1180px] px-6 lg:px-10">
            <div class="grid lg:grid-cols-2 gap-16 lg:gap-24 items-start">
                <div class="reveal">
                    <p class="eyebrow mb-8 !text-slate-500">Financeiro</p>

                    <h2 class="text-3xl sm:text-[2.6rem] font-semibold tracking-[-0.025em] leading-[1.12] mb-6">
                        Parcelamento que fecha
                        <span class="serif italic font-normal">até o último centavo</span>
                    </h2>

                    <p class="text-[17px] text-slate-400 leading-[1.75] mb-12">
                        Um tratamento de R$ 1.200 em 12x entra como R$ 100 por mês no seu caixa — não
                        R$ 1.200 de uma vez. Cada parcela tem vencimento e baixa própria, então o
                        fluxo de caixa mostra o que realmente entrou.
                    </p>

                    <dl class="border-t border-white/10">
                        @foreach ([
                            ['Sinal + parcelas', 'A entrada vira a primeira parcela e o saldo se divide no restante. Sem sinal, é parcelamento simples.'],
                            ['Divisão exata', 'R$ 100 em 3x são 33,33 + 33,33 + 33,34. A sobra de centavos fecha na última parcela, então a soma bate com o total.'],
                            ['Vencimento sem surpresa', 'Uma parcela que vence dia 31 cai no último dia de fevereiro — não pula para março.'],
                        ] as [$t, $d])
                            <div class="py-6 border-b border-white/10">
                                <dt class="font-semibold text-white mb-1.5">{{ $t }}</dt>
                                <dd class="text-slate-400 leading-[1.75] text-[15px]">{{ $d }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="reveal lg:mt-2">
                    <div class="border border-white/15 p-7 sm:p-8">
                        <div class="flex items-baseline justify-between gap-4 pb-6 border-b border-white/10">
                            <div>
                                <p class="text-sm text-slate-500">Clareamento + restauração</p>
                                <p class="text-[1.75rem] font-semibold text-white tabular-nums mt-1.5">R$ 3.000,00</p>
                            </div>
                            <span class="shrink-0 text-[11px] tracking-wide text-slate-400 border border-white/15 px-2.5 py-1">Sinal + 4x</span>
                        </div>

                        <div class="pt-2">
                            @foreach ([
                                ['1/5', 'R$ 600,00', '10/03', true],
                                ['2/5', 'R$ 600,00', '10/04', true],
                                ['3/5', 'R$ 600,00', '10/05', false],
                                ['4/5', 'R$ 600,00', '10/06', false],
                                ['5/5', 'R$ 600,00', '10/07', false],
                            ] as [$n, $valor, $venc, $pago])
                                <div class="flex items-center gap-3 text-sm py-3 border-b border-white/[0.06]">
                                    <span class="w-9 shrink-0 text-xs text-slate-500 tabular-nums">{{ $n }}</span>
                                    <span class="text-white tabular-nums">{{ $valor }}</span>
                                    <span class="flex-1"></span>
                                    <span class="text-slate-500 tabular-nums text-xs">{{ $venc }}</span>
                                    @if ($pago)
                                        <span class="w-16 text-right text-xs font-medium text-emerald-400">Recebida</span>
                                    @else
                                        <span class="w-16 text-right text-xs text-slate-500">Em aberto</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-7">
                            <div class="h-px bg-white/10">
                                <div class="h-px w-2/5 bg-emerald-400"></div>
                            </div>
                            <div class="flex justify-between mt-3 text-xs tabular-nums">
                                <span class="text-emerald-400">R$ 1.200,00 quitado</span>
                                <span class="text-slate-500">R$ 1.800,00 em aberto</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="planos" class="py-24 sm:py-32 scroll-mt-20">
        <div class="mx-auto max-w-[1180px] px-6 lg:px-10">

            <div class="grid lg:grid-cols-12 gap-10 lg:gap-16 mb-16 reveal">
                <p class="eyebrow lg:col-span-3 lg:pt-2">Planos</p>
                <div class="lg:col-span-9 max-w-2xl">
                    <h2 class="text-3xl sm:text-[2.6rem] font-semibold text-slate-900 tracking-[-0.025em] leading-[1.12] mb-5">
                        Escolha os módulos que usa
                    </h2>
                    <p class="text-[17px] text-slate-600 leading-[1.75]">
                        Sem pacote inflado. Se a sua clínica só precisa de agenda e prontuário, você paga
                        só por isso.
                    </p>
                </div>
            </div>

            <div class="grid md:grid-cols-3 border-t rule">
                @foreach ([
                    [
                        'nome' => 'Financeiro',
                        'resumo' => 'Caixa, contas e estoque',
                        'mensal' => '90,00',
                        'anual' => '75,00',
                        'itens' => ['Contas a pagar e a receber', 'Parcelamento completo', 'Estoque e compras', 'Relatório mensal em PDF'],
                        'destaque' => false,
                    ],
                    [
                        'nome' => 'Clínico',
                        'resumo' => 'Agenda e prontuário',
                        'mensal' => '70,00',
                        'anual' => '58,00',
                        'itens' => ['Agenda por profissional', 'Prontuário do paciente', 'Odontograma por face', 'Cadastro de procedimentos'],
                        'destaque' => false,
                    ],
                    [
                        'nome' => 'Profissional',
                        'resumo' => 'Tudo integrado',
                        'mensal' => '167,00',
                        'anual' => '133,66',
                        'itens' => ['Todos os módulos', 'Faturar direto da agenda', 'Dashboard consolidado', 'Suporte prioritário'],
                        'destaque' => true,
                    ],
                ] as $i => $plano)
                    <div class="reveal flex flex-col pt-9 pb-8 md:px-9 first:md:pl-0 last:md:pr-0
                        {{ $i > 0 ? 'md:border-l rule border-t md:border-t-0' : '' }}
                        {{ $plano['destaque'] ? 'border-t-2 !border-t-slate-900' : '' }}">

                        <div class="flex items-baseline justify-between gap-2">
                            <h3 class="text-lg font-semibold text-slate-900">{{ $plano['nome'] }}</h3>
                            @if ($plano['destaque'])
                                <span class="eyebrow !text-slate-900">Completo</span>
                            @endif
                        </div>
                        <p class="text-sm mt-1 text-slate-500">{{ $plano['resumo'] }}</p>

                        <div class="mt-8 mb-1.5 flex items-baseline gap-1.5">
                            <span class="text-sm text-slate-400">R$</span>
                            <span class="text-[2.25rem] font-semibold tabular-nums text-slate-900 tracking-[-0.02em]">{{ $plano['mensal'] }}</span>
                            <span class="text-sm text-slate-500">/mês</span>
                        </div>
                        <p class="text-[13px] text-slate-500">
                            No anual, R$ {{ $plano['anual'] }}/mês
                        </p>

                        <ul class="mt-9 space-y-3.5 text-[15px] flex-1 border-t rule pt-7">
                            @foreach ($plano['itens'] as $item)
                                <li class="flex items-start gap-3 text-slate-600">
                                    <span class="mt-[0.6rem] w-3 h-px bg-slate-300 shrink-0" aria-hidden="true"></span>
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>

                        <button onclick="openModal('{{ $plano['nome'] }}')"
                            class="mt-10 w-full py-3.5 text-[15px] font-medium transition-colors
                            {{ $plano['destaque']
                                ? 'bg-slate-900 text-white hover:bg-slate-700'
                                : 'border border-slate-300 text-slate-700 hover:border-slate-900 hover:text-slate-900' }}">
                            Quero este
                        </button>
                    </div>
                @endforeach
            </div>

            <p class="mt-12 text-[13px] text-slate-400">
                Implantação: taxa única de R$ 250,00, com treinamento da equipe e configuração da clínica.
            </p>
        </div>
    </section>

    <section class="border-t rule">
        <div class="mx-auto max-w-[1180px] px-6 lg:px-10 py-24 sm:py-28">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-10 reveal">
                <div class="max-w-2xl">
                    <h2 class="text-[1.75rem] sm:text-[2.25rem] font-semibold text-slate-900 tracking-[-0.025em] leading-[1.15] mb-4">
                        Quer ver funcionando com os dados da sua clínica?
                    </h2>
                    <p class="text-[17px] text-slate-600 leading-[1.75]">
                        Marcamos uma conversa de 30 minutos, mostramos o sistema por dentro e você
                        decide sem compromisso.
                    </p>
                </div>
                <button onclick="openModal()" class="shrink-0 inline-flex items-center justify-center px-8 py-4 bg-slate-900 text-white text-[15px] font-medium hover:bg-slate-700 transition-colors">
                    Agendar demonstração
                </button>
            </div>
        </div>
    </section>
</main>

<footer class="border-t rule">
    <div class="mx-auto max-w-[1180px] px-6 lg:px-10 py-14">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-8">
            <div>
                <img src="{{ asset('images/topbar_icon.png') }}" alt="Odontys" class="h-8 w-auto object-contain mix-blend-multiply mb-4">
                <p class="text-sm text-slate-500">Gestão para clínicas odontológicas.</p>
            </div>

            <nav class="flex flex-wrap gap-x-8 gap-y-2 text-sm text-slate-500">
                <a href="#produto" class="hover:text-slate-900 transition-colors">Produto</a>
                <a href="#como-funciona" class="hover:text-slate-900 transition-colors">Como funciona</a>
                <a href="#planos" class="hover:text-slate-900 transition-colors">Planos</a>
                <a href="{{ route('login') }}" class="hover:text-slate-900 transition-colors">Entrar</a>
            </nav>
        </div>

        <div class="mt-12 pt-6 border-t rule text-xs text-slate-400">
            &copy; {{ date('Y') }} Odontys. Todos os direitos reservados.
        </div>
    </div>
</footer>

<div id="modal" class="hidden fixed inset-0 z-[100] items-center justify-center p-4 bg-slate-900/40" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="bg-white border border-slate-900 max-w-md w-full p-7 sm:p-9 relative max-h-[90vh] overflow-y-auto">
        <button onclick="closeModal()" class="absolute top-4 right-4 p-1 text-slate-300 hover:text-slate-900 transition-colors" aria-label="Fechar">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <h2 id="modal-title" class="text-xl font-semibold text-slate-900 mb-2">Vamos conversar</h2>
        <p class="text-sm text-slate-500 mb-8">Deixe seu contato e retornamos para agendar a demonstração.</p>

        @if ($errors->any())
            <div class="mb-6 p-3 border border-red-200 bg-red-50 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('leads.store') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label for="lead-name" class="block text-[13px] font-medium text-slate-700 mb-2">Nome completo</label>
                <input id="lead-name" type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border border-slate-300 px-4 py-2.5 text-sm outline-none transition-colors focus:border-slate-900">
            </div>
            <div>
                <label for="lead-email" class="block text-[13px] font-medium text-slate-700 mb-2">E-mail</label>
                <input id="lead-email" type="email" name="email" value="{{ old('email') }}" required
                       class="w-full border border-slate-300 px-4 py-2.5 text-sm outline-none transition-colors focus:border-slate-900">
            </div>
            <div>
                <label for="lead-phone" class="block text-[13px] font-medium text-slate-700 mb-2">Telefone / WhatsApp</label>
                <input id="lead-phone" type="tel" name="phone" value="{{ old('phone') }}" required
                       class="w-full border border-slate-300 px-4 py-2.5 text-sm outline-none transition-colors focus:border-slate-900">
            </div>

            <input type="hidden" id="planoEscolhido" name="plano">

            <div>
                <label for="lead-periodo" class="block text-[13px] font-medium text-slate-700 mb-2">Preferência de pagamento</label>
                <select id="lead-periodo" name="periodo"
                        class="w-full border border-slate-300 px-4 py-2.5 text-sm outline-none transition-colors focus:border-slate-900">
                    <option value="Mensal">Mensal</option>
                    <option value="Anual">Anual — com desconto</option>
                </select>
            </div>

            <button type="submit" class="w-full mt-2 py-3.5 bg-slate-900 text-white text-[15px] font-medium hover:bg-slate-700 transition-colors">
                Solicitar demonstração
            </button>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('modal');
    let lastFocused = null;

    function openModal(plano = null) {
        lastFocused = document.activeElement;
        if (plano) document.getElementById('planoEscolhido').value = plano;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        modal.querySelector('input')?.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
        lastFocused?.focus();
    }

    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    @if ($errors->any())
        openModal();
    @endif

    const track = document.getElementById('track');
    const tabs = document.querySelectorAll('.tab');
    const caption = document.getElementById('tab-caption');
    const captions = [
        'Resultado do mês, categorias e movimentações',
        'Semana por profissional, com bloqueio de conflito',
        'Parcelas a receber, por vencimento',
        'Contas a pagar, com vencidas em destaque',
    ];
    const total = track ? track.children.length : 0;
    let current = 0;
    let timer = null;

    function render() {
        track.style.transform = `translateX(-${current * 100}%)`;
        caption.textContent = captions[current];

        tabs.forEach((tab, i) => tab.setAttribute('aria-selected', i === current));
    }

    function goToSlide(i) { current = i; render(); restart(); }
    function nextSlide() { current = (current + 1) % total; render(); restart(); }
    function prevSlide() { current = (current - 1 + total) % total; render(); restart(); }

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function start() { if (!reduced && total > 1) timer = setInterval(nextSlideAuto, 6000); }
    function stop() { clearInterval(timer); }
    function restart() { stop(); start(); }
    function nextSlideAuto() { current = (current + 1) % total; render(); }

    const carousel = document.getElementById('carousel');
    if (carousel) {
        carousel.addEventListener('mouseenter', stop);
        carousel.addEventListener('mouseleave', start);
        document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());

        let startX = 0;
        carousel.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; stop(); }, { passive: true });
        carousel.addEventListener('touchend', (e) => {
            const delta = e.changedTouches[0].clientX - startX;
            if (Math.abs(delta) > 45) delta < 0 ? nextSlide() : prevSlide();
            start();
        }, { passive: true });

        if (window.matchMedia('(hover: hover)').matches) {
            carousel.addEventListener('mouseenter', () => carousel.querySelectorAll('[data-nav]').forEach(b => b.classList.add('opacity-100')));
            carousel.addEventListener('mouseleave', () => carousel.querySelectorAll('[data-nav]').forEach(b => b.classList.remove('opacity-100')));
        } else {
            carousel.querySelectorAll('[data-nav]').forEach(b => b.classList.add('opacity-100'));
        }

        start();
    }

    const navbar = document.getElementById('navbar');
    const onScroll = () => {
        const scrolled = window.scrollY > 8;
        navbar.classList.toggle('border-slate-200', scrolled);
        navbar.classList.toggle('border-transparent', !scrolled);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                entry.target.style.transitionDelay = `${Math.min(i * 60, 240)}ms`;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));
</script>
</body>
</html>
