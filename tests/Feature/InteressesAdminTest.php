<?php

namespace Tests\Feature;

use App\Filament\Resources\Clinics\Pages\CreateClinics;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Clinic;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * O funil de interesses no /admin: o que chega da landing e o caminho até virar clínica.
 */
class InteressesAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['clinic_id' => null, 'role' => 'admin']);
    }

    private function lead(array $atributos = []): Lead
    {
        return Lead::forceCreate(array_merge([
            'name' => 'Clínica Sorriso',
            'email' => 'contato@sorriso.com',
            'phone' => '11999998888',
            'plano' => 'Completo',
            'periodo' => 'Anual',
            'status' => 'new',
        ], $atributos));
    }

    public function test_admin_ve_os_interesses_recebidos(): void
    {
        $this->lead();

        Livewire::actingAs($this->admin)
            ->test(ListLeads::class)
            ->assertOk()
            ->assertSee('Clínica Sorriso')
            ->assertSee('contato@sorriso.com');
    }

    public function test_marcar_contato_carimba_a_data(): void
    {
        $lead = $this->lead();

        Livewire::actingAs($this->admin)
            ->test(ListLeads::class)
            ->callAction(TestAction::make('contatar')->table($lead));

        $lead->refresh();

        $this->assertSame('contacted', $lead->status);
        $this->assertNotNull($lead->contacted_at);
    }

    public function test_descartar_e_reabrir(): void
    {
        $lead = $this->lead();

        Livewire::actingAs($this->admin)
            ->test(ListLeads::class)
            ->callAction(TestAction::make('descartar')->table($lead));

        $this->assertSame('discarded', $lead->fresh()->status);

        // Descartado sai da aba padrão ("A atender") — reabrir é feito pela aba própria.
        Livewire::actingAs($this->admin)
            ->test(ListLeads::class)
            ->set('activeTab', 'descartados')
            ->callAction(TestAction::make('reabrir')->table($lead));

        $this->assertSame('new', $lead->fresh()->status);
    }

    /** O ciclo que o CLAUDE.md descreve: o lead vira clínica quando o contrato fecha. */
    public function test_fechar_contrato_cria_a_clinica_e_amarra_o_lead(): void
    {
        $lead = $this->lead();

        Livewire::actingAs($this->admin)
            ->withQueryParams(['lead' => $lead->id])
            ->test(CreateClinics::class)
            // O nome vem preenchido do lead; o resto o admin completa.
            ->assertFormSet(['name' => 'Clínica Sorriso'])
            ->fillForm([
                'name' => 'Clínica Sorriso',
                'tax_id' => '12345678000199',
                'zip_code' => '01001000',
                'street' => 'Praça da Sé',
                'number' => '100',
                'neighborhood' => 'Sé',
                'city' => 'São Paulo',
                'state' => 'SP',
                'signature_status' => 'active',
                'expires_at' => now()->addYear()->format('Y-m-d'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $clinic = Clinic::where('name', 'Clínica Sorriso')->first();
        $lead->refresh();

        $this->assertNotNull($clinic);
        $this->assertSame('converted', $lead->status);
        $this->assertSame($clinic->id, $lead->clinic_id);
    }

    /** Reabrir o link de um lead já convertido não pode gerar uma segunda clínica. */
    public function test_lead_convertido_nao_gera_segunda_clinica(): void
    {
        $clinic = Clinic::factory()->create();
        $lead = $this->lead(['status' => 'converted', 'clinic_id' => $clinic->id]);

        Livewire::actingAs($this->admin)
            ->withQueryParams(['lead' => $lead->id])
            ->test(CreateClinics::class)
            ->assertRedirect();

        $this->assertSame(1, Clinic::count());
    }

    /**
     * O `LeadController` recebe POST de formulário público: um campo a mais no envio não pode
     * marcar o próprio lead como convertido nem amarrá-lo a uma clínica.
     */
    public function test_formulario_publico_nao_consegue_forjar_o_status(): void
    {
        $clinic = Clinic::factory()->create();

        $this->post('/leads', [
            'name' => 'Invasor',
            'email' => 'invasor@exemplo.com',
            'phone' => '11900000000',
            'status' => 'converted',
            'clinic_id' => $clinic->id,
            'notes' => 'injetado',
        ])->assertRedirect();

        $lead = Lead::where('email', 'invasor@exemplo.com')->first();

        $this->assertSame('new', $lead->status);
        $this->assertNull($lead->clinic_id);
        $this->assertNull($lead->notes);
    }

    public function test_usuario_de_clinica_nao_acessa_os_interesses(): void
    {
        $clinic = Clinic::factory()->create();
        $user = User::factory()->create(['clinic_id' => $clinic->id, 'role' => 'clinic_admin']);

        $this->actingAs($user)->get('/admin/leads')->assertForbidden();
    }
}
