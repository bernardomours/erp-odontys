<?php

namespace Tests\Feature;

use App\Livewire\Orcamentos\Create as OrcamentoCreate;
use App\Livewire\Orcamentos\Edit as OrcamentoEdit;
use App\Livewire\Orcamentos\Index as OrcamentoIndex;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\Procedure;
use App\Models\Revenue;
use App\Models\ToothRecord;
use App\Models\TreatmentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrcamentoTest extends TestCase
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

    private function procedimento(string $nome, float $preco, ?Clinic $clinic = null): Procedure
    {
        return Procedure::create([
            'clinic_id' => ($clinic ?? $this->clinic)->id,
            'name' => $nome,
            'base_price' => $preco,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);
    }

    /** @param array<int, array<string, mixed>> $itens */
    private function orcamento(array $itens, float $desconto = 0, ?string $validoAte = null): TreatmentPlan
    {
        $plan = TreatmentPlan::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'number' => TreatmentPlan::nextNumberFor($this->clinic->id),
            'status' => 'draft',
            'valid_until' => $validoAte,
            'discount_amount' => $desconto,
        ]);

        foreach ($itens as $item) {
            $plan->items()->create(array_merge([
                'clinic_id' => $this->clinic->id,
                'description' => 'Procedimento',
                'quantity' => 1,
            ], $item, [
                'total' => ($item['quantity'] ?? 1) * $item['unit_price'],
            ]));
        }

        $plan->recalculateTotals();

        return $plan->fresh();
    }

    // ---------------------------------------------------------------- Totais

    public function test_total_e_a_soma_dos_itens_menos_o_desconto(): void
    {
        $plan = $this->orcamento([
            ['unit_price' => 350, 'quantity' => 2],
            ['unit_price' => 180],
        ], desconto: 80);

        $this->assertSame('880.00', $plan->items_total);
        $this->assertSame('800.00', $plan->total_amount);
    }

    public function test_total_recalcula_quando_um_item_sai(): void
    {
        $plan = $this->orcamento([
            ['unit_price' => 300],
            ['unit_price' => 200],
        ]);

        $plan->items->last()->delete();
        $plan->recalculateTotals();

        $this->assertSame('300.00', $plan->fresh()->total_amount);
    }

    /**
     * Congelar o preço no item é a razão de `unit_price` existir em vez de um join com o
     * catálogo: reajustar a tabela não pode mudar o que foi apresentado ao paciente.
     */
    public function test_reajuste_no_catalogo_nao_mexe_em_orcamento_ja_feito(): void
    {
        $procedure = $this->procedimento('Restauração', 300);

        $plan = $this->orcamento([
            ['procedure_id' => $procedure->id, 'description' => 'Restauração', 'unit_price' => 300],
        ]);

        $procedure->update(['base_price' => 450]);

        $this->assertSame('300.00', $plan->fresh()->items->first()->unit_price);
        $this->assertSame('300.00', $plan->fresh()->total_amount);
    }

    // ---------------------------------------------------------------- Aprovação

    public function test_aprovar_gera_entrada_parcelada_que_fecha_com_o_total(): void
    {
        $plan = $this->orcamento([['unit_price' => 1200]]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->call('openApproval')
            ->set('payment_condition', 'installment')
            ->set('installments', 6)
            ->call('aprovar')
            ->assertHasNoErrors();

        $plan->refresh();

        $this->assertTrue($plan->isApproved());
        $this->assertNotNull($plan->approved_at);
        $this->assertNotNull($plan->revenue_id);

        $revenue = $plan->revenue;

        $this->assertSame(6, $revenue->installments()->count());
        $this->assertSame(1200.0, (float) $revenue->installments()->sum('amount'));
        $this->assertSame($this->customer->id, $revenue->customer_id);
    }

    /**
     * 100/3 não divide exato — a sobra fecha na última parcela. O orçamento usa o mesmo
     * InstallmentPlan das Entradas, então herda a regra; o teste garante que não passou a
     * usar outra conta pelo caminho.
     */
    public function test_aprovar_com_valor_que_nao_divide_exato_ainda_fecha_o_total(): void
    {
        $plan = $this->orcamento([['unit_price' => 100]]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->call('openApproval')
            ->set('payment_condition', 'installment')
            ->set('installments', 3)
            ->call('aprovar');

        $this->assertSame(100.0, (float) $plan->fresh()->revenue->installments()->sum('amount'));
    }

    public function test_aprovar_duas_vezes_nao_gera_duas_entradas(): void
    {
        $plan = $this->orcamento([['unit_price' => 500]]);

        $componente = Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->call('openApproval')
            ->call('aprovar');

        $this->assertSame(1, Revenue::count());

        $componente->call('aprovar')->assertForbidden();

        $this->assertSame(1, Revenue::count());
    }

    public function test_orcamento_aprovado_nao_pode_ter_valores_editados(): void
    {
        $plan = $this->orcamento([['unit_price' => 500]]);
        $plan->update(['status' => 'approved', 'approved_at' => now()]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->set('itens', [['description' => 'Outra coisa', 'quantity' => 1, 'unit_price' => 9999]])
            ->call('save')
            ->assertForbidden();

        $this->assertSame('500.00', $plan->fresh()->total_amount);
    }

    public function test_orcamento_sem_valor_nao_e_aprovado(): void
    {
        $plan = $this->orcamento([['unit_price' => 0]]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->call('openApproval')
            ->call('aprovar')
            ->assertHasErrors('approval');

        $this->assertSame(0, Revenue::count());
    }

    // ---------------------------------------------------------------- Desconto

    /** Desconto maior que a soma geraria uma entrada negativa e envenenaria o fluxo de caixa. */
    public function test_desconto_maior_que_a_soma_dos_itens_e_recusado(): void
    {
        $plan = $this->orcamento([['unit_price' => 300]]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->set('discount_amount', 500)
            ->call('save')
            ->assertHasErrors('discount_amount');

        $this->assertSame('300.00', $plan->fresh()->total_amount);
    }

    // ---------------------------------------------------------------- Validade

    public function test_orcamento_vencido_aparece_como_vencido_sem_nada_ter_rodado(): void
    {
        $plan = $this->orcamento([['unit_price' => 300]], validoAte: now()->subDay()->toDateString());

        $this->assertTrue($plan->isExpired());
        $this->assertSame('expired', $plan->effectiveStatus());
        // O banco continua com 'draft': "vencido" é derivado da data, não persistido.
        $this->assertSame('draft', $plan->status);
    }

    public function test_orcamento_aprovado_nao_vence(): void
    {
        $plan = $this->orcamento([['unit_price' => 300]], validoAte: now()->subDay()->toDateString());
        $plan->update(['status' => 'approved']);

        $this->assertFalse($plan->fresh()->isExpired());
    }

    // ---------------------------------------------------------------- Odontograma

    public function test_faces_a_tratar_viram_itens_do_orcamento(): void
    {
        $procedure = $this->procedimento('Restauração', 280);

        ToothRecord::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'procedure_id' => $procedure->id,
            'tooth_number' => '26',
            'surface' => 'oclusal',
            'status' => 'planned',
        ]);

        // Face já tratada não é pendência.
        ToothRecord::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'tooth_number' => '11',
            'surface' => 'vestibular',
            'status' => 'done',
        ]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoCreate::class, ['customer' => $this->customer->id])
            ->set('customer_id', $this->customer->id)
            ->assertSee('Dente 26')
            ->assertDontSee('Dente 11')
            ->set('pendenciasSelecionadas', ['26:oclusal'])
            ->call('importarPendencias')
            ->assertSet('itens.1.tooth_number', '26')
            ->assertSet('itens.1.unit_price', 280.0);
    }

    /**
     * O estado de uma face é o registro mais recente dela — uma face que já foi tratada
     * depois de marcada não pode voltar como pendência.
     */
    public function test_pendencia_considera_apenas_o_registro_mais_recente_da_face(): void
    {
        foreach (['planned', 'done'] as $status) {
            ToothRecord::create([
                'clinic_id' => $this->clinic->id,
                'customer_id' => $this->customer->id,
                'user_id' => $this->user->id,
                'tooth_number' => '36',
                'surface' => 'mesial',
                'status' => $status,
            ]);
        }

        Livewire::actingAs($this->user)
            ->test(OrcamentoCreate::class, ['customer' => $this->customer->id])
            ->assertDontSee('Dente 36');
    }

    // ---------------------------------------------------------------- Segurança

    /** procedure_id vem do array de itens, que é propriedade pública. */
    public function test_procedimento_de_outra_clinica_nao_entra_no_item(): void
    {
        $alheio = $this->procedimento('Alheio', 900, Clinic::factory()->create());

        $plan = $this->orcamento([['unit_price' => 100]]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->set('itens', [[
                'procedure_id' => $alheio->id,
                'description' => 'Tentativa',
                'quantity' => 1,
                'unit_price' => 100,
            ]])
            ->call('save')
            ->assertHasNoErrors();

        // A linha entra (o texto é livre), mas sem amarrar no procedimento de outra clínica.
        $this->assertNull($plan->fresh()->items->first()->procedure_id);
    }

    public function test_dente_invalido_nao_e_gravado(): void
    {
        $plan = $this->orcamento([['unit_price' => 100]]);

        Livewire::actingAs($this->user)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->set('itens', [[
                'description' => 'Tentativa',
                'tooth_number' => '99',
                'surface' => 'sql',
                'quantity' => 1,
                'unit_price' => 100,
            ]])
            ->call('save');

        $item = $plan->fresh()->items->first();

        $this->assertNull($item->tooth_number);
        $this->assertNull($item->surface);
    }

    public function test_orcamento_de_outra_clinica_devolve_403(): void
    {
        $outraClinica = Clinic::factory()->create();
        $intruso = User::factory()->create(['clinic_id' => $outraClinica->id]);

        $plan = $this->orcamento([['unit_price' => 300]]);

        Livewire::actingAs($intruso)
            ->test(OrcamentoEdit::class, ['treatmentPlan' => $plan])
            ->assertForbidden();

        $this->actingAs($intruso)->get("/orcamentos/{$plan->id}.pdf")->assertForbidden();
    }

    public function test_clinica_sem_modulo_financeiro_nao_acessa_orcamentos(): void
    {
        $semFinanceiro = Clinic::factory()->withoutFinancial()->create();
        $user = User::factory()->create(['clinic_id' => $semFinanceiro->id]);

        Livewire::actingAs($user)->test(OrcamentoIndex::class)->assertForbidden();
        Livewire::actingAs($user)->test(OrcamentoCreate::class)->assertForbidden();
    }

    public function test_pdf_do_orcamento_gera(): void
    {
        $plan = $this->orcamento([
            ['description' => 'Restauração', 'tooth_number' => '26', 'surface' => 'oclusal', 'unit_price' => 350],
        ], desconto: 50);

        $response = $this->actingAs($this->user)->get("/orcamentos/{$plan->id}.pdf");

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    // ---------------------------------------------------------------- Numeração

    public function test_numeracao_e_sequencial_dentro_de_cada_clinica(): void
    {
        $this->orcamento([['unit_price' => 100]]);
        $segundo = $this->orcamento([['unit_price' => 100]]);

        $this->assertSame(1, TreatmentPlan::orderBy('id')->first()->number);
        $this->assertSame(2, $segundo->number);

        // Outra clínica recomeça do 1 — é o número que o paciente vê no documento.
        $outraClinica = Clinic::factory()->create();

        $this->assertSame(1, TreatmentPlan::nextNumberFor($outraClinica->id));
    }
}
