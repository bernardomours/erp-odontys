<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Dados de conveniência para **desenvolvimento**.
     *
     * Este seeder cria um admin com credencial trivial, de propósito, pra não atrapalhar
     * quem está desenvolvendo. Rodar isso em produção abriria a plataforma inteira — todas as
     * clínicas, todos os prontuários — com uma senha adivinhável em um chute.
     *
     * Em produção o caminho é `php artisan odontys:criar-admin`, que pede a senha
     * interativamente e exige 12 caracteres.
     *
     * (O seeder também depende de `fake()`, que vem do `fakerphp/faker` em require-dev e nem
     * existe num servidor instalado com `composer install --no-dev`. A trava abaixo é pra dar
     * uma mensagem clara em vez de um "undefined function".)
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException(
                'db:seed não roda em produção: este seeder cria um usuário de teste com senha trivial. '
                . 'Use `php artisan odontys:criar-admin` para criar o administrador.'
            );
        }

        User::factory()->create([
            'name' => 'Admin de Desenvolvimento',
            'email' => 'admin@odontys.test',
            'password' => 'password',
            'role' => 'admin',
            'clinic_id' => null,
        ]);
    }
}
