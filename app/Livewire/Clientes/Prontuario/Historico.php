<?php

namespace App\Livewire\Clientes\Prontuario;

use App\Models\Customer;
use App\Models\PatientSchedule;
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
