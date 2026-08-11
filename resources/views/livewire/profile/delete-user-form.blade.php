<?php

use Livewire\Volt\Component;

/*
 * Autoexclusão de conta está desativada de propósito.
 *
 * O produto não tem autocadastro: usuários são provisionados pelo admin no Filament. Deixar
 * cada um se excluir é assimétrico com isso e abre dois buracos reais:
 *
 * 1. O último admin da plataforma podia se apagar e trancar todo mundo fora do /admin para
 *    sempre — trava que o `UserResource` já tem, e que esta tela contornava.
 * 2. Um profissional saía sozinho da clínica sem o responsável ficar sabendo, e os registros
 *    clínicos e financeiros dele perdiam a autoria (as FKs são nullOnDelete: o histórico
 *    sobrevive, mas deixa de dizer quem fez).
 *
 * O `abort()` fica no servidor, e não só a remoção do botão, porque componente Volt continua
 * endereçável por /livewire/update mesmo sem estar renderizado em tela nenhuma.
 */
new class extends Component
{
    public function deleteUser(): void
    {
        abort(403, 'A exclusão de contas é feita pelo administrador.');
    }
}; ?>

<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">Excluir conta</h2>

        <p class="mt-1 text-sm text-gray-600">
            A exclusão de contas é feita pelo administrador da plataforma, porque o acesso
            também é criado por ele. Se você precisa encerrar seu acesso, fale com o
            responsável pela sua clínica.
        </p>
    </header>
</section>
