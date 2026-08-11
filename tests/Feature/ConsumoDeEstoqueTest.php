<?php

namespace Tests\Feature;

use App\Livewire\Agendamentos\Edit as AgendamentoEdit;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\PatientSchedule;
use App\Models\Procedure;
use App\Models\Product;
use App\Models\ProductConsumption;
use App\Models\User;
use App\Support\Quantity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConsumoDeEstoqueTest extends TestCase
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

    private function produto(string $nome, float $estoque, string $unidade = 'un', ?Clinic $clinic = null): Product
    {
        return Product::create([
            'clinic_id' => ($clinic ?? $this->clinic)->id,
            'name' => $nome,
            'unit' => $unidade,
            'current_stock' => $estoque,
            'minimum_stock' => 1,
        ]);
    }

    private function procedimento(string $nome, array $materiais = []): Procedure
    {
        $procedure = Procedure::create([
            'clinic_id' => $this->clinic->id,
            'name' => $nome,
            'base_price' => 200,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        foreach ($materiais as $produtoId => $qtd) {
            $procedure->products()->attach($produtoId, ['quantity' => $qtd]);
        }

        return $procedure;
    }

    private function agendamento(Procedure $procedure): PatientSchedule
    {
        return PatientSchedule::create([
            'clinic_id' => $this->clinic->id,
            'user_id' => $this->user->id,
            'customer_id' => Customer::factory()->create(['clinic_id' => $this->clinic->id])->id,
            'procedure_id' => $procedure->id,
            'schedule_date' => now()->setTime(10, 0),
            'duration_minutes' => 30,
            'status' => 'Scheduled',
        ]);
    }

    private function faturar(PatientSchedule $schedule): void
    {
        Livewire::actingAs($this->user)
            ->test(AgendamentoEdit::class, ['patientSchedule' => $schedule])
            ->call('openBilling')
            ->set('billing_amount', 200)
            ->call('confirmBilling');
    }

    public function test_faturar_da_baixa_nos_materiais_do_procedimento(): void
    {
        $luva = $this->produto('Luva', 100);
        $anestesico = $this->produto('Anestésico', 50);

        $procedure = $this->procedimento('Restauração', [$luva->id => 2, $anestesico->id => 1]);

        $this->faturar($this->agendamento($procedure));

        $this->assertSame(98.0, (float) $luva->fresh()->current_stock);
        $this->assertSame(49.0, (float) $anestesico->fresh()->current_stock);
        $this->assertSame(2, ProductConsumption::count());
    }

    /** O caso que motivou o decimal: 3 kg de algodão menos 0,8 kg tem que dar 2,2 kg. */
    public function test_baixa_funciona_com_unidade_fracionada(): void
    {
        $algodao = $this->produto('Algodão', 3, 'kg');

        $this->faturar($this->agendamento($this->procedimento('Limpeza', [$algodao->id => 0.8])));

        $this->assertSame(2.2, (float) $algodao->fresh()->current_stock);
        $this->assertSame(0.8, (float) ProductConsumption::first()->quantity);
    }

    public function test_consumo_registra_de_onde_veio(): void
    {
        $luva = $this->produto('Luva', 10);
        $procedure = $this->procedimento('Extração', [$luva->id => 2]);
        $schedule = $this->agendamento($procedure);

        $this->faturar($schedule);

        $consumo = ProductConsumption::first();

        $this->assertSame($schedule->id, $consumo->patient_schedule_id);
        $this->assertSame($procedure->id, $consumo->procedure_id);
        $this->assertSame($this->user->id, $consumo->user_id);
        $this->assertSame($this->clinic->id, $consumo->clinic_id);
    }

    /**
     * O atendimento já aconteceu e o material já foi usado — travar o faturamento por causa
     * de um cadastro desatualizado seria pior que deixar o saldo negativo.
     */
    public function test_estoque_insuficiente_nao_impede_o_faturamento(): void
    {
        $resina = $this->produto('Resina', 1);
        $schedule = $this->agendamento($this->procedimento('Restauração', [$resina->id => 3]));

        $this->faturar($schedule);

        $this->assertSame('Completed', $schedule->fresh()->status, 'O faturamento tem que concluir.');
        $this->assertSame(-2.0, (float) $resina->fresh()->current_stock);
        $this->assertTrue($resina->fresh()->isNegativeStock());
    }

    public function test_procedimento_sem_materiais_nao_gera_consumo(): void
    {
        $this->faturar($this->agendamento($this->procedimento('Consulta')));

        $this->assertSame(0, ProductConsumption::count());
    }

    /** product_id vem de propriedade pública — material de outra clínica não pode entrar. */
    public function test_material_de_outra_clinica_nao_entra_na_receita(): void
    {
        $alheio = $this->produto('Material alheio', 100, 'un', Clinic::factory()->create());
        $procedure = $this->procedimento('Restauração');

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Procedimentos\Edit::class, ['procedure' => $procedure])
            ->set('materiais', [['product_id' => $alheio->id, 'quantity' => 5]])
            ->call('save');

        $this->assertSame(0, $procedure->fresh()->products()->count());
    }

    public function test_material_repetido_soma_em_vez_de_sobrescrever(): void
    {
        $luva = $this->produto('Luva', 100);
        $procedure = $this->procedimento('Cirurgia');

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Procedimentos\Edit::class, ['procedure' => $procedure])
            ->set('materiais', [
                ['product_id' => $luva->id, 'quantity' => 2],
                ['product_id' => $luva->id, 'quantity' => 3],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(5.0, (float) $procedure->fresh()->products()->first()->pivot->quantity);
    }

    // ------------------------------------------------- Seleção de clínica (admin) no Create

    /**
     * O admin escolhe a clínica no formulário. A lista de materiais depende dela, então
     * antes de escolher não dá pra listar produto nenhum — mas dizer "nenhum produto
     * cadastrado" manda o profissional cadastrar um produto que já existe.
     */
    public function test_admin_ve_pedido_de_clinica_e_nao_falsa_ausencia_de_produtos(): void
    {
        $this->produto('Luva', 100);

        $admin = User::factory()->create(['clinic_id' => null, 'role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Procedimentos\Create::class)
            ->assertSee('Escolha a clínica acima')
            ->assertDontSee('Nenhum produto cadastrado ainda');
    }

    /**
     * Escolhida a clínica, a receita já pode ser montada sem precisar salvar o procedimento
     * antes — era isso que o `wire:model` sem `.live` impedia.
     */
    public function test_escolher_a_clinica_libera_a_montagem_da_receita_no_create(): void
    {
        $luva = $this->produto('Luva', 100);

        $admin = User::factory()->create(['clinic_id' => null, 'role' => 'admin']);

        $componente = Livewire::actingAs($admin)
            ->test(\App\Livewire\Procedimentos\Create::class)
            ->set('clinic_id', $this->clinic->id)
            ->assertDontSee('Escolha a clínica acima')
            ->assertSee('Adicionar material');

        // E o produto da clínica aparece na linha adicionada.
        $componente->call('adicionarMaterial')->assertSee('Luva');
    }

    /** Trocar de clínica invalida a receita montada — descartá-la em silêncio seria pior. */
    public function test_trocar_de_clinica_limpa_os_materiais_ja_escolhidos(): void
    {
        $luva = $this->produto('Luva', 100);
        $outraClinica = Clinic::factory()->create();

        $admin = User::factory()->create(['clinic_id' => null, 'role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Procedimentos\Create::class)
            ->set('clinic_id', $this->clinic->id)
            ->set('materiais', [['product_id' => $luva->id, 'quantity' => 2]])
            ->set('clinic_id', $outraClinica->id)
            ->assertSet('materiais', []);
    }

    // ----------------------------------- Estoque acompanha a agenda, não o financeiro

    /**
     * Estoque é operacional: o material sai da prateleira porque o atendimento aconteceu.
     * Quem tem agenda tem estoque inteiro — Produtos, Compras, Fornecedores e a receita.
     */
    public function test_clinica_sem_financeiro_usa_o_estoque_normalmente(): void
    {
        $semFinanceiro = Clinic::factory()->withoutFinancial()->create();
        $user = User::factory()->create(['clinic_id' => $semFinanceiro->id]);

        Livewire::actingAs($user)->test(\App\Livewire\Produtos\Index::class)->assertOk();
        Livewire::actingAs($user)->test(\App\Livewire\Compras\Index::class)->assertOk();
        Livewire::actingAs($user)->test(\App\Livewire\Fornecedores\Index::class)->assertOk();

        Livewire::actingAs($user)
            ->test(\App\Livewire\Procedimentos\Create::class)
            ->assertSee('Materiais consumidos');
    }

    /**
     * O ponto que faz o corte funcionar: Compras é o único caminho pelo qual o estoque sobe.
     * Sem o módulo financeiro ela ainda registra a entrada — o que não acontece é a despesa.
     * Sem isso o estoque só desceria, até ficar negativo pra sempre.
     */
    public function test_compra_sem_modulo_financeiro_repoe_estoque_sem_gerar_despesa(): void
    {
        $semFinanceiro = Clinic::factory()->withoutFinancial()->create();
        $user = User::factory()->create(['clinic_id' => $semFinanceiro->id]);

        $luva = Product::create([
            'clinic_id' => $semFinanceiro->id,
            'name' => 'Luva',
            'unit' => 'un',
            'current_stock' => 10,
            'minimum_stock' => 1,
        ]);

        Livewire::actingAs($user)
            ->test(\App\Livewire\Compras\Create::class)
            ->set('product_id', $luva->id)
            ->set('quantity', 40)
            ->set('unit_cost', 2.50)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(50.0, (float) $luva->fresh()->current_stock);
        $this->assertSame(1, \App\Models\ProductPurchase::count());
        $this->assertSame(0, \App\Models\Expense::count(), 'Não pode lançar despesa sem o módulo.');
        $this->assertSame(0, \App\Models\FinancialCategory::count(), 'Nem criar categoria financeira.');
    }

    /** Com o módulo, a compra segue lançando a saída financeira como sempre fez. */
    public function test_compra_com_modulo_financeiro_continua_lancando_a_despesa(): void
    {
        $luva = $this->produto('Luva', 10);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Compras\Create::class)
            ->set('product_id', $luva->id)
            ->set('quantity', 40)
            ->set('unit_cost', 2.50)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(50.0, (float) $luva->fresh()->current_stock);
        $this->assertSame(1, \App\Models\Expense::count());
        $this->assertSame(100.0, (float) \App\Models\Expense::first()->total_amount);
    }

    /** Sem agenda, nada de estoque — é a trava que sobrou. */
    public function test_clinica_sem_agenda_nao_acessa_o_estoque(): void
    {
        $semAgenda = Clinic::factory()->create(['has_scheduling' => false]);
        $user = User::factory()->create(['clinic_id' => $semAgenda->id]);

        Livewire::actingAs($user)->test(\App\Livewire\Produtos\Index::class)->assertForbidden();
        Livewire::actingAs($user)->test(\App\Livewire\Compras\Create::class)->assertForbidden();
        Livewire::actingAs($user)->test(\App\Livewire\Fornecedores\Index::class)->assertForbidden();

        // A URL direta de edição também: a policy sozinha deixaria passar, porque o produto
        // é mesmo da clínica — o que falta é o módulo.
        $produto = Product::create([
            'clinic_id' => $semAgenda->id,
            'name' => 'Luva',
            'unit' => 'un',
            'current_stock' => 5,
            'minimum_stock' => 1,
        ]);

        Livewire::actingAs($user)
            ->test(\App\Livewire\Produtos\Edit::class, ['product' => $produto])
            ->assertForbidden();
    }

    // ---------------------------------------------------------------- Pré-visualização

    public function test_listagem_mostra_a_contagem_de_materiais(): void
    {
        $luva = $this->produto('Luva', 100);
        $gaze = $this->produto('Gaze', 50);

        $this->procedimento('Restauração', [$luva->id => 2, $gaze->id => 1]);
        $this->procedimento('Consulta');

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Procedimentos\Index::class)
            ->assertSee('2 materiais')
            ->assertSee('Sem materiais');
    }

    public function test_preview_lista_os_materiais_do_procedimento(): void
    {
        $algodao = $this->produto('Algodão', 3, 'kg');
        $procedure = $this->procedimento('Limpeza', [$algodao->id => 0.8]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Procedimentos\Index::class)
            ->call('verMateriais', $procedure->id)
            ->assertSee('Algodão')
            ->assertSee('0,8 kg')   // consumo formatado com a unidade, não "0.80"
            ->assertSee('3 kg');    // estoque atual
    }

    /** previewId vem do cliente — procedimento de outra clínica não pode ser espiado. */
    public function test_preview_de_outra_clinica_devolve_403(): void
    {
        $outraClinica = Clinic::factory()->create();

        $alheio = Procedure::create([
            'clinic_id' => $outraClinica->id,
            'name' => 'Procedimento alheio',
            'base_price' => 500,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Procedimentos\Index::class)
            ->call('verMateriais', $alheio->id)
            ->assertForbidden();
    }

    // ------------------------------------------- Baixa por conclusão (não por faturamento)

    /**
     * O material sai da prateleira porque o atendimento aconteceu, não porque o dinheiro
     * entrou — "Concluir sem faturar" tem que dar baixa igual.
     */
    public function test_concluir_sem_faturar_da_baixa_no_estoque(): void
    {
        $luva = $this->produto('Luva', 10);
        $schedule = $this->agendamento($this->procedimento('Limpeza', [$luva->id => 2]));

        Livewire::actingAs($this->user)
            ->test(AgendamentoEdit::class, ['patientSchedule' => $schedule])
            ->call('setStatus', 'Completed');

        $this->assertSame(8.0, (float) $luva->fresh()->current_stock);
        $this->assertSame(1, ProductConsumption::count());
    }

    /**
     * Faturar também conclui. Sem a trava de idempotência os dois caminhos baixariam o mesmo
     * material duas vezes.
     */
    public function test_baixa_acontece_uma_vez_so_mesmo_concluindo_e_faturando(): void
    {
        $luva = $this->produto('Luva', 10);
        $procedure = $this->procedimento('Limpeza', [$luva->id => 2]);
        $schedule = $this->agendamento($procedure);

        // Conclui pela tela...
        Livewire::actingAs($this->user)
            ->test(AgendamentoEdit::class, ['patientSchedule' => $schedule])
            ->call('setStatus', 'Completed');

        // ...e a baixa não se repete se o mesmo agendamento for processado de novo.
        \App\Support\MaterialWriteOff::forSchedule($schedule->fresh(), $this->user->id);

        $this->assertSame(8.0, (float) $luva->fresh()->current_stock);
        $this->assertSame(1, ProductConsumption::count());
    }

    public function test_cancelar_o_atendimento_nao_da_baixa(): void
    {
        $luva = $this->produto('Luva', 10);
        $schedule = $this->agendamento($this->procedimento('Limpeza', [$luva->id => 2]));

        Livewire::actingAs($this->user)
            ->test(AgendamentoEdit::class, ['patientSchedule' => $schedule])
            ->call('setStatus', 'Cancelled');

        $this->assertSame(10.0, (float) $luva->fresh()->current_stock);
        $this->assertSame(0, ProductConsumption::count());
    }

    /**
     * O atendimento que veio de orçamento aprovado já foi cobrado lá — faturar de novo
     * criaria uma segunda entrada pro mesmo dinheiro.
     */
    public function test_agendamento_de_orcamento_aprovado_nao_oferece_faturamento(): void
    {
        $procedure = $this->procedimento('Restauração');
        $schedule = $this->agendamento($procedure);

        $plan = \App\Models\TreatmentPlan::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $schedule->customer_id,
            'user_id' => $this->user->id,
            'number' => 1,
            'status' => 'approved',
            'approved_at' => now(),
            'total_amount' => 200,
        ]);

        $plan->items()->create([
            'clinic_id' => $this->clinic->id,
            'procedure_id' => $procedure->id,
            'description' => 'Restauração',
            'quantity' => 1,
            'unit_price' => 200,
            'total' => 200,
            'patient_schedule_id' => $schedule->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(AgendamentoEdit::class, ['patientSchedule' => $schedule->fresh()])
            ->call('openBilling')
            ->assertForbidden();

        $this->assertSame(0, \App\Models\Revenue::count());
    }

    /** Concluir esse mesmo atendimento continua tirando o material do estoque. */
    public function test_atendimento_de_orcamento_ainda_da_baixa_ao_ser_concluido(): void
    {
        $resina = $this->produto('Resina', 10);
        $procedure = $this->procedimento('Restauração', [$resina->id => 1.5]);
        $schedule = $this->agendamento($procedure);

        $plan = \App\Models\TreatmentPlan::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $schedule->customer_id,
            'user_id' => $this->user->id,
            'number' => 1,
            'status' => 'approved',
            'approved_at' => now(),
            'total_amount' => 200,
        ]);

        $plan->items()->create([
            'clinic_id' => $this->clinic->id,
            'procedure_id' => $procedure->id,
            'description' => 'Restauração',
            'quantity' => 1,
            'unit_price' => 200,
            'total' => 200,
            'patient_schedule_id' => $schedule->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(AgendamentoEdit::class, ['patientSchedule' => $schedule->fresh()])
            ->call('setStatus', 'Completed');

        $this->assertSame(8.5, (float) $resina->fresh()->current_stock);
        $this->assertSame(0, \App\Models\Revenue::count());
    }

    public function test_formatacao_esconde_decimal_desnecessario(): void
    {
        $this->assertSame('3', Quantity::format(3));
        $this->assertSame('0,8', Quantity::format(0.8));
        $this->assertSame('2,25', Quantity::format(2.25));
        $this->assertSame('1.500', Quantity::format(1500));
        $this->assertSame('0,8 kg', Quantity::format(0.8, 'kg'));
    }
}
