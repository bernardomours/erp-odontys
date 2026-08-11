<?php

namespace App\Filament\Resources\Leads\Schemas;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * O contato em si é somente leitura: quem digitou foi o interessado, e reescrever o que ele
 * mandou apaga a origem. O que o admin edita é o acompanhamento.
 */
class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Contato recebido')
                ->description('Enviado pelo formulário da landing — não é editável.')
                ->schema([
                    Grid::make(2)->schema([
                        Placeholder::make('name')
                            ->label('Nome')
                            ->content(fn ($record) => $record?->name),

                        Placeholder::make('created_at')
                            ->label('Recebido em')
                            ->content(fn ($record) => $record?->created_at?->format('d/m/Y \à\s H:i')),

                        Placeholder::make('email')
                            ->label('E-mail')
                            ->content(fn ($record) => $record?->email),

                        Placeholder::make('phone')
                            ->label('Telefone')
                            ->content(fn ($record) => $record?->phone),

                        Placeholder::make('plano')
                            ->label('Plano de interesse')
                            ->content(fn ($record) => $record?->planLabel() ?? 'Não informado'),

                        Placeholder::make('clinic')
                            ->label('Clínica gerada')
                            ->content(fn ($record) => $record?->clinic?->name ?? '—'),
                    ]),
                ]),

            Section::make('Acompanhamento')
                ->schema([
                    Select::make('status')
                        ->label('Situação')
                        ->options([
                            'new' => 'Novo',
                            'contacted' => 'Em contato',
                            'converted' => 'Convertido',
                            'discarded' => 'Descartado',
                        ])
                        ->required()
                        // "Convertido" é consequência de fechar contrato (que cria a clínica
                        // e amarra o vínculo), não um rótulo que se escolhe na mão.
                        ->disableOptionWhen(fn (string $value, $record) => $value === 'converted' && ! $record?->isConverted()),

                    Textarea::make('notes')
                        ->label('Anotações')
                        ->placeholder('O que foi conversado, objeções, quando retornar...')
                        ->rows(4)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
