<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionBlocksLivewireActionsTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::create([
            'name' => 'Clínica Teste',
            'slug' => 'clinica-teste',
            'tax_id' => '00000000000191',
            'signature_status' => 'active',
            'zip_code' => '01001000',
            'street' => 'Rua Teste',
            'neighborhood' => 'Centro',
            'number' => '100',
            'city' => 'São Paulo',
            'state' => 'SP',
            'has_scheduling' => true,
            'has_financial' => true,
        ]);

        $this->user = User::create([
            'name' => 'Fulano',
            'email' => 'fulano@teste.com',
            'password' => 'senha-secreta',
            'role' => 'operator',
            'clinic_id' => $this->clinic->id,
        ]);
    }

    /**
     * O Livewire embute o snapshot do componente no HTML — é ele que o navegador devolve no
     * POST /livewire/update. A página tem mais de um componente (a sidebar é um), então
     * filtramos pelo que interessa.
     */
    private function snapshotFrom(string $html, string $componentName): array
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

        foreach ($matches[1] as $raw) {
            $snapshot = json_decode(html_entity_decode($raw, ENT_QUOTES), true);

            if (($snapshot['memo']['name'] ?? null) === $componentName) {
                return $snapshot;
            }
        }

        $this->fail("Componente Livewire [{$componentName}] não encontrado na página.");
    }

    private function callSave(array $snapshot, array $updates)
    {
        // fresh(): sem isso o teste reusaria a instância com a relação `clinic` já carregada
        // em memória, escondendo uma mudança de contrato feita no meio do caminho.
        return $this->actingAs($this->user->fresh())
            ->withHeaders(['X-Livewire' => 'true'])
            ->postJson('/livewire/update', [
                'components' => [[
                    'snapshot' => json_encode($snapshot),
                    'updates' => $updates,
                    'calls' => [['path' => '', 'method' => 'save', 'params' => []]],
                ]],
            ]);
    }

    /**
     * Com uma aba já aberta, bloquear o contrato tem que impedir também as AÇÕES do usuário —
     * não só o carregamento da página. Sem isso, a clínica bloqueada continuaria gravando
     * dados normalmente pelo formulário que já estava na tela.
     */
    public function test_clinica_bloqueada_nao_consegue_gravar_com_a_aba_ja_aberta(): void
    {
        $page = $this->actingAs($this->user)
            ->get('/categorias-financeiras/criar')
            ->assertOk();

        $snapshot = $this->snapshotFrom($page->getContent(), 'categorias-financeiras.create');

        // A clínica é bloqueada depois da página já ter carregado.
        $this->clinic->update(['signature_status' => 'blocked']);

        $this->callSave($snapshot, ['name' => 'Consultas', 'type' => 'revenue']);

        $this->assertDatabaseMissing('financial_categories', ['name' => 'Consultas']);
    }

    public function test_clinica_em_dia_grava_normalmente(): void
    {
        $page = $this->actingAs($this->user)
            ->get('/categorias-financeiras/criar')
            ->assertOk();

        $snapshot = $this->snapshotFrom($page->getContent(), 'categorias-financeiras.create');

        $this->callSave($snapshot, ['name' => 'Consultas', 'type' => 'revenue'])->assertOk();

        $this->assertDatabaseHas('financial_categories', [
            'clinic_id' => $this->clinic->id,
            'name' => 'Consultas',
        ]);
    }
}
