<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FinancialCategory;
use App\Models\Procedure;
use App\Models\Revenue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Brechas encontradas numa varredura de segurança e fechadas. Cada teste aqui existe porque
 * o buraco existiu de verdade — não são hipóteses.
 */
class SegurancaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A policy responde "esse registro é da minha clínica?". A trava de módulo é outra
     * pergunta, e faltava nas telas de Edit: quem não contratou o módulo chegava nelas pela
     * URL direta, contornando o Index que barrava.
     */
    public function test_edit_exige_o_modulo_e_nao_so_a_policy(): void
    {
        $clinic = Clinic::factory()->withoutFinancial()->create();
        $user = User::factory()->create(['clinic_id' => $clinic->id]);

        $revenue = Revenue::create([
            'clinic_id' => $clinic->id,
            'description' => 'Lançamento antigo',
            'total_amount' => 500,
            'installments_count' => 1,
            'payment_plan' => 'À vista',
            'status' => 'pending',
        ]);

        $expense = Expense::create([
            'clinic_id' => $clinic->id,
            'description' => 'Conta antiga',
            'total_amount' => 300,
            'installments_count' => 1,
            'payment_plan' => 'À vista',
            'status' => 'pending',
        ]);

        $categoria = FinancialCategory::create([
            'clinic_id' => $clinic->id,
            'name' => 'Antiga',
            'type' => 'revenue',
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(\App\Livewire\Entradas\Edit::class, ['revenue' => $revenue])
            ->assertForbidden();

        Livewire::actingAs($user)
            ->test(\App\Livewire\Saidas\Edit::class, ['expense' => $expense])
            ->assertForbidden();

        Livewire::actingAs($user)
            ->test(\App\Livewire\CategoriasFinanceiras\Edit::class, ['financialCategory' => $categoria])
            ->assertForbidden();
    }

    public function test_edit_de_procedimento_exige_o_modulo_de_agenda(): void
    {
        $clinic = Clinic::factory()->create(['has_scheduling' => false]);
        $user = User::factory()->create(['clinic_id' => $clinic->id]);

        $procedure = Procedure::create([
            'clinic_id' => $clinic->id,
            'name' => 'Consulta',
            'base_price' => 100,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(\App\Livewire\Procedimentos\Edit::class, ['procedure' => $procedure])
            ->assertForbidden();
    }

    /**
     * O acesso é criado pelo admin no Filament — não existe autocadastro. Autoexclusão era
     * assimétrica com isso e permitia ao último admin trancar todo mundo fora do /admin, que
     * é justamente a trava que o `UserResource` tem.
     *
     * O componente é Volt, então continua endereçável por /livewire/update mesmo sem botão
     * na tela: a trava tem que estar no servidor, não só na view.
     */
    public function test_usuario_nao_consegue_apagar_a_propria_conta(): void
    {
        $clinic = Clinic::factory()->create();
        $user = User::factory()->create(['clinic_id' => $clinic->id]);

        Livewire::actingAs($user)
            ->test('profile.delete-user-form')
            ->call('deleteUser')
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_admin_nao_consegue_apagar_a_propria_conta(): void
    {
        $admin = User::factory()->create(['clinic_id' => null, 'role' => 'admin']);

        Livewire::actingAs($admin)
            ->test('profile.delete-user-form')
            ->call('deleteUser')
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    /** O único endpoint público que grava: sem limite, um script inunda a tabela. */
    public function test_formulario_de_lead_tem_limite_por_ip(): void
    {
        $payload = [
            'name' => 'Fulano',
            'email' => 'fulano@exemplo.com',
            'phone' => '11999999999',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/leads', $payload)->assertRedirect();
        }

        $this->post('/leads', $payload)->assertStatus(429);

        $this->assertSame(5, \App\Models\Lead::count());
    }

    /** O painel Filament é só do admin da plataforma. */
    public function test_painel_admin_recusa_usuario_de_clinica(): void
    {
        $clinic = Clinic::factory()->create();
        $clinicAdmin = User::factory()->create(['clinic_id' => $clinic->id, 'role' => 'clinic_admin']);

        $this->actingAs($clinicAdmin)->get('/admin')->assertForbidden();
    }

    /**
     * O perfil só deixa mexer em nome e e-mail. Se `role` passasse pelo fill, qualquer
     * usuário viraria admin da plataforma por uma request forjada.
     */
    public function test_perfil_nao_permite_virar_admin(): void
    {
        $clinic = Clinic::factory()->create();
        $user = User::factory()->create(['clinic_id' => $clinic->id, 'role' => 'operator']);

        Livewire::actingAs($user)
            ->test('profile.update-profile-information-form')
            ->set('name', 'Novo Nome')
            ->set('email', 'novo@exemplo.com')
            ->call('updateProfileInformation');

        $this->assertSame('operator', $user->fresh()->role, 'O papel não pode mudar pelo perfil.');
        $this->assertSame($clinic->id, $user->fresh()->clinic_id, 'A clínica não pode mudar pelo perfil.');
    }

    /**
     * O prontuário é o dado mais sensível do sistema. Nenhum caminho pode entregar o de
     * outra clínica — nem a tela, nem as abas.
     */
    public function test_prontuario_de_outra_clinica_e_barrado_em_todas_as_abas(): void
    {
        $clinicA = Clinic::factory()->create();
        $clinicB = Clinic::factory()->create();

        $paciente = Customer::factory()->create(['clinic_id' => $clinicA->id]);
        $intruso = User::factory()->create(['clinic_id' => $clinicB->id]);

        $this->actingAs($intruso)->get("/clientes/{$paciente->id}")->assertForbidden();

        foreach ([
            \App\Livewire\Clientes\Prontuario\Dados::class,
            \App\Livewire\Clientes\Prontuario\Historico::class,
            \App\Livewire\Clientes\Prontuario\Odontograma::class,
            \App\Livewire\Clientes\Prontuario\Orcamentos::class,
        ] as $aba) {
            Livewire::actingAs($intruso)
                ->test($aba, ['customerId' => $paciente->id])
                ->assertForbidden();
        }
    }
}
