<?php

namespace App\Filament\Resources\Leads;

use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Schemas\LeadForm;
use App\Filament\Resources\Leads\Tables\LeadsTable;
use App\Models\Lead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static ?string $modelLabel = 'Interesse';
    protected static ?string $pluralModelLabel = 'Interesses';
    protected static ?string $navigationLabel = 'Interesses';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';
    protected static ?string $recordTitleAttribute = 'name';
    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    // Primeiro do grupo: é a entrada do funil, e um contato parado é dinheiro parado.
    protected static ?int $navigationSort = -1;

    /**
     * O contador de novos no menu é o que faz o admin **notar** que chegou alguém. Sem ele a
     * tela só funciona pra quem já lembrou de abrir — e o lead esfria.
     */
    public static function getNavigationBadge(): ?string
    {
        $novos = Lead::new()->count();

        return $novos > 0 ? (string) $novos : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Interesses ainda não atendidos';
    }

    /** Lead nasce do formulário público; criar um na mão aqui não faz sentido. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return LeadForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeadsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'edit' => EditLead::route('/{record}/edit'),
        ];
    }
}
