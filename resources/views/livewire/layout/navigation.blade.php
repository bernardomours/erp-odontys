<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }
}; ?>

{{--
    Abaixo de 1024px (lg) a barra lateral vira gaveta: fica fora da tela e abre pelo botão de
    três traços. Em telas maiores, fica sempre visível como antes.

    O estado mora só no Alpine (sem ida ao servidor): abrir e fechar menu é interação de tela,
    não tem por que custar uma requisição do Livewire.
--}}
<div x-data="{ menuAberto: false }"
     x-on:keydown.escape.window="menuAberto = false"
     x-on:resize.window="if (window.innerWidth >= 1024) menuAberto = false"
     x-effect="document.body.classList.toggle('overflow-hidden', menuAberto)">

    <header class="fixed top-0 left-0 w-full h-16 bg-white border-b border-gray-100 z-40 flex items-center justify-between">

        <div class="lg:w-64 h-full flex items-center gap-1 px-3 lg:px-6 lg:border-r border-gray-100 shrink-0">
            <button type="button"
                    x-on:click="menuAberto = ! menuAberto"
                    x-bind:aria-expanded="menuAberto.toString()"
                    aria-controls="menu-lateral"
                    class="lg:hidden p-2 -ml-1 rounded-lg text-gray-500 hover:text-gray-800 hover:bg-gray-100 transition-colors">
                <span class="sr-only" x-text="menuAberto ? 'Fechar menu' : 'Abrir menu'">Abrir menu</span>
                {{-- Três traços viram X quando o menu está aberto. --}}
                <svg x-show="! menuAberto" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="menuAberto" x-cloak class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>

            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center transition-opacity hover:opacity-80">
                <img src="{{ asset('/images/topbar_icon.png') }}" class="lg:ml-9 h-12 lg:h-16 w-auto" alt="Ir para a Página Inicial">
            </a>
        </div>

        <div class="flex-1 flex justify-end px-6 sm:px-8">
            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button class="flex items-center text-gray-500 hover:text-gray-700 focus:outline-none transition-colors">
                        <span class="text-sm font-medium">{{ explode(' ', Auth::user()->name)[0] }}</span>
                        
                        <svg class="ml-2 h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                </x-slot>

                <x-slot name="content">
                    <div class="px-4 py-3 border-b border-gray-100 text-sm text-gray-700">
                        <div class="font-bold">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-gray-500 truncate">{{ Auth::user()->email }}</div>
                    </div>
                    
                    <x-dropdown-link :href="route('profile')" wire:navigate>
                        Meu Perfil
                    </x-dropdown-link>

                    <button wire:click="logout" class="w-full text-start">
                        <x-dropdown-link>Sair</x-dropdown-link>
                    </button>
                </x-slot>
            </x-dropdown>
        </div>
    </header>

    <!-- Fundo escurecido atrás da gaveta: tocar fora fecha, como em qualquer app no celular. -->
    <div x-show="menuAberto"
         x-cloak
         x-transition.opacity
         x-on:click="menuAberto = false"
         class="lg:hidden fixed inset-0 top-16 z-30 bg-gray-900/30"
         aria-hidden="true"></div>

    {{--
        Fechado no mobile = deslocado pra fora da tela (-translate-x-full), não escondido com
        display:none — assim a transição de deslizar funciona.

        O estado vai num atributo `data-aberto`, não trocando classes pelo Alpine: no Tailwind
        classe com variante (data-[…]:, lg:) sempre vence a classe base, então não há disputa
        entre "-translate-x-full" e "translate-x-0" no mesmo elemento. E como o estado fechado
        é o padrão no HTML, a gaveta não pisca aberta antes do JavaScript carregar.

        Tocar num link fecha a gaveta: com wire:navigate a página troca sem recarregar, e sem
        isso o menu ficaria aberto por cima da tela nova.
    --}}
    <aside id="menu-lateral"
           x-bind:data-aberto="menuAberto.toString()"
           x-on:click="if ($event.target.closest('a')) menuAberto = false"
           class="fixed top-16 left-0 w-72 lg:w-64 h-[calc(100dvh-4rem)] bg-white border-r border-gray-100 z-40 lg:z-20 flex flex-col
                  -translate-x-full data-[aberto=true]:translate-x-0 lg:translate-x-0
                  transition-transform duration-200 ease-out">
        <div class="flex-1 overflow-y-auto py-6 px-4 space-y-6">
            
            <div>
                <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg {{ request()->routeIs('dashboard') ? 'text-blue-700 bg-blue-50' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                    <svg class="mr-3 h-5 w-5 {{ request()->routeIs('dashboard') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Painel de Controle
                </a>
            </div>

            <div>
                <p class="px-3 text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Frequência</p>
                <div class="space-y-1">
                    <a href="{{ route('clientes.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('clientes.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                        <svg class="mr-3 h-4 w-4 {{ request()->routeIs('clientes.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        Clientes
                    </a>
                </div>
            </div>

            @if(Auth::user()->isAdmin() || Auth::user()->clinic?->has_scheduling)
                <div>
                    <p class="px-3 text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Agenda</p>
                    <div class="space-y-1">
                        <a href="{{ route('agendamentos.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('agendamentos.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('agendamentos.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            Agendamentos
                        </a>
                        <a href="{{ route('procedimentos.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('procedimentos.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('procedimentos.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            Procedimentos
                        </a>
                    </div>
                </div>
            @endif

            @if(Auth::user()->isAdmin() || Auth::user()->clinic?->has_financial)
                <div>
                    <p class="px-3 text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Financeiro</p>
                    <div class="space-y-1">
                        <a href="{{ route('orcamentos.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('orcamentos.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('orcamentos.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            Orçamentos
                        </a>
                        <a href="{{ route('entradas.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('entradas.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('entradas.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V6m0 2v8m0 0v2m0-2c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Entradas
                        </a>
                        <a href="{{ route('saidas.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('saidas.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('saidas.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16c1.657 0 3-.895 3-2s-1.343-2-3-2-3-.895-3-2 1.343-2 3-2m0 8c-1.11 0-2.08-.402-2.599-1M12 16v2m0-2v-8m0 0v-2m0 2c1.11 0 2.08.402 2.599 1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Saídas
                        </a>
                        <a href="{{ route('categorias-financeiras.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('categorias-financeiras.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('categorias-financeiras.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 10V5a2 2 0 012-2z" /></svg>
                            Categorias
                        </a>
                    </div>

                </div>
            @endif

            {{-- Estoque acompanha a agenda, não o financeiro: o material sai da prateleira
                 porque o atendimento aconteceu. Compras mora aqui porque é o único caminho
                 pelo qual o estoque sobe — sem o módulo financeiro ela registra a entrada
                 sem gerar a despesa. --}}
            @if(Auth::user()->isAdmin() || Auth::user()->clinic?->has_scheduling)
                <div>
                    <p class="px-3 text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Estoque</p>
                    <div class="space-y-1">
                        <a href="{{ route('produtos.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('produtos.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('produtos.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                            Produtos
                        </a>
                        <a href="{{ route('compras.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('compras.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('compras.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                            Compras
                        </a>
                        <a href="{{ route('fornecedores.index') }}" wire:navigate class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('fornecedores.*') ? 'text-blue-700 bg-blue-50' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }} transition-colors">
                            <svg class="mr-3 h-4 w-4 {{ request()->routeIs('fornecedores.*') ? 'text-blue-700' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2M5 21h2m0 0h10M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-4a1 1 0 011-1h0a1 1 0 011 1v4" /></svg>
                            Fornecedores
                        </a>
                    </div>
                </div>
            @endif

        </div>
    </aside>
</div>