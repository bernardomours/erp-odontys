<?php

namespace Tests\Feature;

use App\Livewire\Clientes\Prontuario\Historico;
use App\Livewire\Clientes\Prontuario\Odontograma;
use App\Models\Clinic;
use App\Models\Customer;
use App\Models\PatientSchedule;
use App\Models\Procedure;
use App\Models\ToothRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * O histórico clínico mostra tudo que aconteceu com o paciente.
 *
 * Ele listava só `PatientSchedule`, e o odontograma grava `ToothRecord` — duas
 * tabelas que não se conversavam. Quem atendia sem passar pela agenda (o
 * encaixe do dia a dia) marcava o dente como tratado e não via nada no
 * prontuário. Foi o relato de uma dentista usando o sistema.
 */
class HistoricoClinicoTest extends TestCase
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

    private function procedimento(string $nome = 'Restauração'): Procedure
    {
        return Procedure::create([
            'clinic_id' => $this->clinic->id,
            'name' => $nome,
            'base_price' => 150,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);
    }

    private function marcarDenteTratado(array $extra = []): ToothRecord
    {
        return ToothRecord::create(array_merge([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'tooth_number' => '51',
            'surface' => 'vestibular',
            'status' => 'done',
            'performed_at' => now()->toDateString(),
        ], $extra));
    }

    public function test_procedimento_marcado_no_odontograma_aparece_no_historico(): void
    {
        $this->marcarDenteTratado(['procedure_id' => $this->procedimento('Restauração RRC')->id]);

        Livewire::actingAs($this->user)
            ->test(Historico::class, ['customerId' => $this->customer->id])
            ->assertSee('Restauração RRC')
            ->assertSee('dente 51')
            ->assertSee('Odontograma');
    }

    public function test_fluxo_real_marcar_no_odontograma_e_ver_no_historico(): void
    {
        // O caminho que a dentista faz: clica na face, marca como tratado,
        // e espera ver no prontuário.
        $procedimento = $this->procedimento('Limpeza');

        Livewire::actingAs($this->user)
            ->test(Odontograma::class, ['customerId' => $this->customer->id])
            ->call('selecionar', '51', 'vestibular')
            ->set('procedure_id', $procedimento->id)
            ->set('status', 'done')
            ->set('notes', 'Profilaxia completa')
            ->call('registrar')
            ->assertHasNoErrors();

        Livewire::actingAs($this->user)
            ->test(Historico::class, ['customerId' => $this->customer->id])
            ->assertSee('Limpeza')
            ->assertSee('Profilaxia completa');
    }

    public function test_marcacao_a_tratar_fica_fora_do_historico(): void
    {
        /*
         * "A tratar" é plano, não procedimento feito — já tem lugar no
         * odontograma e no orçamento. No histórico, encheria o prontuário de
         * idas e vindas de planejamento.
         */
        $this->marcarDenteTratado([
            'status' => 'planned',
            'performed_at' => null,
            'procedure_id' => $this->procedimento('Canal planejado')->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(Historico::class, ['customerId' => $this->customer->id])
            ->assertDontSee('Canal planejado')
            ->assertSee('ainda não tem atendimentos nem procedimentos');
    }

    public function test_atendimento_e_odontograma_saem_na_mesma_ordem_cronologica(): void
    {
        PatientSchedule::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'procedure_id' => $this->procedimento('Consulta antiga')->id,
            'schedule_date' => now()->subDays(10),
            'duration_minutes' => 30,
            'status' => 'Completed',
        ]);

        $this->marcarDenteTratado([
            'performed_at' => now()->toDateString(),
            'procedure_id' => $this->procedimento('Restauração de hoje')->id,
        ]);

        $linha = Livewire::actingAs($this->user)
            ->test(Historico::class, ['customerId' => $this->customer->id])
            ->instance()
            ->linhaDoTempo;

        $this->assertCount(2, $linha);
        // Mais recente primeiro: a marcação de hoje vem antes da consulta de
        // dez dias atrás.
        $this->assertSame('dente', $linha->first()['tipo']);
        $this->assertSame('atendimento', $linha->last()['tipo']);
    }

    public function test_registro_sem_data_de_execucao_nao_some_da_lista(): void
    {
        // Sem `performed_at` o item ficaria com data nula e cairia para o fim
        // da ordenação — ou sumiria. A data de registro é o fallback.
        $registro = $this->marcarDenteTratado([
            'performed_at' => null,
            'procedure_id' => $this->procedimento('Sem data')->id,
        ]);

        $linha = Livewire::actingAs($this->user)
            ->test(Historico::class, ['customerId' => $this->customer->id])
            ->instance()
            ->linhaDoTempo;

        $this->assertCount(1, $linha);
        $this->assertNotNull($linha->first()['data']);
        $this->assertSame(
            $registro->created_at->toDateString(),
            $linha->first()['data']->toDateString(),
        );
    }

    public function test_historico_de_paciente_de_outra_clinica_e_barrado(): void
    {
        $outra = Clinic::factory()->create();
        $alheio = Customer::factory()->create(['clinic_id' => $outra->id]);

        Livewire::actingAs($this->user)
            ->test(Historico::class, ['customerId' => $alheio->id])
            ->assertForbidden();
    }

    public function test_historico_nao_mostra_dente_de_outro_paciente(): void
    {
        $outro = Customer::factory()->create(['clinic_id' => $this->clinic->id]);

        ToothRecord::create([
            'clinic_id' => $this->clinic->id,
            'customer_id' => $outro->id,
            'user_id' => $this->user->id,
            'tooth_number' => '11',
            'surface' => 'oclusal',
            'status' => 'done',
            'performed_at' => now()->toDateString(),
            'procedure_id' => $this->procedimento('Do outro paciente')->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(Historico::class, ['customerId' => $this->customer->id])
            ->assertDontSee('Do outro paciente');
    }
}
