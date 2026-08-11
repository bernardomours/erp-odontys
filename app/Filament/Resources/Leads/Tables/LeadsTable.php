<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // O mais recente primeiro: um interesse de hoje vale mais que um de três semanas.
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Interessado')
                    ->weight('bold')
                    ->description(fn (Lead $record) => $record->planLabel())
                    ->searchable(),

                TextColumn::make('email')
                    ->label('E-mail')
                    ->icon('heroicon-m-envelope')
                    ->copyable()
                    ->copyMessage('E-mail copiado')
                    ->searchable(),

                TextColumn::make('phone')
                    ->label('Telefone')
                    ->icon('heroicon-m-phone')
                    ->copyable()
                    ->copyMessage('Telefone copiado')
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Situação')
                    ->badge()
                    ->formatStateUsing(fn (Lead $record) => $record->statusLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'warning',
                        'contacted' => 'info',
                        'converted' => 'success',
                        'discarded' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('clinic.name')
                    ->label('Clínica')
                    ->placeholder('—')
                    ->url(fn (Lead $record) => $record->clinic_id
                        ? route('filament.admin.resources.clinics.edit', $record->clinic_id)
                        : null),

                TextColumn::make('created_at')
                    ->label('Recebido')
                    // "há 2 horas" responde melhor que a data: o que importa num lead é se
                    // ele ainda está quente.
                    ->since()
                    ->tooltip(fn (Lead $record) => $record->created_at->format('d/m/Y \à\s H:i'))
                    ->sortable(),
            ])
            ->filters([
                // Sem `default`: quem recorta a visão inicial são as abas. Um default aqui se
                // somaria a elas — a aba "A atender" (novo + em contato) mostraria só os
                // novos, e o lead marcado como "em contato" sumiria justamente de onde
                // precisa aparecer.
                SelectFilter::make('status')
                    ->label('Situação')
                    ->options([
                        'new' => 'Novo',
                        'contacted' => 'Em contato',
                        'converted' => 'Convertido',
                        'discarded' => 'Descartado',
                    ]),
            ])
            ->recordActions([
                Action::make('contatar')
                    ->label('Marcar contato')
                    ->icon('heroicon-m-phone-arrow-up-right')
                    ->color('info')
                    ->visible(fn (Lead $record) => $record->status === 'new')
                    ->action(function (Lead $record) {
                        $record->update(['status' => 'contacted', 'contacted_at' => now()]);

                        Notification::make()->success()->title('Marcado como em contato.')->send();
                    }),

                Action::make('fecharContrato')
                    ->label('Fechar contrato')
                    ->icon('heroicon-m-building-office-2')
                    ->color('success')
                    ->visible(fn (Lead $record) => ! $record->isConverted() && $record->status !== 'discarded')
                    // Não cria a clínica sozinho: faltam CNPJ e endereço, que são obrigatórios
                    // e o lead não tem. Leva pro cadastro com o nome já preenchido, e o
                    // vínculo é fechado quando a clínica é salva (ver CreateClinics).
                    ->url(fn (Lead $record) => route('filament.admin.resources.clinics.create', ['lead' => $record->id])),

                Action::make('descartar')
                    ->label('Descartar')
                    ->icon('heroicon-m-x-mark')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Descartar este interesse?')
                    ->modalDescription('Ele sai da lista de pendentes, mas continua registrado.')
                    ->visible(fn (Lead $record) => ! $record->isConverted() && $record->status !== 'discarded')
                    ->action(fn (Lead $record) => $record->update(['status' => 'discarded'])),

                Action::make('reabrir')
                    ->label('Reabrir')
                    ->icon('heroicon-m-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (Lead $record) => $record->status === 'discarded')
                    ->action(fn (Lead $record) => $record->update(['status' => 'new'])),

                EditAction::make()->label('Anotações'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        // Lead convertido é o registro de onde veio um cliente pagante —
                        // apagar em massa perderia essa origem sem aviso.
                        ->action(function (Collection $records) {
                            $convertidos = $records->filter(fn (Lead $lead) => $lead->isConverted());

                            $records->diff($convertidos)->each->delete();

                            if ($convertidos->isNotEmpty()) {
                                Notification::make()
                                    ->warning()
                                    ->title('Alguns interesses não foram excluídos')
                                    ->body('Interesses já convertidos são mantidos: são o registro de origem do contrato.')
                                    ->send();
                            }
                        }),
                ]),
            ])
            ->emptyStateHeading('Nenhum interesse recebido')
            ->emptyStateDescription('Os contatos enviados pelo formulário da landing aparecem aqui.');
    }
}
