<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    /**
     * Abas em vez de só o filtro: a contagem em cada uma responde "quanto tem parado" sem
     * precisar clicar.
     */
    public function getTabs(): array
    {
        return [
            'pendentes' => Tab::make('A atender')
                ->modifyQueryUsing(fn ($query) => $query->open())
                ->badge(Lead::open()->count())
                ->badgeColor('warning'),

            'convertidos' => Tab::make('Convertidos')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'converted'))
                ->badge(Lead::where('status', 'converted')->count())
                ->badgeColor('success'),

            'descartados' => Tab::make('Descartados')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'discarded')),

            'todos' => Tab::make('Todos'),
        ];
    }
}
