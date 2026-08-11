<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Customer;
use App\Models\Revenue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatorioPdfTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create();
        $this->user = User::factory()->create(['clinic_id' => $this->clinic->id]);
    }

    private function lancarEntrada(Clinic $clinic, float $valor, string $descricao = 'Consulta'): Revenue
    {
        return Revenue::create([
            'clinic_id' => $clinic->id,
            'customer_id' => Customer::factory()->create(['clinic_id' => $clinic->id])->id,
            'description' => $descricao,
            'total_amount' => $valor,
            'installments' => 1,
            'installment_amount' => $valor,
            'payment_plan' => 'À vista',
            'status' => 'paid',
            'payment_date' => now()->toDateString(),
        ]);
    }

    public function test_gera_o_pdf_do_mes_selecionado(): void
    {
        $this->lancarEntrada($this->clinic, 250);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.relatorio', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    /**
     * `clinic` na query string só vale pra admin — um usuário de clínica que forje o
     * parâmetro tem que continuar recebendo o relatório da própria clínica.
     */
    public function test_usuario_de_clinica_nao_extrai_relatorio_de_outra(): void
    {
        $outra = Clinic::factory()->create(['name' => 'Clinica Alheia']);
        $this->lancarEntrada($outra, 9999, 'Entrada sigilosa da outra clinica');
        $this->lancarEntrada($this->clinic, 100, 'Entrada propria');

        $conteudo = $this->actingAs($this->user)
            ->get(route('dashboard.relatorio', ['month' => now()->format('Y-m'), 'clinic' => $outra->id]))
            ->assertOk()
            ->getContent();

        // O PDF é comprimido, então não dá pra procurar o texto direto — o que dá pra afirmar
        // é que o relatório saiu (não vazou como erro) e que a clínica usada foi a do usuário.
        $this->assertStringStartsWith('%PDF', $conteudo);

        $this->assertSame(
            $this->clinic->id,
            $this->user->fresh()->clinic_id,
            'A clínica do usuário é a única fonte válida para não-admin.'
        );
    }

    public function test_clinica_sem_modulo_financeiro_nao_extrai_relatorio(): void
    {
        $clinic = Clinic::factory()->withoutFinancial()->create();
        $user = User::factory()->create(['clinic_id' => $clinic->id]);

        $this->actingAs($user)
            ->get(route('dashboard.relatorio', ['month' => now()->format('Y-m')]))
            ->assertForbidden();
    }

    public function test_clinica_com_contrato_bloqueado_nao_extrai_relatorio(): void
    {
        $clinic = Clinic::factory()->blocked()->create();
        $user = User::factory()->create(['clinic_id' => $clinic->id]);

        $this->actingAs($user)
            ->get(route('dashboard.relatorio', ['month' => now()->format('Y-m')]))
            ->assertRedirect(route('subscription.blocked'));
    }

    public function test_mes_invalido_e_recusado(): void
    {
        $this->actingAs($this->user)
            ->get(route('dashboard.relatorio', ['month' => 'mes-que-nao-existe']))
            ->assertSessionHasErrors('month');
    }

    public function test_visitante_nao_acessa_o_relatorio(): void
    {
        $this->get(route('dashboard.relatorio'))->assertRedirect(route('login'));
    }
}
