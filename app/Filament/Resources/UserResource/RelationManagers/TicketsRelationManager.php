<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\ViewAction;
use App\Models\Ticket;
use App\Settings\GeneralSettings;
use Filament\Forms;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Illuminate\Database\Eloquent\Model;

class TicketsRelationManager extends RelationManager
{
    protected static string $relationship = 'tickets';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Tickets');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->translateLabel()
                    ->required()
                    ->maxLength(255),
            ])
        ;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Ticket'))
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->translateLabel()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime(app(GeneralSettings::class)->datetime_format)
                    ->translateLabel()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label(__('Category'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('ticketStatus.name')
                    ->label(__('Status'))
                    ->sortable(),
            ])
            ->filters([
            ])
            ->headerActions([
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Ticket $record): string => route('filament.admin.resources.tickets.view', $record)),
            ])
            ->toolbarActions([
            ])
        ;
    }
}
