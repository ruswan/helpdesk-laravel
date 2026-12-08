<?php

namespace App\Filament\Pages\Setting;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use App\Models\Priority;
use App\Models\Setting;
use App\Models\TicketStatus;
use App\Settings\MailSettings;
use Filament\Forms;
use Filament\Pages\SettingsPage;
use Illuminate\Support\Facades\Gate;

class Mail extends SettingsPage
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $settings = MailSettings::class;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('Mail');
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
                Section::make(__('Mail'))
                    ->schema([
                        TextInput::make('from_name')
                            ->translateLabel()
                            ->required(),

                        TextInput::make('from_address')
                            ->translateLabel()
                            ->required(),

                        Select::make('mailer')
                            ->translateLabel()
                            ->options([
                                'log' => 'Log',
                                'smtp' => 'SMTP',
                                'sendmail' => 'Sendmail',
                            ])
                            ->live()
                            ->required(),
                    ]),

                Section::make(__('SMTP'))
                    ->schema([
                        TextInput::make('smtp_host')
                            ->label(__('Host'))
                            ->required(),

                        TextInput::make('smtp_port')
                            ->label(__('Port'))
                            ->required(),

                        TextInput::make('smtp_username')
                            ->label(__('Username'))
                            ->required(),

                        TextInput::make('smtp_password')
                            ->label(__('Password'))
                            ->required(),

                        TextInput::make('smtp_localdomain')
                            ->label(__('Local Domain'))
                            ->required(),

                        Select::make('smtp_scheme')
                            ->label(__('Schema'))
                            ->options([
                                'smtp' => 'smtp',
                                'smtps' => 'smtps',
                            ])
                            ->required(),
                    ])
                    ->visible(fn ($get) => $get('mailer') == 'smtp'),

                Section::make(__('Sendmail'))
                    ->schema([
                        TextInput::make('sendmail_path')
                            ->label(__('Path'))
                            ->required(),
                    ])
                    ->visible(fn ($get) => $get('mailer') == 'sendmail'),
            ]);
    }
}
