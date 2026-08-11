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

        /* Revelação discreta ao rolar. Curta e sutil: sinaliza a leitura, não decora. */
        .reveal { opacity: 0; transform: translateY(12px); transition: opacity .5s ease-out, transform .5s ease-out; }
        .reveal.is-visible { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1; transform: none; transition: none; }
            html { scroll-behavior: auto; }
        }

        /* Malha muito discreta atrás do hero — dá textura sem virar "fundo decorado". */
        .grid-faint {
            background-image:
                linear-gradient(to right, rgba(15,23,42,.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(15,23,42,.045) 1px, transparent 1px);
            background-size: 64px 64px;
            mask-image: radial-gradient(ellipse 80% 60% at 50% 0%, #000 40%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 0%, #000 40%, transparent 100%);
        }
    </style>
</head>
<body class="bg-white text-slate-700 font-sans antialiased overflow-x-hidden">

@if (session('success'))
    <div id="toast" class="fixed top-5 right-5 z-[9999] flex items-start gap-3 max-w-sm p-4 bg-white rounded-xl shadow-lg border border-slate-200 transition-all duration-500" role="status">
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

<!-- ============================ NAVBAR ============================ -->
<header id="navbar" class="fixed top-0 inset-x-0 z-50 bg-white/90 backdrop-blur-md border-b border-transparent transition-[border-color,box-shadow] duration-300">
    <div class="mx-auto max-w-6xl px-6 h-16 flex items-center justify-between gap-6">
        <a href="#topo" class="flex items-center shrink-0" aria-label="Odontys, início">
            <img src="{{ asset('images/topbar_icon.webp') }}" alt="Odontys" class="h-16 w-auto object-contain mix-blend-multiply">
        </a>

        <nav class="hidden md:flex items-center gap-8 text-sm text-slate-600">
            @foreach ([
                'produto' => 'Produto',
                'como-funciona' => 'Como funciona',
                'financeiro' => 'Financeiro',
                'planos' => 'Planos',
            ] as $id => $label)
                <a href="#{{ $id }}" class="relative py-1 hover:text-slate-900 transition-colors after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-[#0ea5e9] after:transition-[width] after:duration-300 hover:after:w-full">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1 sm:gap-4 text-sm">
            @auth
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg bg-[#082f49] text-white font-medium hover:bg-[#0c4a6e] transition-colors">
                    Ir para o sistema
                </a>
            @else
                <a href="{{ route('login') }}" class="px-3 py-2 text-slate-600 hover:text-slate-900 transition-colors">Entrar</a>
                <button onclick="openModal()" class="px-4 py-2 rounded-lg bg-[#082f49] text-white font-medium hover:bg-[#0c4a6e] transition-colors">
                    Falar com a gente
                </button>
            @endauth
        </div>
    </div>
</header>

<main id="topo">

    <!-- ============================ HERO ============================ -->
    <section class="relative pt-32 pb-16 sm:pt-40 sm:pb-20">
        <div class="absolute inset-0 grid-faint pointer-events-none" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-6xl px-6">
            <div class="max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#0284c7] mb-5">
                    Sistema de gestão odontológica
                </p>

                <h1 class="text-4xl sm:text-5xl lg:text-[3.4rem] font-bold text-[#0f172a] tracking-tight leading-[1.08] mb-6">
                    A clínica inteira em um sistema só —<br class="hidden sm:block">
                    <span class="serif italic font-normal text-[#0284c7]">da cadeira ao caixa.</span>
                </h1>

                <p class="text-lg text-slate-600 leading-relaxed max-w-2xl mb-9">
                    Agenda, prontuário e financeiro que conversam entre si. Ao concluir um atendimento,
                    o faturamento e as parcelas são lançados na hora — sem planilha paralela, sem
                    digitar a mesma informação duas vezes.
                </p>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4">
                    <button onclick="openModal()" class="group inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#0ea5e9] text-white font-medium shadow-sm hover:bg-[#0284c7] transition-colors">
                        Agendar uma demonstração
                        <svg class="w-4 h-4 transition-transform duration-300 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7-7 7M3 12h18"/></svg>
                    </button>
                    <a href="#produto" class="inline-flex items-center justify-center px-6 py-3.5 rounded-xl border border-slate-300 text-slate-700 font-medium hover:border-slate-400 hover:bg-slate-50 transition-colors">
                        Ver o sistema por dentro
                    </a>
                </div>

                <p class="mt-6 text-sm text-slate-400">
                    Implantação com treinamento incluída · Sem fidelidade
                </p>
            </div>
        </div>
    </section>

    <!-- ============================ PREVIEW DO PRODUTO ============================ -->
    <section id="produto" class="pb-20 sm:pb-28 scroll-mt-20">
        <div class="mx-auto max-w-6xl px-6">

            <!-- Abas nomeadas: dizem o que está sendo visto, em vez de pontinhos anônimos. -->
            <div class="flex items-center gap-1 mb-4 overflow-x-auto no-scrollbar" role="tablist" aria-label="Telas do sistema">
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
                        class="tab shrink-0 px-4 py-2 text-sm font-medium rounded-lg transition-colors {{ $i === 0 ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}"
                    >{{ $nome }}</button>
                @endforeach
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_12px_40px_-12px_rgba(15,23,42,.12)] overflow-hidden">
                <div class="flex items-center gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/60">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                    <div class="ml-3 px-3 py-1 rounded bg-white border border-slate-200 text-[11px] text-slate-400 font-mono">
                        odontys.com.br
                    </div>
                </div>

                <div id="carousel" class="relative aspect-[16/10] sm:aspect-[16/9] bg-slate-100 overflow-hidden">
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
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 grid place-items-center rounded-full bg-white/90 text-slate-700 border border-slate-200 shadow-sm opacity-0 focus:opacity-100 hover:bg-white transition-opacity duration-200 md:opacity-0 md:group-hover:opacity-100" data-nav>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button onclick="nextSlide()" aria-label="Próxima tela"
                            class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 grid place-items-center rounded-full bg-white/90 text-slate-700 border border-slate-200 shadow-sm opacity-0 focus:opacity-100 hover:bg-white transition-opacity duration-200" data-nav>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            <p id="tab-caption" class="mt-3 text-sm text-slate-500">Resultado do mês, categorias e movimentações</p>
        </div>
    </section>

    <!-- ============================ COMO FUNCIONA ============================ -->
    <section id="como-funciona" class="py-20 sm:py-28 border-t border-slate-100 scroll-mt-16">
        <div class="mx-auto max-w-6xl px-6">
            <div class="max-w-2xl mb-14 reveal">
                <h2 class="text-3xl sm:text-4xl font-bold text-[#082f49] tracking-tight mb-4">
                    Um atendimento, do começo ao fim
                </h2>
                <p class="text-lg text-slate-600 leading-relaxed">
                    Cada etapa alimenta a seguinte. O que foi feito na cadeira vira registro clínico
                    e lançamento financeiro sem retrabalho.
                </p>
            </div>

            <ol class="grid sm:grid-cols-3 gap-px bg-slate-200 rounded-2xl overflow-hidden border border-slate-200">
                @foreach ([
                    ['01', 'Agenda', 'A grade da semana mostra a agenda de cada profissional. Ao marcar, o sistema recusa horário que se sobrepõe a outro atendimento — o conflito é barrado antes de virar problema.'],
                    ['02', 'Atendimento', 'No prontuário, o odontograma registra face a face do dente o que precisa ser tratado e o que já foi. Cada mudança fica no histórico, com autor e data.'],
                    ['03', 'Faturamento', 'Ao concluir, "Faturar e Finalizar" gera a entrada e as parcelas na mesma ação, e marca o atendimento como realizado.'],
                ] as $etapa)
                    <li class="bg-white p-8 reveal">
                        <span class="serif text-3xl text-[#0ea5e9]/40 leading-none">{{ $etapa[0] }}</span>
                        <h3 class="mt-4 mb-2.5 text-lg font-semibold text-[#0f172a]">{{ $etapa[1] }}</h3>
                        <p class="text-slate-600 leading-relaxed text-[15px]">{{ $etapa[2] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <!-- ============================ MÓDULOS ============================ -->
    <section id="funcionalidades" class="py-20 sm:py-28 border-t border-slate-100 scroll-mt-16">
        <div class="mx-auto max-w-6xl px-6">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6 mb-14 reveal">
                <div class="max-w-2xl">
                    <h2 class="text-3xl sm:text-4xl font-bold text-[#082f49] tracking-tight mb-4">
                        O que está dentro
                    </h2>
                    <p class="text-lg text-slate-600 leading-relaxed">
                        Módulos liberados conforme o seu contrato. Você paga pelo que usa e ativa o
                        resto quando fizer sentido.
                    </p>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-x-12">
                @foreach ([
                    ['Prontuário e odontograma', 'Registro por face do dente na notação FDI, arcada permanente e decídua. Vermelho para tratar, azul para tratado — e todo o histórico de cada face preservado.'],
                    ['Agenda por profissional', 'Grade semanal com duração vinda do procedimento, indicador de horário atual e bloqueio automático de conflito.'],
                    ['Contas a receber', 'Parcelas com vencimento próprio. Sinal de entrada opcional, e a divisão fecha no centavo com o valor do tratamento.'],
                    ['Contas a pagar', 'Organizadas por vencimento, com as vencidas em destaque. Vencimento, pagamento e lançamento são datas distintas — e a tela deixa claro qual é qual.'],
                    ['Estoque e compras', 'Registrar a compra soma no estoque e lança a saída financeira numa ação só. Alerta de estoque mínimo por produto.'],
                    ['Relatório em PDF', 'O fechamento do mês em uma página: resultado, categorias e movimentações — pronto para imprimir ou enviar ao contador.'],
                ] as $i => [$titulo, $desc])
                    <div class="py-7 border-b border-slate-100 reveal">
                        <h3 class="text-base font-semibold text-[#0f172a] mb-2">{{ $titulo }}</h3>
                        <p class="text-slate-600 leading-relaxed text-[15px]">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ============================ FINANCEIRO ============================ -->
    <section id="financeiro" class="py-20 sm:py-28 bg-[#082f49] text-white scroll-mt-16">
        <div class="mx-auto max-w-6xl px-6">
            <div class="grid lg:grid-cols-2 gap-14 lg:gap-20 items-center">
                <div class="reveal">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#7dd3fc] mb-5">Financeiro</p>

                    <h2 class="text-3xl sm:text-4xl font-bold tracking-tight leading-tight mb-6">
                        Parcelamento que fecha<br class="hidden sm:block">
                        <span class="serif italic font-normal text-[#7dd3fc]">até o último centavo</span>
                    </h2>

                    <p class="text-lg text-slate-300 leading-relaxed mb-9">
                        Um tratamento de R$ 1.200 em 12x entra como R$ 100 por mês no seu caixa — não
                        R$ 1.200 de uma vez. Cada parcela tem vencimento e baixa própria, então o
                        fluxo de caixa mostra o que realmente entrou.
                    </p>

                    <dl class="space-y-6">
                        @foreach ([
                            ['Sinal + parcelas', 'A entrada vira a primeira parcela e o saldo se divide no restante. Sem sinal, é parcelamento simples.'],
                            ['Divisão exata', 'R$ 100 em 3x são 33,33 + 33,33 + 33,34. A sobra de centavos fecha na última parcela, então a soma bate com o total.'],
                            ['Vencimento sem surpresa', 'Uma parcela que vence dia 31 cai no último dia de fevereiro — não pula para março.'],
                        ] as [$t, $d])
                            <div class="flex gap-4">
                                <span class="mt-2 w-6 h-px bg-[#0ea5e9] shrink-0" aria-hidden="true"></span>
                                <div>
                                    <dt class="font-semibold text-white mb-1">{{ $t }}</dt>
                                    <dd class="text-slate-300 leading-relaxed text-[15px]">{{ $d }}</dd>
                                </div>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <!-- Amostra do parcelamento, com a mesma linguagem visual do sistema. -->
                <div class="reveal">
                    <div class="rounded-2xl bg-white/[0.04] border border-white/10 p-6 sm:p-7">
                        <div class="flex items-baseline justify-between pb-5 border-b border-white/10">
                            <div>
                                <p class="text-sm text-slate-400">Clareamento + restauração</p>
                                <p class="text-2xl font-semibold text-white tabular-nums mt-1">R$ 3.000,00</p>
                            </div>
                            <span class="text-xs px-2.5 py-1 rounded-md bg-white/10 text-slate-300">Sinal + 4x</span>
                        </div>

                        <div class="pt-5 space-y-3.5">
                            @foreach ([
                                ['1/5', 'R$ 600,00', '10/03', true],
                                ['2/5', 'R$ 600,00', '10/04', true],
                                ['3/5', 'R$ 600,00', '10/05', false],
                                ['4/5', 'R$ 600,00', '10/06', false],
                                ['5/5', 'R$ 600,00', '10/07', false],
                            ] as [$n, $valor, $venc, $pago])
                                <div class="flex items-center gap-3 text-sm">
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

                        <div class="mt-6 pt-5 border-t border-white/10">
                            <div class="h-1.5 rounded-full bg-white/10 overflow-hidden">
                                <div class="h-full w-2/5 rounded-full bg-emerald-400"></div>
                            </div>
                            <div class="flex justify-between mt-2.5 text-xs tabular-nums">
                                <span class="text-emerald-400">R$ 1.200,00 quitado</span>
                                <span class="text-slate-500">R$ 1.800,00 em aberto</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================ PLANOS ============================ -->
    <section id="planos" class="py-20 sm:py-28 scroll-mt-16">
        <div class="mx-auto max-w-6xl px-6">
            <div class="max-w-2xl mb-14 reveal">
                <h2 class="text-3xl sm:text-4xl font-bold text-[#082f49] tracking-tight mb-4">
                    Escolha os módulos que usa
                </h2>
                <p class="text-lg text-slate-600 leading-relaxed">
                    Sem pacote inflado. Se a sua clínica só precisa de agenda e prontuário, você paga
                    só por isso.
                </p>
            </div>

            <div class="grid md:grid-cols-3 gap-6 items-stretch">
                @foreach ([
                    [
                        'nome' => 'Financeiro',
                        'resumo' => 'Caixa, contas e estoque',
                        'mensal' => '70,00',
                        'anual' => '58,00',
                        'itens' => ['Contas a pagar e a receber', 'Parcelamento completo', 'Estoque e compras', 'Relatório mensal em PDF'],
                        'destaque' => false,
                    ],
                    [
                        'nome' => 'Clínico',
                        'resumo' => 'Agenda e prontuário',
                        'mensal' => '90,00',
                        'anual' => '75,00',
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
                ] as $plano)
                    <div class="reveal flex flex-col rounded-2xl border p-7 transition-all duration-300 hover:-translate-y-1
                        {{ $plano['destaque']
                            ? 'bg-[#082f49] border-[#082f49] text-white shadow-lg'
                            : 'bg-white border-slate-200 hover:border-slate-300 hover:shadow-md' }}">

                        <div class="flex items-baseline justify-between gap-2">
                            <h3 class="text-lg font-semibold {{ $plano['destaque'] ? 'text-white' : 'text-[#0f172a]' }}">{{ $plano['nome'] }}</h3>
                            @if ($plano['destaque'])
                                <span class="text-[11px] font-medium px-2 py-0.5 rounded-md bg-[#0ea5e9] text-white">Completo</span>
                            @endif
                        </div>
                        <p class="text-sm mt-1 {{ $plano['destaque'] ? 'text-slate-400' : 'text-slate-500' }}">{{ $plano['resumo'] }}</p>

                        <div class="mt-6 mb-1 flex items-baseline gap-1">
                            <span class="text-sm {{ $plano['destaque'] ? 'text-slate-400' : 'text-slate-400' }}">R$</span>
                            <span class="text-3xl font-bold tabular-nums {{ $plano['destaque'] ? 'text-white' : 'text-[#082f49]' }}">{{ $plano['mensal'] }}</span>
                            <span class="text-sm {{ $plano['destaque'] ? 'text-slate-400' : 'text-slate-500' }}">/mês</span>
                        </div>
                        <p class="text-xs {{ $plano['destaque'] ? 'text-emerald-400' : 'text-emerald-600' }} font-medium">
                            No anual, R$ {{ $plano['anual'] }}/mês
                        </p>

                        <ul class="mt-7 space-y-3 text-sm flex-1">
                            @foreach ($plano['itens'] as $item)
                                <li class="flex items-start gap-2.5 {{ $plano['destaque'] ? 'text-slate-300' : 'text-slate-600' }}">
                                    <svg class="w-4 h-4 mt-0.5 shrink-0 {{ $plano['destaque'] ? 'text-[#7dd3fc]' : 'text-[#0ea5e9]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>

                        <button onclick="openModal('{{ $plano['nome'] }}')"
                            class="mt-8 w-full py-3 rounded-xl font-medium transition-colors
                            {{ $plano['destaque']
                                ? 'bg-[#0ea5e9] text-white hover:bg-[#38bdf8]'
                                : 'border border-slate-300 text-slate-700 hover:border-[#0ea5e9] hover:text-[#0284c7]' }}">
                            Quero este
                        </button>
                    </div>
                @endforeach
            </div>

            <p class="mt-10 text-sm text-slate-500">
                Implantação: taxa única de R$ 250,00, com treinamento da equipe e configuração da clínica.
            </p>
        </div>
    </section>

    <!-- ============================ CTA ============================ -->
    <section class="border-t border-slate-100">
        <div class="mx-auto max-w-6xl px-6 py-20 sm:py-24">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8 reveal">
                <div class="max-w-xl">
                    <h2 class="text-2xl sm:text-3xl font-bold text-[#082f49] tracking-tight mb-3">
                        Quer ver funcionando com os dados da sua clínica?
                    </h2>
                    <p class="text-slate-600 leading-relaxed">
                        Marcamos uma conversa de 30 minutos, mostramos o sistema por dentro e você
                        decide sem compromisso.
                    </p>
                </div>
                <button onclick="openModal()" class="group shrink-0 inline-flex items-center justify-center gap-2 px-7 py-4 rounded-xl bg-[#0ea5e9] text-white font-medium shadow-sm hover:bg-[#0284c7] transition-colors">
                    Agendar demonstração
                    <svg class="w-4 h-4 transition-transform duration-300 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7-7 7M3 12h18"/></svg>
                </button>
            </div>
        </div>
    </section>
</main>

<!-- ============================ FOOTER ============================ -->
<footer class="border-t border-slate-100 bg-slate-50/50">
    <div class="mx-auto max-w-6xl px-6 py-12">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <div>
                <img src="{{ asset('images/topbar_icon.png') }}" alt="Odontys" class="h-8 w-auto object-contain mix-blend-multiply mb-3">
                <p class="text-sm text-slate-500">Gestão para clínicas odontológicas.</p>
            </div>

            <nav class="flex flex-wrap gap-x-8 gap-y-2 text-sm text-slate-500">
                <a href="#produto" class="hover:text-slate-900 transition-colors">Produto</a>
                <a href="#como-funciona" class="hover:text-slate-900 transition-colors">Como funciona</a>
                <a href="#planos" class="hover:text-slate-900 transition-colors">Planos</a>
                <a href="{{ route('login') }}" class="hover:text-slate-900 transition-colors">Entrar</a>
            </nav>
        </div>

        <div class="mt-10 pt-6 border-t border-slate-200 text-xs text-slate-400">
            &copy; {{ date('Y') }} Odontys. Todos os direitos reservados.
        </div>
    </div>
</footer>

<!-- ============================ MODAL ============================ -->
<div id="modal" class="hidden fixed inset-0 z-[100] items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-7 sm:p-8 relative max-h-[90vh] overflow-y-auto">
        <button onclick="closeModal()" class="absolute top-4 right-4 p-1 text-slate-300 hover:text-slate-700 transition-colors" aria-label="Fechar">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <h2 id="modal-title" class="text-xl font-bold text-[#0f172a] mb-1.5">Vamos conversar</h2>
        <p class="text-sm text-slate-500 mb-6">Deixe seu contato e retornamos para agendar a demonstração.</p>

        @if ($errors->any())
            <div class="mb-5 p-3 rounded-lg bg-red-50 border border-red-100 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('leads.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="lead-name" class="block text-sm font-medium text-slate-700 mb-1.5">Nome completo</label>
                <input id="lead-name" type="text" name="name" value="{{ old('name') }}" required
                       class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm outline-none transition-shadow focus:border-[#0ea5e9] focus:ring-2 focus:ring-[#0ea5e9]/20">
            </div>
            <div>
                <label for="lead-email" class="block text-sm font-medium text-slate-700 mb-1.5">E-mail</label>
                <input id="lead-email" type="email" name="email" value="{{ old('email') }}" required
                       class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm outline-none transition-shadow focus:border-[#0ea5e9] focus:ring-2 focus:ring-[#0ea5e9]/20">
            </div>
            <div>
                <label for="lead-phone" class="block text-sm font-medium text-slate-700 mb-1.5">Telefone / WhatsApp</label>
                <input id="lead-phone" type="tel" name="phone" value="{{ old('phone') }}" required
                       class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm outline-none transition-shadow focus:border-[#0ea5e9] focus:ring-2 focus:ring-[#0ea5e9]/20">
            </div>

            <input type="hidden" id="planoEscolhido" name="plano">

            <div>
                <label for="lead-periodo" class="block text-sm font-medium text-slate-700 mb-1.5">Preferência de pagamento</label>
                <select id="lead-periodo" name="periodo"
                        class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm outline-none transition-shadow focus:border-[#0ea5e9] focus:ring-2 focus:ring-[#0ea5e9]/20">
                    <option value="Mensal">Mensal</option>
                    <option value="Anual">Anual — com desconto</option>
                </select>
            </div>

            <button type="submit" class="w-full mt-2 py-3 rounded-xl bg-[#0ea5e9] text-white font-medium hover:bg-[#0284c7] transition-colors">
                Solicitar demonstração
            </button>
        </form>
    </div>
</div>

<script>
    /* ---------------- Modal ---------------- */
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

    /* ---------------- Carrossel ---------------- */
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

        tabs.forEach((tab, i) => {
            const active = i === current;
            tab.setAttribute('aria-selected', active);
            tab.classList.toggle('bg-slate-900', active);
            tab.classList.toggle('text-white', active);
            tab.classList.toggle('text-slate-500', !active);
            tab.classList.toggle('hover:bg-slate-100', !active);
        });
    }

    function goToSlide(i) { current = i; render(); restart(); }
    function nextSlide() { current = (current + 1) % total; render(); restart(); }
    function prevSlide() { current = (current - 1 + total) % total; render(); restart(); }

    /* Avança sozinho, mas para quando o mouse entra ou a aba perde foco — automatismo que
       ignora a intenção do usuário é irritante. */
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

        /* Swipe no mobile: os botões laterais são pequenos demais para o dedo. */
        let startX = 0;
        carousel.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; stop(); }, { passive: true });
        carousel.addEventListener('touchend', (e) => {
            const delta = e.changedTouches[0].clientX - startX;
            if (Math.abs(delta) > 45) delta < 0 ? nextSlide() : prevSlide();
            start();
        }, { passive: true });

        /* As setas só aparecem no hover, em telas com ponteiro. */
        if (window.matchMedia('(hover: hover)').matches) {
            carousel.addEventListener('mouseenter', () => carousel.querySelectorAll('[data-nav]').forEach(b => b.classList.add('opacity-100')));
            carousel.addEventListener('mouseleave', () => carousel.querySelectorAll('[data-nav]').forEach(b => b.classList.remove('opacity-100')));
        } else {
            carousel.querySelectorAll('[data-nav]').forEach(b => b.classList.add('opacity-100'));
        }

        start();
    }

    /* ---------------- Navbar ao rolar ---------------- */
    const navbar = document.getElementById('navbar');
    const onScroll = () => {
        const scrolled = window.scrollY > 8;
        navbar.classList.toggle('border-slate-200', scrolled);
        navbar.classList.toggle('border-transparent', !scrolled);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    /* ---------------- Revelação ao rolar ---------------- */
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
