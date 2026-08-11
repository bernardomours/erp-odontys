<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\Clinic;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class UserTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Usuário')
                    ->weight('bold')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('E-mail')
                    ->icon('heroicon-m-envelope')
                    ->searchable(),

                TextColumn::make('role')
                    ->label('Papel')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'admin' => 'Administrador',
                        'clinic_admin' => 'Administrativo',
                        'operator' => 'Auxiliar',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'admin' => 'danger',
                        'clinic_admin' => 'primary',
                        'operator' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('clinic.name')
                    ->label('Clínica')
                    ->placeholder('— Plataforma —')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Papel')
                    ->options([
                        'admin' => 'Administrador',
                        'clinic_admin' => 'Administrativo',
                        'operator' => 'Auxiliar',
                    ]),

                SelectFilter::make('clinic_id')
                    ->label('Clínica')
                    ->options(fn () => Clinic::orderBy('name')->pluck('name', 'id')),
            ])
            ->recordActions([
                EditAction::make(),

                DeleteAction::make()
                    ->hidden(fn (User $record) => $record->id === auth()->id()
                        || ($record->role === 'admin' && User::where('role', 'admin')->count() <= 1)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function (Collection $records) {
                            $adminCount = User::where('role', 'admin')->count();

                            $protected = $records->filter(fn (User $record) => $record->id === auth()->id()
                                || ($record->role === 'admin' && $adminCount <= 1));

                            $records->diff($protected)->each->delete();

                            if ($protected->isNotEmpty()) {
                                Notification::make()
                                    ->warning()
                                    ->title('Alguns usuários não foram excluídos')
                                    ->body('Não é possível excluir sua própria conta nem o último administrador do sistema.')
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }
}
