<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Clinic;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->schema([
            Grid::make(2)->schema([
                TextInput::make('name')
                    ->label('Nome Completo')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('E-mail (Login)')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                TextInput::make('password')
                    ->label('Senha')
                    ->password()
                    ->revealable()
                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->maxLength(255),

                Select::make('role')
                    ->label('Papel')
                    ->options([
                        'admin' => 'Administrador (Plataforma)',
                        'clinic_admin' => 'Administrativo (Clínica)',
                        'operator' => 'Auxiliar (Clínica)',
                    ])
                    ->default('operator')
                    ->required()
                    ->live()
                    ->native(false)
                    ->disabled(fn (?User $record) => $record && (
                        $record->id === auth()->id()
                        || ($record->role === 'admin' && User::where('role', 'admin')->count() <= 1)
                    ))
                    ->helperText(fn (?User $record) => match (true) {
                        $record && $record->id === auth()->id() => 'Você não pode alterar seu próprio papel.',
                        $record && $record->role === 'admin' && User::where('role', 'admin')->count() <= 1 => 'Este é o único administrador do sistema — não pode ser rebaixado.',
                        default => null,
                    }),

                Select::make('clinic_id')
                    ->label('Clínica')
                    ->options(fn () => Clinic::orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(fn ($get) => $get('role') !== 'admin')
                    ->visible(fn ($get) => $get('role') !== 'admin')
                    ->helperText('Usuários administrativos/auxiliares pertencem a exatamente uma clínica.'),
            ]),
        ]);
    }
}
