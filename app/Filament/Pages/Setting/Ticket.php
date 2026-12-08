<?php

namespace App\Filament\Pages\Setting;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use App\Models\Priority;
use App\Models\Setting;
use App\Models\TicketStatus;
use App\Settings\TicketSettings;
use Filament\Forms;
use Filament\Pages\SettingsPage;
use Illuminate\Support\Facades\Gate;

class Ticket extends SettingsPage
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $settings = TicketSettings::class;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('Ticket');
    }

    public function getTitle(): string
    {
        return self::getNavigationLabel();
    }

    public static function canAccess(): bool
    {
        return Gate::check('viewAny', Setting::class);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Ticket'))
                    ->schema([
                        Select::make('default_priority')
                            ->label(__('Default Priority'))
                            ->options(Priority::all()->pluck('name', 'id'))
                            ->required(),

                        Select::make('closed_status')
                            ->label(__('Closed Status'))
                            ->multiple()
                            ->helperText(__('Statuses indicating that the ticket is closed and can no longer be edited'))
                            ->options(TicketStatus::all()->pluck('name', 'id'))
                            ->required(),
                    ]),

                Section::make(__('Public Ticket Creation'))
                    ->schema([
                        Toggle::make('public_ticket_creation_enabled')
                            ->label(__('Enabled'))
                            ->helperText(__('Allow anyone to open a ticket through a public page, without logging in')),
                    ]),

                Section::make(__('Auto Close'))
                    ->schema([
                        Toggle::make('autoclose_enabled')
                            ->label(__('Enabled'))
                            ->live()
                            ->helperText(__('Automatically close tickets without interactions'))
                            ->required(),

                        TextInput::make('autoclose_days')
                            ->label(__('Days'))
                            ->helperText(__('Number of days without interaction to close the ticket'))
                            ->visible(fn ($get) => $get('autoclose_enabled'))
                            ->required(),

                        Select::make('autoclose_from_status')
                            ->label(__('From Status'))
                            ->multiple()
                            ->options(TicketStatus::all()->pluck('name', 'id'))
                            ->helperText(__('Origin status of tickets that should be closed'))
                            ->visible(fn ($get) => $get('autoclose_enabled'))
                            ->required(),

                        Select::make('autoclose_to_status')
                            ->label(__('To Status'))
                            ->options(TicketStatus::all()->pluck('name', 'id'))
                            ->helperText(__('Destination status of automatically closed tickets'))
                            ->visible(fn ($get) => $get('autoclose_enabled'))
                            ->required(),
                    ]),
            ]);
    }
}
