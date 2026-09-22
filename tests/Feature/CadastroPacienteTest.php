<?php

namespace Tests\Feature;

use App\Livewire\Clientes\Create;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Nasceu de um 500 em produção: "Data too long for column 'zip_code'".
 *
 * O SQLite dos testes **não reproduz** o erro — ele ignora o tamanho do varchar. Por isso os
 * testes checam o valor gravado (8 dígitos), que é o que o MySQL em modo strict exige.
 */
class CadastroPacienteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $clinic = Clinic::factory()->create();
        $this->user = User::factory()->create(['clinic_id' => $clinic->id]);
    }

    private function preencher(array $sobrescrever = [])
    {
        $dados = array_merge([
            'name' => 'Maria da Silva',
            'cpf_cnpj' => '062.607.933-08',
            'birth_date' => '1990-12-16',
            'phone' => '(84) 99999-9999',
            'zip_code' => '59633-760',
            'street' => 'Rua Celso Costa Rego',
            'number' => '290',
            'neighborhood' => 'Alto do Sumaré',
            'city' => 'Mossoró',
            'state' => 'RN',
        ], $sobrescrever);

        $componente = Livewire::actingAs($this->user)->test(Create::class);

        foreach ($dados as $campo => $valor) {
            $componente->set($campo, $valor);
        }

        return $componente;
    }

    /** O caso real: o CEP chega com máscara (9 caracteres) numa coluna varchar(8). */
    public function test_cep_com_mascara_e_gravado_so_com_digitos(): void
    {
        $this->preencher()
            ->call('nextStep')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('59633760', Customer::first()->zip_code);
    }

    public function test_cep_invalido_vira_erro_no_campo_e_nao_500(): void
    {
        $this->preencher(['zip_code' => '5963'])
            ->call('nextStep')
            ->call('save')
            ->assertHasErrors('zip_code');

        $this->assertSame(0, Customer::count());
    }

    /** `state` também é varchar(2): nome do estado por extenso estouraria igual ao CEP. */
    public function test_estado_por_extenso_vira_erro_no_campo(): void
    {
        $this->preencher(['state' => 'Rio Grande do Norte'])
            ->call('nextStep')
            ->call('save')
            ->assertHasErrors('state');
    }

    /**
     * No mesmo 500 a data chegou como 0004-12-16. Sem limite, a idade calculada passava de
     * 2 mil anos e o passo de responsável legal era pulado sem ninguém perceber.
     */
    public function test_ano_de_nascimento_absurdo_e_recusado(): void
    {
        $this->preencher(['birth_date' => '0004-12-16'])
            ->call('nextStep')
            ->assertHasErrors('birth_date');
    }

    public function test_nascimento_no_futuro_e_recusado(): void
    {
        $this->preencher(['birth_date' => now()->addDay()->format('Y-m-d')])
            ->call('nextStep')
            ->assertHasErrors('birth_date');
    }

    // ------------------------------------------------------------ CPF único por clínica

    /**
     * O segundo 500 de produção: o CPF era único na plataforma inteira. A mesma pessoa não
     * podia ser paciente em duas clínicas — e a falha contava à clínica B que ela é paciente
     * em outra.
     */
    public function test_mesmo_cpf_pode_ser_paciente_em_outra_clinica(): void
    {
        $outraClinica = Clinic::factory()->create();

        Customer::factory()->create([
            'clinic_id' => $outraClinica->id,
            'cpf_cnpj' => '062.607.933-08',
        ]);

        $this->preencher()
            ->call('nextStep')
            ->assertHasNoErrors('cpf_cnpj')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, Customer::where('cpf_cnpj', '062.607.933-08')->count());
    }

    /** Dentro da mesma clínica continua único — mas como erro no campo, não 500. */
    public function test_cpf_repetido_na_mesma_clinica_vira_erro_no_campo(): void
    {
        Customer::factory()->create([
            'clinic_id' => $this->user->clinic_id,
            'cpf_cnpj' => '062.607.933-08',
        ]);

        $this->preencher()
            ->call('nextStep')
            ->assertHasErrors('cpf_cnpj')
            ->assertSet('currentStep', 1);

        $this->assertSame(1, Customer::count());
    }

    /**
     * Paciente excluído (SoftDeletes) continua no índice. A validação precisa enxergá-lo,
     * senão passa na tela e estoura no banco.
     */
    public function test_cpf_de_paciente_excluido_e_barrado_na_validacao_e_nao_no_banco(): void
    {
        Customer::factory()->create([
            'clinic_id' => $this->user->clinic_id,
            'cpf_cnpj' => '062.607.933-08',
        ])->delete();

        $this->preencher()
            ->call('nextStep')
            ->assertHasErrors('cpf_cnpj');
    }

    /** CPF trocado por request forjada entre os passos: o save revalida e volta ao passo 1. */
    public function test_save_revalida_o_cpf_e_volta_ao_passo_certo(): void
    {
        Customer::factory()->create([
            'clinic_id' => $this->user->clinic_id,
            'cpf_cnpj' => '111.111.111-11',
        ]);

        $this->preencher()
            ->call('nextStep')
            ->set('cpf_cnpj', '111.111.111-11')
            ->call('save')
            ->assertHasErrors('cpf_cnpj')
            ->assertSet('currentStep', 1);
    }

    public function test_mesma_distribuidora_pode_atender_duas_clinicas(): void
    {
        $outraClinica = Clinic::factory()->create();

        Supplier::create([
            'clinic_id' => $outraClinica->id,
            'name' => 'Dental Sul',
            'cpf_cnpj' => '12.345.678/0001-99',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Fornecedores\Create::class)
            ->set('name', 'Dental Sul')
            ->set('cpf_cnpj', '12.345.678/0001-99')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, Supplier::where('cpf_cnpj', '12.345.678/0001-99')->count());
    }

    /** A normalização mora no model, então cobre também quem não passa por esta tela. */
    public function test_fornecedor_e_clinica_tambem_normalizam_o_cep(): void
    {
        $supplier = Supplier::create([
            'clinic_id' => $this->user->clinic_id,
            'name' => 'Dental Sul',
            'zip_code' => '01001-000',
            'is_active' => true,
        ]);

        $this->assertSame('01001000', $supplier->fresh()->zip_code);

        $clinic = Clinic::factory()->create(['zip_code' => '59633-760']);

        $this->assertSame('59633760', $clinic->fresh()->zip_code);
    }
}
