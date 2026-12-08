<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ColorPicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ColorColumn;
use App\Filament\Resources\TicketStatusResource\Pages\ListTicketStatuses;
use App\Filament\Resources\TicketStatusResource\Pages\CreateTicketStatus;
use App\Filament\Resources\TicketStatusResource\Pages\ViewTicketStatus;
use App\Filament\Resources\TicketStatusResource\Pages\EditTicketStatus;
use App\Filament\Resources\TicketStatusResource\Pages;
use App\Filament\Resources\TicketStatusResource\RelationManagers\TicketsRelationManager;
use App\Models\TicketStatus;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TicketStatusResource extends Resource
{
    protected static ?string $model = TicketStatus::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('Status');
    }
    
    public static function getPluralModelLabel(): string
    {
        return self::getModelLabel();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->translateLabel()
                    ->required()
                    ->maxLength(255),

                ColorPicker::make('color')
                    ->translateLabel(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#'),

                TextColumn::make('name')
                    ->translateLabel()
                    ->searchable(),

                ColorColumn::make('color')
                    ->translateLabel(),

                TextColumn::make('tickets_count')
                    ->counts('tickets')
                    ->label(__('Tickets Total'))
                    ->sortable(),
            ])
            ->filters([])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [
            TicketsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTicketStatuses::route('/'),
            'create' => CreateTicketStatus::route('/create'),
            'view' => ViewTicketStatus::route('/{record}'),
            'edit' => EditTicketStatus::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

}
