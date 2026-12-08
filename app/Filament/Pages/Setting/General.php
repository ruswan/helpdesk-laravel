<?php

namespace App\Filament\Pages\Setting;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use DateTimeZone;
use App\Models\Setting;
use App\Settings\GeneralSettings;
use Filament\Forms;
use Filament\Pages\SettingsPage;
use Illuminate\Support\Facades\Gate;

class General extends SettingsPage
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $settings = GeneralSettings::class;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('General');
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
                Section::make(__('General'))
                    ->schema([
                        TextInput::make('site_title')
                            ->translateLabel()
                            ->helperText(__('Title of site. Used as page title'))
                            ->required(),

                        FileUpload::make('site_logo_image')
                            ->translateLabel()
                            ->image()
                            ->imageEditor(),

                        TextInput::make('site_logo_height')
                            ->translateLabel()
                            ->helperText(__('Website logo image height (e.g. 3rem, 50px, ...)')),

                        FileUpload::make('site_favicon_image')
                            ->image()
                            ->imageEditor(),

                        TextInput::make('site_url')
                            ->label(__('Site URL'))
                            ->helperText(__('Publicly accessible URL of this site'))
                            ->required(),

                        Select::make('site_timezone')
                            ->label(__('Timezone'))
                            ->helperText(__('Set the local server timezone for date display'))
                            ->options(collect(DateTimeZone::listIdentifiers(DateTimeZone::ALL))->mapWithKeys(fn($item) => [$item => $item]))
                            ->required(),

                        Select::make('site_locale')
                            ->label(__('Locale'))
                            ->options(collect(config('filament-language-switch.locales'))->map(fn($item) => $item['name']))
                            ->required(),

                        TextInput::make('date_format')
                            ->translateLabel()
                            ->helperText('https://www.php.net/manual/en/datetime.format.php')
                            ->required(),

                        TextInput::make('datetime_format')
                            ->translateLabel()
                            ->helperText('https://www.php.net/manual/en/datetime.format.php')
                            ->required(),
                    ])
            ]);
    }
}
