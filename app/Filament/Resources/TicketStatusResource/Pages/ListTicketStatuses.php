<?php

namespace App\Filament\Resources\TicketStatusResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\TicketStatusResource;
use App\Filament\Widgets\TicketStatusesChart;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTicketStatuses extends ListRecords
{
    protected static string $resource = TicketStatusResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TicketStatusesChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
