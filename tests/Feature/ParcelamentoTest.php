<?php

namespace Tests\Feature;

use App\Livewire\Saidas\Index as SaidasIndex;
use App\Models\Clinic;
use App\Models\Expense;
use App\Models\Revenue;
use App\Models\User;
use App\Support\InstallmentPlan;
use App\Support\MonthlyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ParcelamentoTest extends TestCase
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

    private function revenue(float $total, ?Clinic $clinic = null): Revenue
    {
        return Revenue::create([
            'clinic_id' => ($clinic ?? $this->clinic)->id,
            'description' => 'Tratamento',
            'total_amount' => $total,
            'installments_count' => 1,
            'payment_plan' => 'À vista',
            'status' => 'pending',
        ]);
    }

    // ---------------------------------------------------------------- InstallmentPlan

    /**
     * O bug clássico de parcelamento: 100/3 dá 33,333... e três parcelas de 33,33 somam
     * 99,99. A diferença tem que fechar na última, senão o relatório não bate com o total.
     */
    public function test_soma_das_parcelas_bate_com_o_total_mesmo_sem_divisao_exata(): void
    {
        $parcelas = InstallmentPlan::build(100.00, 3);

        $this->assertSame([33.33, 33.33, 33.34], array_column($parcelas, 'amount'));
        $this->assertSame(100.00, round(array_sum(array_column($parcelas, 'amount')), 2));
    }

    public function test_soma_fecha_para_varias_combinacoes(): void
    {
        foreach ([[100, 3], [1000, 7], [0.05, 3], [1234.56, 11], [99.99, 6]] as [$total, $qtd]) {
            $soma = array_sum(array_column(InstallmentPlan::build((float) $total, $qtd), 'amount'));

            $this->assertSame(
                round((float) $total, 2),
                round($soma, 2),
                "Total {$total} em {$qtd}x não fechou."
            );
        }
    }

    public function test_entrada_vira_a_primeira_parcela_e_o_saldo_divide_no_restante(): void
    {
        // R$ 3.000 com sinal de R$ 600 + 4x de R$ 600
        $parcelas = InstallmentPlan::build(3000.00, 5, downPayment: 600.00);

        $this->assertCount(5, $parcelas);
        $this->assertSame(600.00, $parcelas[0]['amount']);
        $this->assertSame([600.00, 600.00, 600.00, 600.00], array_column(array_slice($parcelas, 1), 'amount'));
        $this->assertSame(3000.00, round(array_sum(array_column($parcelas, 'amount')), 2));
    }

    public function test_vencimento_mensal_nao_estoura_para_o_mes_seguinte(): void
    {
        // 31/01 + 1 mês: com addMonths() viraria 03/03. Tem que cair no último dia de fevereiro.
        $parcelas = InstallmentPlan::build(300.00, 3, firstDueDate: '2026-01-31');

        $this->assertSame('2026-01-31', $parcelas[0]['due_date']);
        $this->assertSame('2026-02-28', $parcelas[1]['due_date']);
        $this->assertSame('2026-03-31', $parcelas[2]['due_date'], 'Depois do mês curto, o dia original volta.');
    }

    public function test_entrada_maior_ou_igual_ao_total_e_recusada(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        InstallmentPlan::build(1000.00, 3, downPayment: 1000.00);
    }

    // ---------------------------------------------------------------- Status derivado

    public function test_lancamento_so_fica_quitado_quando_todas_as_parcelas_estiverem(): void
    {
        $revenue = $this->revenue(300);
        $revenue->generateInstallments(3);

        $this->assertSame('pending', $revenue->fresh()->status);

        $revenue->installments()->first()->markAsPaid();
        $this->assertSame('pending', $revenue->fresh()->status, 'Uma parcela paga não quita o lançamento.');

        $revenue->installments->each->markAsPaid();
        $this->assertSame('paid', $revenue->fresh()->status);
    }

    public function test_desfazer_uma_parcela_reabre_o_lancamento(): void
    {
        $revenue = $this->revenue(200);
        $revenue->generateInstallments(2);
        $revenue->installments->each->markAsPaid();

        $this->assertSame('paid', $revenue->fresh()->status);

        $revenue->installments()->first()->markAsPending();

        $this->assertSame('pending', $revenue->fresh()->status);
    }

    public function test_valores_pago_e_em_aberto(): void
    {
        $revenue = $this->revenue(300);
        $revenue->generateInstallments(3);
        $revenue->installments()->first()->markAsPaid();

        $this->assertSame(100.0, $revenue->paidAmount());
        $this->assertSame(200.0, $revenue->pendingAmount());
    }

    // ---------------------------------------------------------------- Fluxo de caixa

    /**
     * O que motivou a mudança: antes, uma venda de R$ 1.200 em 12x entrava inteira no mês do
     * pagamento. Agora entra parcela a parcela, que é o fluxo de caixa de verdade.
     */
    public function test_venda_parcelada_entra_no_caixa_mes_a_mes(): void
    {
        $revenue = $this->revenue(1200);
        $revenue->generateInstallments(12, firstDueDate: now()->startOfMonth()->toDateString());
        $revenue->installments()->first()->markAsPaid(now()->toDateString());

        $cards = (new MonthlyReport($this->clinic, now()->format('Y-m')))->cards();

        $this->assertSame(100.0, $cards['entradas'], 'No mês entra só a parcela recebida.');
        $this->assertSame(1100.0, $cards['a_receber'], 'O resto fica como saldo a receber.');
    }

    // ---------------------------------------------------------------- Condição na tela

    public function test_a_vista_grava_uma_parcela_so_ignorando_campos_de_parcelamento(): void
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Entradas\Create::class)
            ->set('description', 'Consulta avulsa')
            ->set('total_amount', 250)
            ->set('payment_condition', 'cash')
            // Mesmo que sobrasse valor nesses campos, à vista tem que ignorá-los.
            ->set('installments', 12)
            ->set('down_payment', 100)
            ->call('save')
            ->assertHasNoErrors();

        $revenue = Revenue::where('description', 'Consulta avulsa')->firstOrFail();

        $this->assertSame(1, $revenue->installments()->count());
        $this->assertSame('À vista', $revenue->payment_plan);
        $this->assertSame(250.0, (float) $revenue->installments()->first()->amount);
    }

    public function test_trocar_para_a_vista_limpa_os_campos_de_parcelamento(): void
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Entradas\Create::class)
            ->set('payment_condition', 'installment')
            ->set('installments', 6)
            ->set('down_payment', 300)
            ->set('payment_condition', 'cash')
            ->assertSet('installments', 1)
            ->assertSet('down_payment', null);
    }

    public function test_parcelado_exige_ao_menos_duas_parcelas(): void
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Entradas\Create::class)
            ->set('description', 'Tratamento')
            ->set('total_amount', 500)
            ->set('payment_condition', 'installment')
            ->set('installments', 1)
            ->call('save')
            ->assertHasErrors('installments');
    }

    public function test_parcelado_grava_a_condicao_na_forma_de_pagamento(): void
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Entradas\Create::class)
            ->set('description', 'Tratamento longo')
            ->set('total_amount', 1200)
            ->set('payment_condition', 'installment')
            ->set('installments', 12)
            ->call('save')
            ->assertHasNoErrors();

        $revenue = Revenue::where('description', 'Tratamento longo')->firstOrFail();

        $this->assertSame(12, $revenue->installments()->count());
        $this->assertSame('Parcelado em 12x', $revenue->payment_plan);
    }

    // ---------------------------------------------------------------- Segurança

    public function test_nao_quita_parcela_de_outra_clinica(): void
    {
        $outra = $this->revenue(100, Clinic::factory()->create());
        $outra->generateInstallments(1);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Entradas\Index::class)
            ->call('markAsPaid', $outra->installments()->first()->id)
            ->assertForbidden();

        $this->assertSame('pending', $outra->installments()->first()->status);
    }

    public function test_entrada_nao_quita_parcela_de_saida(): void
    {
        $expense = Expense::create([
            'clinic_id' => $this->clinic->id,
            'description' => 'Aluguel',
            'total_amount' => 500,
            'installments_count' => 1,
            'payment_plan' => 'Boleto',
            'status' => 'pending',
        ]);
        $expense->generateInstallments(1);

        // A tela de Entradas só enxerga parcelas de receita — a de despesa nem é encontrada.
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Entradas\Index::class)
            ->call('markAsPaid', $expense->installments()->first()->id);
    }

    public function test_saidas_lista_parcelas_vencidas_no_card(): void
    {
        $expense = Expense::create([
            'clinic_id' => $this->clinic->id,
            'description' => 'Conta vencida',
            'total_amount' => 250,
            'installments_count' => 1,
            'payment_plan' => 'Boleto',
            'status' => 'pending',
        ]);
        $expense->generateInstallments(1, firstDueDate: now()->subDays(10)->toDateString());

        Livewire::actingAs($this->user)
            ->test(SaidasIndex::class, ['month' => now()->subDays(10)->format('Y-m')])
            ->assertViewHas('totalOverdue', fn ($total) => (float) $total === 250.0);
    }
}
