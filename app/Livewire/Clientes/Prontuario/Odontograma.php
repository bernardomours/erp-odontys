<?php

namespace App\Livewire\Clientes\Prontuario;

use App\Models\Customer;
use App\Models\Procedure;
use App\Models\ToothRecord;
use App\Support\Dentition;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Odontograma extends Component
{
    #[Locked]
    public int $customerId;

    #[Locked]
    public int $clinicId;

    public string $dentition = Dentition::PERMANENT;

    /** Face selecionada no momento, no formato "18:oclusal". */
    public ?string $selecionada = null;

    public $procedure_id = null;
    public string $status = 'planned';
    public string $notes = '';
    public $performed_at = null;

    public function mount(int $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $this->authorize('view', $customer);

        $this->customerId = $customer->id;
        $this->clinicId = $customer->clinic_id;
        $this->dentition = $customer->suggestedDentition();
    }

    public function getCustomerProperty(): Customer
    {
        return Customer::findOrFail($this->customerId);
    }

    /**
     * Estado atual de cada face: o registro mais recente dela. Carregamos tudo de uma vez e
     * agrupamos em memória — são poucas dezenas de linhas por paciente, não vale a
     * complexidade de uma query de "último por grupo".
     *
     * @return array<string, ToothRecord>
     */
    public function getEstadoProperty(): array
    {
        return ToothRecord::where('customer_id', $this->customerId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->reduce(function (array $estado, ToothRecord $record) {
                $estado[$record->faceKey()] = $record;

                return $estado;
            }, []);
    }

    /** Só o status por face, que é o que a arcada precisa pra colorir. */
    public function getStatusPorFaceProperty(): array
    {
        return array_map(fn (ToothRecord $r) => $r->status, $this->estado);
    }

    public function getResumoProperty(): array
    {
        $statuses = array_count_values($this->statusPorFace);

        return [
            'planned' => $statuses['planned'] ?? 0,
            'done' => $statuses['done'] ?? 0,
        ];
    }

    public function getProceduresProperty()
    {
        return Procedure::where('clinic_id', $this->clinicId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** Histórico da face aberta no painel, do mais recente pro mais antigo. */
    public function getHistoricoDaFaceProperty()
    {
        if (! $this->selecionada) {
            return collect();
        }

        [$tooth, $surface] = $this->parseSelecionada();

        return ToothRecord::where('customer_id', $this->customerId)
            ->where('tooth_number', $tooth)
            ->where('surface', $surface)
            ->with(['professional:id,name', 'procedure:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function selecionar(string $tooth, string $surface)
    {
        abort_unless(Dentition::isValidTooth($tooth), 422);
        abort_unless(in_array($surface, Dentition::SURFACES, true), 422);

        $this->selecionada = "{$tooth}:{$surface}";

        // Traz o registro atual da face pro painel, pra edição partir do que já existe.
        $atual = $this->estado[$this->selecionada] ?? null;

        $this->procedure_id = $atual?->procedure_id;
        $this->status = $atual?->status ?? 'planned';
        $this->notes = $atual?->notes ?? '';
        $this->performed_at = $atual?->performed_at?->format('Y-m-d');
    }

    public function fecharPainel()
    {
        $this->reset(['selecionada', 'procedure_id', 'status', 'notes', 'performed_at']);
        $this->status = 'planned';
    }

    public function trocarDentition(string $dentition)
    {
        abort_unless(in_array($dentition, [Dentition::PERMANENT, Dentition::DECIDUOUS], true), 422);

        $this->dentition = $dentition;
        $this->fecharPainel();
    }

    public function registrar()
    {
        $customer = Customer::findOrFail($this->customerId);

        $this->authorize('update', $customer);

        $this->validate([
            'status' => 'required|in:' . implode(',', Dentition::STATUSES),
            'procedure_id' => 'nullable|integer',
            'notes' => 'nullable|max:2000',
            'performed_at' => 'nullable|date',
        ]);

        [$tooth, $surface] = $this->parseSelecionada();

        // procedure_id é propriedade pública: reconfirma que pertence à clínica do paciente.
        $procedureId = $this->procedure_id;

        if ($procedureId && ! Procedure::where('clinic_id', $customer->clinic_id)->where('id', $procedureId)->exists()) {
            $procedureId = null;
        }

        ToothRecord::create([
            'clinic_id' => $customer->clinic_id,
            'customer_id' => $customer->id,
            'user_id' => Auth::id(),
            'procedure_id' => $procedureId,
            'tooth_number' => $tooth,
            'surface' => $surface,
            'status' => $this->status,
            'notes' => $this->notes ?: null,
            'performed_at' => $this->status === 'done'
                ? ($this->performed_at ?: now()->toDateString())
                : null,
        ]);

        $this->fecharPainel();

        session()->flash('odontograma-salvo', "Dente {$tooth} atualizado.");
    }

    /** @return array{0: string, 1: string} */
    private function parseSelecionada(): array
    {
        abort_if(! $this->selecionada, 422);

        [$tooth, $surface] = explode(':', $this->selecionada) + [null, null];

        abort_unless(Dentition::isValidTooth($tooth), 422);
        abort_unless(in_array($surface, Dentition::SURFACES, true), 422);

        return [$tooth, $surface];
    }

    public function render()
    {
        return view('livewire.clientes.prontuario.odontograma', [
            'arcadas' => Dentition::arches($this->dentition),
        ]);
    }
}
