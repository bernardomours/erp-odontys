<?php

namespace App\Livewire\Clientes\Prontuario;

use App\Models\Customer;
use App\Models\PatientSchedule;
use App\Models\ToothRecord;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Historico extends Component
{
    #[Locked]
    public int $customerId;

    #[Locked]
    public ?int $editandoId = null;

    public string $evolucao = '';

    public function mount(int $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $this->authorize('view', $customer);

        $this->customerId = $customer->id;
    }

    public function getAtendimentosProperty()
    {
        return PatientSchedule::where('customer_id', $this->customerId)
            ->with(['procedure:id,name', 'professional:id,name'])
            ->orderByDesc('schedule_date')
            ->get();
    }

    /**
     * Os procedimentos marcados como **tratados** no odontograma.
     *
     * O histórico listava só `PatientSchedule`, e o odontograma grava
     * `ToothRecord` — duas tabelas que não se conversavam. Quem atendia sem
     * passar pela agenda (que é o normal numa consulta de encaixe) marcava o
     * dente como tratado e não via nada no prontuário.
     *
     * Só `done`: "a tratar" é plano, não procedimento feito. O plano já tem
     * lugar — o próprio odontograma e o orçamento. Misturar os dois encheria o
     * histórico de idas e vindas de planejamento.
     */
    public function getProcedimentosNoOdontogramaProperty()
    {
        return ToothRecord::where('customer_id', $this->customerId)
            ->where('status', 'done')
            ->with(['procedure:id,name', 'professional:id,name'])
            ->get();
    }

    /**
     * Atendimentos e marcações do odontograma na mesma linha do tempo.
     *
     * É o que a pessoa espera de um prontuário: o que aconteceu, em ordem, sem
     * precisar saber por qual tela foi registrado.
     *
     * @return \Illuminate\Support\Collection<int, array{tipo: string, data: \Illuminate\Support\Carbon, registro: mixed}>
     */
    public function getLinhaDoTempoProperty()
    {
        $atendimentos = $this->atendimentos->map(fn (PatientSchedule $s) => [
            'tipo' => 'atendimento',
            'data' => $s->schedule_date,
            'registro' => $s,
        ]);

        $dentes = $this->procedimentosNoOdontograma->map(fn (ToothRecord $r) => [
            'tipo' => 'dente',
            // `performed_at` é a data em que foi feito; sem ela, sobra quando
            // foi registrado — nunca deixar o item sem data, ou ele some do fim
            // da ordenação.
            'data' => $r->performed_at ?? $r->created_at,
            'registro' => $r,
        ]);

        return $atendimentos->concat($dentes)->sortByDesc('data')->values();
    }

    public function editar(int $scheduleId)
    {
        $schedule = $this->authorizedSchedule($scheduleId);

        $this->editandoId = $schedule->id;
        $this->evolucao = $schedule->clinical_evolution ?? '';
    }

    public function cancelar()
    {
        $this->editandoId = null;
        $this->evolucao = '';
    }

    public function salvarEvolucao()
    {
        $schedule = $this->authorizedSchedule($this->editandoId);

        $this->validate(['evolucao' => 'nullable|max:5000']);

        $schedule->update(['clinical_evolution' => $this->evolucao ?: null]);

        $this->cancelar();

        session()->flash('historico-salvo', 'Evolução clínica registrada.');
    }

    /**
     * O id vem de propriedade pública do Livewire: além da policy, confirma que o atendimento
     * é mesmo deste paciente — senão daria pra editar a evolução de outro pelo id.
     */
    private function authorizedSchedule(?int $scheduleId): PatientSchedule
    {
        abort_if(! $scheduleId, 404);

        $schedule = PatientSchedule::where('customer_id', $this->customerId)->findOrFail($scheduleId);

        $this->authorize('update', $schedule);

        return $schedule;
    }

    public function render()
    {
        return view('livewire.clientes.prontuario.historico');
    }
}
