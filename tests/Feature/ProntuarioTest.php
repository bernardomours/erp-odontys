<?php

namespace Tests\Feature;

use App\Livewire\Clientes\Prontuario\Odontograma;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\Procedure;
use App\Models\ToothRecord;
use App\Models\User;
use App\Support\Dentition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProntuarioTest extends TestCase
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

    private function makeCustomer(?Clinic $clinic = null, array $attributes = []): Customer
    {
        return Customer::factory()->create(array_merge([
            'clinic_id' => ($clinic ?? $this->clinic)->id,
            'name' => 'Paciente Teste',
        ], $attributes));
    }

    public function test_prontuario_abre_para_paciente_da_propria_clinica(): void
    {
        $customer = $this->makeCustomer();

        $this->actingAs($this->user)
            ->get(route('clientes.show', $customer))
            ->assertOk()
            ->assertSee('Paciente Teste');
    }

    public function test_prontuario_de_paciente_de_outra_clinica_devolve_403(): void
    {
        $outra = $this->makeCustomer(Clinic::factory()->create());

        $this->actingAs($this->user)
            ->get(route('clientes.show', $outra))
            ->assertForbidden();
    }

    public function test_registrar_face_marca_o_estado_no_odontograma(): void
    {
        $customer = $this->makeCustomer();

        Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $customer->id])
            ->call('selecionar', '16', 'oclusal')
            ->set('status', 'planned')
            ->set('notes', 'Cárie oclusal')
            ->call('registrar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tooth_records', [
            'customer_id' => $customer->id,
            'clinic_id' => $this->clinic->id,
            'user_id' => $this->user->id,
            'tooth_number' => '16',
            'surface' => 'oclusal',
            'status' => 'planned',
        ]);
    }

    /**
     * O ponto de ter tabela em vez de um JSON: mudar o estado de uma face não apaga o que
     * havia antes. É registro clínico — o histórico tem que ficar.
     */
    public function test_registrar_de_novo_troca_o_estado_mas_preserva_o_historico(): void
    {
        $customer = $this->makeCustomer();

        $component = Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $customer->id]);

        $component->call('selecionar', '16', 'oclusal')
            ->set('status', 'planned')
            ->call('registrar');

        $component->call('selecionar', '16', 'oclusal')
            ->set('status', 'done')
            ->call('registrar');

        $registros = ToothRecord::where('customer_id', $customer->id)
            ->where('tooth_number', '16')
            ->where('surface', 'oclusal')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $registros, 'Os dois eventos precisam continuar no histórico.');
        $this->assertSame('planned', $registros->first()->status);
        $this->assertSame('done', $registros->last()->status);

        // E o estado corrente da face é o mais recente.
        $estado = Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $customer->id])
            ->instance()
            ->statusPorFace;

        $this->assertSame('done', $estado['16:oclusal']);
    }

    public function test_marcar_como_tratado_preenche_a_data_de_realizacao(): void
    {
        $customer = $this->makeCustomer();

        Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $customer->id])
            ->call('selecionar', '21', 'vestibular')
            ->set('status', 'done')
            ->call('registrar');

        $this->assertSame(
            now()->toDateString(),
            ToothRecord::where('customer_id', $customer->id)->first()->performed_at->toDateString()
        );
    }

    public function test_dente_invalido_e_recusado(): void
    {
        $customer = $this->makeCustomer();

        Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $customer->id])
            ->call('selecionar', '99', 'oclusal')
            ->assertStatus(422);
    }

    public function test_face_invalida_e_recusada(): void
    {
        $customer = $this->makeCustomer();

        Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $customer->id])
            ->call('selecionar', '16', 'inventada')
            ->assertStatus(422);
    }

    public function test_status_invalido_e_recusado(): void
    {
        $customer = $this->makeCustomer();

        Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $customer->id])
            ->call('selecionar', '16', 'oclusal')
            ->set('status', 'qualquer-coisa')
            ->call('registrar')
            ->assertHasErrors('status');

        $this->assertDatabaseCount('tooth_records', 0);
    }

    /**
     * procedure_id é propriedade pública do Livewire — um id de outra clínica não pode
     * atravessar pro registro clínico.
     */
    public function test_procedimento_de_outra_clinica_nao_e_gravado(): void
    {
        $customer = $this->makeCustomer();

        $procedureDeOutraClinica = Procedure::create([
            'clinic_id' => Clinic::factory()->create()->id,
            'name' => 'Procedimento alheio',
            'base_price' => 100,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $customer->id])
            ->call('selecionar', '16', 'oclusal')
            ->set('status', 'planned')
            ->set('procedure_id', $procedureDeOutraClinica->id)
            ->call('registrar');

        $this->assertNull(ToothRecord::where('customer_id', $customer->id)->first()->procedure_id);
    }

    public function test_crianca_abre_na_denticao_decidua_e_adolescente_na_permanente(): void
    {
        $crianca = $this->makeCustomer(attributes: ['birth_date' => now()->subYears(4)]);
        $adolescente = $this->makeCustomer(attributes: ['birth_date' => now()->subYears(16)]);

        $this->assertSame(Dentition::DECIDUOUS, $crianca->suggestedDentition());

        // 16 anos é menor de idade, mas a dentição permanente já está completa — por isso a
        // sugestão da arcada não pode sair de isMinor().
        $this->assertTrue($adolescente->isMinor());
        $this->assertSame(Dentition::PERMANENT, $adolescente->suggestedDentition());
    }

    public function test_odontograma_de_paciente_de_outra_clinica_devolve_403(): void
    {
        $outra = $this->makeCustomer(Clinic::factory()->create());

        Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $outra->id])
            ->assertForbidden();
    }
}
