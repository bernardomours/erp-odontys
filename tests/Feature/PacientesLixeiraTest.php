<?php

namespace Tests\Feature;

use App\Livewire\Clientes\Index;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\PatientSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Inativar, mandar pra lixeira e restaurar pacientes — só o responsável pela clínica, e
 * nunca exclusão definitiva.
 */
class PacientesLixeiraTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private User $responsavel;
    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create();
        $this->responsavel = User::factory()->create(['clinic_id' => $this->clinic->id, 'role' => 'clinic_admin']);
        $this->operador = User::factory()->create(['clinic_id' => $this->clinic->id, 'role' => 'operator']);
    }

    private function paciente(array $atributos = []): Customer
    {
        return Customer::factory()->create(array_merge(['clinic_id' => $this->clinic->id], $atributos));
    }

    // ------------------------------------------------------------------ Lixeira

    public function test_responsavel_manda_pacientes_para_a_lixeira(): void
    {
        $a = $this->paciente();
        $b = $this->paciente();

        Livewire::actingAs($this->responsavel)
            ->test(Index::class)
            ->set('selecionados', [(string) $a->id, (string) $b->id])
            ->call('moverParaLixeira')
            ->assertSet('selecionados', []);

        // Soft delete: some da circulação, mas o registro fica.
        $this->assertSoftDeleted($a);
        $this->assertSoftDeleted($b);
        $this->assertSame($this->responsavel->id, Customer::withTrashed()->find($a->id)->deleted_by);
    }

    public function test_restaurar_traz_o_paciente_de_volta_e_limpa_o_autor(): void
    {
        $paciente = $this->paciente();
        $paciente->moveToTrash($this->responsavel);

        Livewire::actingAs($this->responsavel)
            ->test(Index::class)
            ->set('situacao', 'lixeira')
            ->call('restaurarUm', $paciente->id);

        $this->assertNotSoftDeleted($paciente);
        $this->assertNull($paciente->fresh()->deleted_by);
    }

    /**
     * Prontuário tem guarda obrigatória: exclusão definitiva não existe no app, nem pra
     * responsável, nem pra admin da plataforma.
     */
    public function test_ninguem_pode_excluir_definitivamente(): void
    {
        $paciente = $this->paciente();
        $admin = User::factory()->create(['clinic_id' => null, 'role' => 'admin']);

        $this->assertFalse($this->responsavel->can('forceDelete', $paciente));
        $this->assertFalse($admin->can('forceDelete', $paciente));
    }

    /**
     * Um horário marcado continuaria ocupando a agenda de alguém, apontando pra um paciente
     * que ninguém consegue mais selecionar. Esse fica de fora; o resto do lote segue.
     */
    public function test_paciente_com_atendimento_marcado_nao_vai_para_a_lixeira(): void
    {
        $comAgenda = $this->paciente(['name' => 'Paciente Agendado']);
        $semAgenda = $this->paciente();

        PatientSchedule::create([
            'clinic_id' => $this->clinic->id,
            'user_id' => $this->responsavel->id,
            'customer_id' => $comAgenda->id,
            'schedule_date' => now()->addDays(3)->setTime(10, 0),
            'duration_minutes' => 30,
            'status' => 'Scheduled',
        ]);

        Livewire::actingAs($this->responsavel)
            ->test(Index::class)
            ->set('selecionados', [(string) $comAgenda->id, (string) $semAgenda->id])
            ->call('moverParaLixeira')
            // O aviso tem que dizer quem ficou de fora, senão parece que o lote todo foi.
            ->assertSee('têm atendimento marcado: Paciente Agendado');

        $this->assertNotSoftDeleted($comAgenda);
        $this->assertSoftDeleted($semAgenda);
    }

    public function test_atendimento_ja_realizado_nao_bloqueia_a_lixeira(): void
    {
        $paciente = $this->paciente();

        PatientSchedule::create([
            'clinic_id' => $this->clinic->id,
            'user_id' => $this->responsavel->id,
            'customer_id' => $paciente->id,
            'schedule_date' => now()->subDays(10)->setTime(10, 0),
            'duration_minutes' => 30,
            'status' => 'Completed',
        ]);

        Livewire::actingAs($this->responsavel)
            ->test(Index::class)
            ->set('selecionados', [(string) $paciente->id])
            ->call('moverParaLixeira');

        $this->assertSoftDeleted($paciente);
    }

    // ------------------------------------------------------------------ Inativar

    public function test_inativar_e_reativar(): void
    {
        $paciente = $this->paciente(['is_active' => true]);

        Livewire::actingAs($this->responsavel)
            ->test(Index::class)
            ->set('selecionados', [(string) $paciente->id])
            ->call('inativar');

        $this->assertFalse($paciente->fresh()->is_active);

        Livewire::actingAs($this->responsavel)
            ->test(Index::class)
            ->set('situacao', 'inativos')
            ->set('selecionados', [(string) $paciente->id])
            ->call('reativar');

        $this->assertTrue($paciente->fresh()->is_active);
    }

    /** Inativo não aparece pra novo agendamento — é o que dá sentido a "inativar". */
    public function test_paciente_inativo_nao_aparece_na_busca_de_agendamento(): void
    {
        $this->paciente(['name' => 'Joana Ativa', 'is_active' => true]);
        $this->paciente(['name' => 'Joana Inativa', 'is_active' => false]);

        Livewire::actingAs($this->responsavel)
            ->test(\App\Livewire\Agendamentos\Create::class)
            ->set('customerSearch', 'Joana')
            ->assertSee('Joana Ativa')
            ->assertDontSee('Joana Inativa');
    }

    // ------------------------------------------------------------------ Quem pode

    /** As caixas nem aparecem pro operador — mas a trava é no servidor. */
    public function test_operador_nao_consegue_excluir_nem_inativar(): void
    {
        $paciente = $this->paciente();

        Livewire::actingAs($this->operador)
            ->test(Index::class)
            ->set('selecionados', [(string) $paciente->id])
            ->call('moverParaLixeira')
            ->assertForbidden();

        Livewire::actingAs($this->operador)
            ->test(Index::class)
            ->set('selecionados', [(string) $paciente->id])
            ->call('inativar')
            ->assertForbidden();

        $this->assertNotSoftDeleted($paciente);
        $this->assertTrue($paciente->fresh()->is_active);
    }

    public function test_operador_nao_ve_a_lixeira(): void
    {
        Livewire::actingAs($this->operador)
            ->test(Index::class)
            ->set('situacao', 'lixeira')
            ->assertSet('situacao', 'ativos');
    }

    /**
     * `selecionados` vem do navegador. Um id de outra clínica colocado lá por request forjada
     * não pode ser tocado — ele nem volta da query, que já nasce limitada à clínica.
     */
    public function test_nao_mexe_em_paciente_de_outra_clinica(): void
    {
        $alheio = Customer::factory()->create(['clinic_id' => Clinic::factory()->create()->id]);

        Livewire::actingAs($this->responsavel)
            ->test(Index::class)
            ->set('selecionados', [(string) $alheio->id])
            ->call('moverParaLixeira');

        $this->assertNotSoftDeleted($alheio);
    }

    // ------------------------------------------------------------------ Histórico

    /**
     * O efeito colateral que o soft delete causaria: relações escondem o paciente excluído, e
     * a agenda lê `$appointment->customer->name` direto. Sem `withTrashed`, isso quebra.
     */
    public function test_agenda_continua_abrindo_com_paciente_na_lixeira(): void
    {
        $paciente = $this->paciente(['name' => 'Paciente Antigo']);

        $agendamento = PatientSchedule::create([
            'clinic_id' => $this->clinic->id,
            'user_id' => $this->responsavel->id,
            'customer_id' => $paciente->id,
            'schedule_date' => now()->startOfWeek()->setTime(9, 0),
            'duration_minutes' => 30,
            'status' => 'Completed',
        ]);

        $paciente->moveToTrash($this->responsavel);

        $this->assertSame('Paciente Antigo', $agendamento->fresh()->customer->name);

        Livewire::actingAs($this->responsavel)
            ->test(\App\Livewire\Agendamentos\Index::class, ['professionalId' => $this->responsavel->id])
            ->assertOk()
            ->assertSee('Paciente Antigo');
    }
}
