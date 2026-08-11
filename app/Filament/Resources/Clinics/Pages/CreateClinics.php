<?php

namespace App\Filament\Resources\Clinics\Pages;

use App\Filament\Resources\Clinics\ClinicsResource;
use App\Models\Lead;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateClinics extends CreateRecord
{
    protected static string $resource = ClinicsResource::class;

    /**
     * Lead de origem, quando a criação veio de "Fechar contrato" (`?lead=`).
     *
     * Guardado como **id**, não como model: entre o `mount()` e o `create()` há uma nova
     * request do Livewire, e o objeto seria reidratado (ou perdido). O id sobrevive; o model
     * é buscado de novo na hora de usar.
     */
    public ?int $leadId = null;

    public function mount(): void
    {
        parent::mount();

        $lead = Lead::find(request()->query('lead'));

        if (! $lead) {
            return;
        }

        // Já convertido: seguir daria uma segunda clínica pro mesmo contrato e o vínculo do
        // lead passaria a apontar pra última — sem ninguém perceber que existem duas.
        if ($lead->isConverted()) {
            Notification::make()
                ->warning()
                ->title('Este interesse já virou clínica')
                ->body("O contrato de {$lead->name} já foi fechado.")
                ->send();

            $this->redirect(ClinicsResource::getUrl('edit', ['record' => $lead->clinic_id]));

            return;
        }

        $this->leadId = $lead->id;

        // Só o nome: CNPJ e endereço o lead não tem, e são obrigatórios no cadastro.
        $this->form->fill(['name' => $lead->name]);
    }

    /**
     * Fechado o cadastro, o lead vira "convertido" e passa a apontar para a clínica que
     * nasceu dele — é o que responde "de onde veio esse cliente?" depois.
     */
    protected function afterCreate(): void
    {
        $lead = $this->leadId ? Lead::find($this->leadId) : null;

        // Recheca aqui também: entre abrir o formulário e salvar, o lead pode ter sido
        // convertido por outro caminho. Sobrescrever apontaria o vínculo pra clínica errada.
        if (! $lead || $lead->isConverted()) {
            return;
        }

        $lead->update([
            'status' => 'converted',
            'clinic_id' => $this->record->id,
            'contacted_at' => $lead->contacted_at ?? now(),
        ]);
    }
}
