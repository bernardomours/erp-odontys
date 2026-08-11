@php
    $isBlocked = $this->status === 'blocked';
@endphp

<div class="min-h-screen bg-gray-50 flex items-center justify-center p-6">
    <div class="w-full max-w-sm bg-white rounded-xl border border-gray-100 shadow-sm p-8 text-center">

        <div class="mx-auto w-12 h-12 rounded-full bg-red-50 flex items-center justify-center mb-5">
            <svg class="w-6 h-6 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
        </div>

        <h1 class="text-lg font-bold text-gray-900">
            {{ $isBlocked ? 'Acesso bloqueado' : 'Assinatura vencida' }}
        </h1>

        <p class="text-sm text-gray-500 mt-2 leading-relaxed">
            @if($isBlocked)
                O acesso da sua clínica a este sistema foi bloqueado pelo administrador.
            @else
                O contrato da sua clínica está vencido. Entre em contato com o administrador do sistema pra regularizar o acesso.
            @endif
        </p>

        <button wire:click="logout" class="mt-6 w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors">
            Sair
        </button>
    </div>
</div>
