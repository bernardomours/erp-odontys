<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicSubscriptionAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeClinic(array $attributes = []): Clinic
    {
        static $sequence = 0;
        $sequence++;

        return Clinic::create(array_merge([
            'name' => "Clínica {$sequence}",
            'slug' => "clinica-{$sequence}",
            'tax_id' => "0000000000{$sequence}",
            'signature_status' => 'active',
            'zip_code' => '01001000',
            'street' => 'Rua Teste',
            'neighborhood' => 'Centro',
            'number' => '100',
            'city' => 'São Paulo',
            'state' => 'SP',
            'has_scheduling' => true,
            'has_financial' => true,
        ], $attributes));
    }

    private function makeUser(?Clinic $clinic, string $role = 'operator'): User
    {
        return User::create([
            'name' => 'Fulano',
            'email' => uniqid() . '@teste.com',
            'password' => 'senha-secreta',
            'role' => $role,
            'clinic_id' => $clinic?->id,
        ]);
    }

    public function test_clinica_em_dia_acessa_o_sistema(): void
    {
        $clinic = $this->makeClinic();

        $this->actingAs($this->makeUser($clinic))
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_clinica_bloqueada_nao_acessa_o_sistema(): void
    {
        $clinic = $this->makeClinic(['signature_status' => 'blocked']);

        $this->actingAs($this->makeUser($clinic))
            ->get('/dashboard')
            ->assertRedirect(route('subscription.blocked'));
    }

    public function test_clinica_com_status_vencido_nao_acessa_o_sistema(): void
    {
        $clinic = $this->makeClinic(['signature_status' => 'expired']);

        $this->actingAs($this->makeUser($clinic))
            ->get('/clientes')
            ->assertRedirect(route('subscription.blocked'));
    }

    public function test_contrato_com_data_vencida_nao_acessa_o_sistema(): void
    {
        $clinic = $this->makeClinic(['expires_at' => now()->subDay()]);

        $this->actingAs($this->makeUser($clinic))
            ->get('/dashboard')
            ->assertRedirect(route('subscription.blocked'));
    }

    public function test_admin_nao_e_afetado_pelo_contrato_das_clinicas(): void
    {
        $this->makeClinic(['signature_status' => 'blocked']);

        $this->actingAs($this->makeUser(null, 'admin'))
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_modulo_nao_contratado_devolve_403(): void
    {
        $clinic = $this->makeClinic(['has_financial' => false]);
        $user = $this->makeUser($clinic);

        $this->actingAs($user)->get('/entradas')->assertForbidden();
        $this->actingAs($user)->get('/saidas')->assertForbidden();

        // Agendamento segue liberado — o contrato dessa clínica inclui só esse módulo.
        $this->actingAs($user)->get('/agendamentos')->assertOk();
    }

    public function test_usuario_sem_clinica_nao_acessa_o_sistema(): void
    {
        $this->actingAs($this->makeUser(null))
            ->get('/dashboard')
            ->assertRedirect(route('subscription.blocked'));
    }
}
