<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureClinicSubscriptionIsActive
{
    /**
     * Bloqueia o acesso de usuários de clínicas com contrato vencido ou bloqueado.
     * Admin nunca é afetado — ele gerencia todas as clínicas independente do contrato.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && ! $user->isAdmin() && ! $user->clinic?->hasActiveSubscription()) {
            // Numa requisição do Livewire (salvar formulário, marcar como pago...) devolver um
            // redirect não interrompe nada: o Livewire ignora a resposta e executa a ação
            // assim mesmo. Aí é preciso cortar de verdade, com exceção.
            abort_if($request->hasHeader('X-Livewire'), 403);

            return redirect()->route('subscription.blocked');
        }

        return $next($request);
    }
}
