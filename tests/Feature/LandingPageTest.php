<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_ve_a_landing_na_raiz(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Odontys')
            ->assertSee('Agendar uma demonstração');
    }

    public function test_landing_oferece_entrar_para_visitante(): void
    {
        $this->get('/')
            ->assertSee(route('login'), false)
            ->assertDontSee('Ir para o sistema');
    }

    public function test_usuario_logado_ve_atalho_para_o_sistema(): void
    {
        $user = User::factory()->create(['clinic_id' => Clinic::factory()->create()->id]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Ir para o sistema');
    }

    /** O formulário do modal apontava pra uma rota que não existia — quem preenchia levava 404. */
    public function test_formulario_de_interesse_registra_o_lead(): void
    {
        $this->post(route('leads.store'), [
            'name' => 'Amanda Ribeiro',
            'email' => 'amanda@clinica.com',
            'phone' => '(84) 99999-0000',
            'plano' => 'Profissional',
            'periodo' => 'Anual',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('leads', [
            'email' => 'amanda@clinica.com',
            'plano' => 'Profissional',
            'periodo' => 'Anual',
        ]);
    }

    public function test_formulario_recusa_dados_invalidos(): void
    {
        $this->post(route('leads.store'), [
            'name' => '',
            'email' => 'nao-e-email',
            'phone' => '',
        ])->assertSessionHasErrors(['name', 'email', 'phone']);

        $this->assertSame(0, Lead::count());
    }

    public function test_periodo_fora_das_opcoes_e_recusado(): void
    {
        $this->post(route('leads.store'), [
            'name' => 'Teste',
            'email' => 'teste@teste.com',
            'phone' => '11999999999',
            'periodo' => 'Semanal',
        ])->assertSessionHasErrors('periodo');
    }
}
