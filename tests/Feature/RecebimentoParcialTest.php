<?php

namespace Tests\Feature;

use App\Livewire\Entradas\Edit as EntradaEdit;
use App\Livewire\Orcamentos\Edit as OrcamentoEdit;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\Revenue;
use App\Models\TreatmentPlan;
use App\Models\User;
use App\Support\RecebimentoParcial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Receber uma parte do total conforme o tratamento anda.
 *
 * O caso real: tratamento de R$ 1.600 lançado inteiro, e o paciente paga
 * R$ 550 na primeira visita (limpeza + duas restaurações). Antes só dava para
 * marcar a parcela inteira como paga — ou registrava 1.600, ou não registrava
 * nada.
 */
class RecebimentoParcialTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private User $user;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create();
        $this->user = User::factory()->create(['clinic_id' => $this->clinic->id]);
        $this->customer = Customer::factory()->create(['clinic_id' => $this->clinic->id]);
    }

    private function entrada(float $total, int $parcelas = 1, ?string $primeiroVencimento = null): Revenue
    {
        $revenue = Revenue::create([
            'clinic_id' => $this->clinic->id,
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'description' => 'Tratamento',
            'total_amount' => $total,
            'installments_count' => $parcelas,
            'payment_plan' => $parcelas > 1 ? "Parcelado em {$parcelas}x" : 'À vista',
            'status' => 'pending',
        ]);

        $revenue->generateInstallments($parcelas, null, $primeiroVencimento ?? now()->toDateString());

        return $revenue->fresh();
    }

    // ------------------------------------------------- a divisão da parcela

    public function test_receber_parte_divide_a_parcela_e_derruba_o_saldo(): void
    {
        $revenue = $this->entrada(1600);

        RecebimentoParcial::receber($revenue, 550, now()->toDateString(), $this->user->id);

        $revenue->refresh();

        $this->assertSame(550.0, $revenue->paidAmount());
        $this->assertSame(1050.0, $revenue->pendingAmount());
        $this->assertCount(2, $revenue->installments);
    }

    public function test_a_soma_das_parcelas_continua_fechando_com_o_total(): void
    {
        /*
         * É o princípio do qual dashboard, relatório e fluxo de caixa dependem:
         * todos somam parcelas. Se a divisão perdesse centavo, o mês fecharia
         * errado sem ninguém perceber.
         */
        $revenue = $this->entrada(1600);

        RecebimentoParcial::receber($revenue, 333.33, userId: $this->user->id);
        RecebimentoParcial::receber($revenue->fresh(), 466.67, userId: $this->user->id);

        $revenue->refresh();

        $this->assertSame(1600.0, round($revenue->installments->sum('amount'), 2));
        $this->assertSame(800.0, $revenue->paidAmount());
    }

    public function test_receber_o_saldo_inteiro_quita_o_lancamento(): void
    {
        $revenue = $this->entrada(1600);

        RecebimentoParcial::receber($revenue, 550, userId: $this->user->id);
        RecebimentoParcial::receber($revenue->fresh(), 1050, userId: $this->user->id);

        $revenue->refresh();

        $this->assertSame(0.0, $revenue->pendingAmount());
        // O status do lançamento é derivado das parcelas.
        $this->assertSame('paid', $revenue->status);
    }

    public function test_recebimento_consome_as_parcelas_mais_antigas_primeiro(): void
    {
        // Quem paga por cima quita o que venceu antes, que é como cobrança
        // funciona — e é o que faz "vencida" sumir da tela.
        $revenue = $this->entrada(900, parcelas: 3, primeiroVencimento: now()->subMonths(2)->toDateString());

        RecebimentoParcial::receber($revenue, 450, userId: $this->user->id);

        $pagas = $revenue->fresh()->installments()->paid()->orderBy('due_date')->get();

        $this->assertSame(450.0, round($pagas->sum('amount'), 2));
        $this->assertTrue(
            $pagas->first()->due_date <= $revenue->fresh()->installments()->pending()->min('due_date'),
            'quitou uma parcela mais nova antes de uma mais antiga',
        );
    }

    public function test_valor_maior_que_o_saldo_e_recusado(): void
    {
        $revenue = $this->entrada(1600);

        $this->expectException(\InvalidArgumentException::class);

        RecebimentoParcial::receber($revenue, 1600.01, userId: $this->user->id);
    }

    public function test_valor_zero_ou_negativo_e_recusado(): void
    {
        $revenue = $this->entrada(1600);

        $this->expectException(\InvalidArgumentException::class);

        RecebimentoParcial::receber($revenue, 0, userId: $this->user->id);
    }

    public function test_parcelas_sao_renumeradas_depois_da_divisao(): void
    {
        // Sem renumerar, a listagem mostra duas parcelas "1/1": número e total
        // são colunas, não contagem na hora.
        $revenue = $this->entrada(1600);

        RecebimentoParcial::receber($revenue, 550, userId: $this->user->id);

        $parcelas = $revenue->fresh()->installments()->orderBy('number')->get();

        $this->assertSame([1, 2], $parcelas->pluck('number')->all());
        $this->assertSame([2, 2], $parcelas->pluck('total')->all());

        /*
         * A quitada vem primeiro. As duas metades herdam o vencimento da
         * original, então o empate é o caso normal — e desempatar por id
         * deixava "1/2 em aberto, 2/2 paga", que se lê ao contrário do que
         * aconteceu.
         */
        $this->assertSame('paid', $parcelas->first()->status);
        $this->assertSame(550.0, (float) $parcelas->first()->amount);
    }

    public function test_conta_aberta_vira_conforme_o_tratamento_e_nao_parcelamento(): void
    {
        /*
         * "À vista" com duas parcelas é informação errada. "Parcelado em 2x"
         * também: o paciente não combinou parcelamento nenhum, e o número
         * cresceria a cada visita — inclusive no PDF do orçamento, que imprime
         * este campo como "Condições de pagamento".
         */
        $revenue = $this->entrada(1600);

        $this->assertSame('À vista', $revenue->payment_plan);

        RecebimentoParcial::receber($revenue, 550, userId: $this->user->id);

        $this->assertSame('Conforme o tratamento', $revenue->fresh()->payment_plan);
        $this->assertTrue($revenue->fresh()->isContaAberta());
    }

    public function test_rotulo_nao_cresce_a_cada_recebimento(): void
    {
        // O caso da clínica: 550 na primeira visita, 150 na segunda, e assim
        // por diante. A condição de pagamento é a mesma o tempo todo.
        $revenue = $this->entrada(1600);

        foreach ([550, 150, 300] as $valor) {
            RecebimentoParcial::receber($revenue->fresh(), $valor, userId: $this->user->id);
        }

        $revenue->refresh();

        $this->assertSame('Conforme o tratamento', $revenue->payment_plan);
        $this->assertSame(1000.0, $revenue->paidAmount());
        $this->assertSame(600.0, $revenue->pendingAmount());
        // A contagem de recebimentos é derivada na exibição, não gravada no rótulo.
        $this->assertSame(3, $revenue->paidInstallmentsCount());
    }

    public function test_parcelamento_combinado_mantem_o_que_foi_combinado(): void
    {
        /*
         * Aqui o paciente combinou 3x. Receber um valor quebrado no meio do
         * parcelamento não desfaz o acordo — e o PDF que ele levou para casa
         * diz "Parcelado em 3x". Trocar por "Conforme o tratamento" seria
         * reescrever a condição acertada.
         */
        $revenue = $this->entrada(900, parcelas: 3);

        $this->assertSame('Parcelado em 3x', $revenue->payment_plan);

        RecebimentoParcial::receber($revenue, 100, userId: $this->user->id);

        $revenue->refresh();

        $this->assertSame('Parcelado em 3x', $revenue->payment_plan);
        $this->assertFalse($revenue->isContaAberta());
        // As parcelas acompanham a realidade mesmo com o rótulo preservado.
        $this->assertCount(4, $revenue->installments);
        $this->assertSame(100.0, $revenue->paidAmount());
    }

    public function test_vencimento_da_parcela_paga_e_o_original_nao_a_data_de_hoje(): void
    {
        /*
         * Vencimento é quando era para pagar; não muda porque o dinheiro
         * entrou antes. Trocar pela data de hoje jogaria o valor para o mês
         * errado no histórico por vencimento do dashboard.
         */
        $vencimento = now()->addMonth()->toDateString();
        $revenue = $this->entrada(1600, primeiroVencimento: $vencimento);

        RecebimentoParcial::receber($revenue, 550, now()->toDateString(), $this->user->id);

        $paga = $revenue->fresh()->installments()->paid()->sole();

        $this->assertSame($vencimento, $paga->due_date->toDateString());
        $this->assertSame(now()->toDateString(), $paga->payment_date->toDateString());
    }

    // ------------------------------------------- os procedimentos quitados

    private function orcamentoAprovado(array $precos): TreatmentPlan
    {
        $plan = TreatmentPlan::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'number' => TreatmentPlan::nextNumberFor($this->clinic->id),
            'status' => 'draft',
        ]);

        foreach ($precos as $i => $preco) {
            $plan->items()->create([
                'clinic_id' => $this->clinic->id,
                'description' => 'Procedimento '.($i + 1),
                'quantity' => 1,
                'unit_price' => $preco,
                'total' => $preco,
            ]);
        }

        $plan->recalculateTotals();
        $plan->refresh();

        $revenue = $this->entrada((float) $plan->total_amount);
        $plan->update(['status' => 'approved', 'revenue_id' => $revenue->id, 'approved_at' => now()]);

        return $plan->fresh();
    }

    public function test_marcar_procedimentos_soma_o_valor_e_os_quita(): void
    {
        // O caso da clínica: limpeza (250) + duas restaurações (150) = 550.
        $plan = $this->orcamentoAprovado([250, 150, 150, 1050]);
        $escolhidos = $plan->items->take(3)->pluck('id')->all();

        Livewire::actingAs($this->user)
            ->test(EntradaEdit::class, ['revenue' => $plan->revenue_id])
            ->call('abrirRecebimento')
            ->set('itensSelecionados', $escolhidos)
            ->assertSet('valorRecebido', '550.00')
            ->call('registrarRecebimento')
            ->assertHasNoErrors();

        $revenue = $plan->revenue->fresh();

        $this->assertSame(550.0, $revenue->paidAmount());
        $this->assertSame(1050.0, $revenue->pendingAmount());

        foreach ($plan->items()->whereIn('id', $escolhidos)->get() as $item) {
            $this->assertTrue($item->isPaid(), "o item {$item->id} não ficou marcado como pago");
        }
    }

    public function test_procedimento_ja_pago_nao_aparece_de_novo(): void
    {
        /*
         * A trava que importa: sem o vínculo, a tela ofereceria os mesmos
         * procedimentos na visita seguinte, e cobrar duas vezes a mesma
         * restauração é o erro mais fácil de cometer aqui.
         */
        $plan = $this->orcamentoAprovado([250, 150, 150, 1050]);
        $escolhidos = $plan->items->take(3)->pluck('id')->all();

        $componente = Livewire::actingAs($this->user)
            ->test(EntradaEdit::class, ['revenue' => $plan->revenue_id])
            ->call('abrirRecebimento')
            ->set('itensSelecionados', $escolhidos)
            ->call('registrarRecebimento')
            ->call('abrirRecebimento');

        $restantes = $componente->instance()->itensEmAberto;

        $this->assertCount(1, $restantes);
        $this->assertSame(1050.0, (float) $restantes->first()->total);
    }

    public function test_receber_valor_avulso_sem_marcar_procedimento(): void
    {
        // Nem todo pagamento casa com um conjunto de itens: o paciente pode
        // deixar R$ 500 por conta.
        $plan = $this->orcamentoAprovado([250, 150, 150, 1050]);

        Livewire::actingAs($this->user)
            ->test(EntradaEdit::class, ['revenue' => $plan->revenue_id])
            ->call('abrirRecebimento')
            ->set('valorRecebido', '500')
            ->call('registrarRecebimento')
            ->assertHasNoErrors();

        $this->assertSame(500.0, $plan->revenue->fresh()->paidAmount());
        // Nenhum item foi quitado: o dinheiro entrou, mas não pelo caminho dos
        // procedimentos.
        $this->assertSame(4, $plan->items()->whereNull('paid_installment_id')->count());
    }

    public function test_valor_acima_do_saldo_vira_erro_no_campo(): void
    {
        // Esquecimento do usuário é erro de validação, não exceção na tela.
        $plan = $this->orcamentoAprovado([250, 1350]);

        Livewire::actingAs($this->user)
            ->test(EntradaEdit::class, ['revenue' => $plan->revenue_id])
            ->call('abrirRecebimento')
            ->set('valorRecebido', '2000')
            ->call('registrarRecebimento')
            ->assertHasErrors('valorRecebido');

        $this->assertSame(0.0, $plan->revenue->fresh()->paidAmount());
    }

    public function test_entrada_de_outra_clinica_e_recusada(): void
    {
        $outra = Clinic::factory()->create();
        $alheio = User::factory()->create(['clinic_id' => $outra->id]);

        $plan = $this->orcamentoAprovado([250, 1350]);

        Livewire::actingAs($alheio)
            ->test(EntradaEdit::class, ['revenue' => $plan->revenue_id])
            ->assertForbidden();
    }

    // ------------------------------------------ receber pela tela do orçamento

    /*
     * A dentista trabalha no orçamento, não no Financeiro: é ali que ela vê o
     * que foi feito. Com o recebimento só na tela da entrada, o caminho tinha
     * dois cliques e um nome que não dizia "receber" ("Ver parcelas") — e
     * pagamento que exige procurar não é registrado.
     */

    public function test_receber_pela_tela_do_orcamento(): void
    {
        $plan = $this->orcamentoAprovado([250, 150, 150, 1050]);
        $escolhidos = $plan->items->take(3)->pluck('id')->all();

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan->id])
            ->call('abrirRecebimento')
            ->set('itensSelecionados', $escolhidos)
            ->assertSet('valorRecebido', '550.00')
            ->call('registrarRecebimento')
            ->assertHasNoErrors();

        $revenue = $plan->revenue->fresh();

        $this->assertSame(550.0, $revenue->paidAmount());
        $this->assertSame(1050.0, $revenue->pendingAmount());
        $this->assertSame('Conforme o tratamento', $revenue->payment_plan);

        foreach ($plan->items()->whereIn('id', $escolhidos)->get() as $item) {
            $this->assertTrue($item->isPaid(), "o item {$item->id} não ficou marcado como pago");
        }
    }

    public function test_as_duas_telas_recebem_no_mesmo_lugar(): void
    {
        // O painel é o mesmo código nas duas; o que importa é que o saldo seja
        // um só. Receber metade de cada lado tem que fechar a conta.
        $plan = $this->orcamentoAprovado([400, 600]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan->id])
            ->call('abrirRecebimento')
            ->set('valorRecebido', '400')
            ->call('registrarRecebimento')
            ->assertHasNoErrors();

        Livewire::actingAs($this->user)
            ->test(EntradaEdit::class, ['revenue' => $plan->revenue_id])
            ->call('abrirRecebimento')
            ->set('valorRecebido', '600')
            ->call('registrarRecebimento')
            ->assertHasNoErrors();

        $revenue = $plan->revenue->fresh();

        $this->assertSame(0.0, $revenue->pendingAmount());
        $this->assertSame('paid', $revenue->status);
        $this->assertSame(2, $revenue->paidInstallmentsCount());
    }

    public function test_orcamento_nao_aprovado_nao_recebe(): void
    {
        /*
         * Sem aprovação não existe entrada, e receber criaria dinheiro sem
         * lançamento no caixa. O painel não aparece na tela — mas método de
         * componente Livewire é endereçável mesmo escondido, então a trava
         * está no servidor.
         */
        $plan = TreatmentPlan::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'number' => TreatmentPlan::nextNumberFor($this->clinic->id),
            'status' => 'draft',
        ]);
        $plan->items()->create([
            'clinic_id' => $this->clinic->id,
            'description' => 'Restauração',
            'quantity' => 1,
            'unit_price' => 150,
            'total' => 150,
        ]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan->id])
            ->set('valorRecebido', '150')
            ->call('registrarRecebimento')
            ->assertNotFound();

        $this->assertNull($plan->fresh()->revenue_id);
    }

    public function test_orcamento_de_outra_clinica_nao_recebe(): void
    {
        $outra = Clinic::factory()->create();
        $alheio = User::factory()->create(['clinic_id' => $outra->id]);

        $plan = $this->orcamentoAprovado([250, 1350]);

        Livewire::actingAs($alheio)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan->id])
            ->assertForbidden();

        $this->assertSame(0.0, $plan->revenue->fresh()->paidAmount());
    }
}
