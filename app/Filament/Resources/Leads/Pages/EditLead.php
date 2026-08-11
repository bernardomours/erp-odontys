<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLead extends EditRecord
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Lead convertido é o registro de onde veio um cliente pagante — apagar perderia
            // a origem do contrato.
            DeleteAction::make()->hidden(fn (Lead $record) => $record->isConverted()),
        ];
    }

    /** Marcar "em contato" na mão também deve carimbar a data. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($data['status'] === 'contacted' && ! $this->record->contacted_at) {
            $data['contacted_at'] = now();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
