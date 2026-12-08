<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use App\Filament\Resources\TicketResource\Pages\ListTickets;
use App\Filament\Resources\TicketResource\Pages\CreateTicket;
use App\Filament\Resources\TicketResource\Pages\ViewTicket;
use App\Filament\Resources\TicketResource\Pages\EditTicket;
use App\Filament\Resources\TicketResource\Pages;
use App\Filament\Resources\TicketResource\RelationManagers\CommentsRelationManager;
use App\Models\Priority;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketStatus;
use App\Models\Unit;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\TicketSettings;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Alignment;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-ticket';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('Ticket');
    }

    public static function getNavigationItems(): array
    {
        $navigationsItems = parent::getNavigationItems();
        $navigationsItems[0]->isActiveWhen(function() {
            return request()->routeIs(static::getRouteBaseName() . '.*')
                && !collect(request()->query())->dot()->get('tableFilters.only_my_tickets.isActive');
        });

        return $navigationsItems;
    }
    
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([
                    Select::make('units')
                        ->label(__('Units'))
                        ->default(auth()->user()->units->pluck('id')->toArray())
                        ->multiple()
                        ->relationship(
                            name: 'units',
                            titleAttribute: 'name',
                            modifyQueryUsing: function(Builder $query, ?Ticket $record) {
                                if (auth()->user()->hasAnyRole(['Super Admin', 'Global Viewer'])) {
                                    return;
                                }

                                $allowedUnitIds = auth()->user()->units->pluck('id');

                                if ($record) {
                                    $allowedUnitIds = $allowedUnitIds->merge($record->units->pluck('id'));
                                }

                                $query->whereIn('id', $allowedUnitIds);
                            }
                        )
                        ->preload()
                        ->searchable()
                        ->required()
                        ->afterStateUpdated(function ($state, callable $get, callable $set) {
                            $units = Unit::whereIn('id', $state)->get();
                            if ($units->isNotEmpty()) {
                                $categoryId = (int) $get('category_id');
                                if ($categoryId && $category = Category::find($categoryId)) {
                                    if ($category->units->pluck('id')->intersect($units->pluck('id'))->isEmpty()) {
                                        $set('category_id', null);
                                    }
                                }
                            } else {
                                $set('category_id', null);
                            }
                        })
                        ->reactive(),

                    Select::make('category_id')
                        ->label(__('Category'))
                        ->options(function (callable $get, callable $set) {
                            return Category::whereHas('units', function($query) use ($get) {
                                $query->whereIn('id', $get('units'));
                            })->get()->pluck('name', 'id');
                        })
                        ->searchable()
                        ->required(),

                    TextInput::make('title')
                        ->label(__('Title'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpan([
                            'sm' => 2,
                        ]),

                    RichEditor::make('description')
                        ->label(__('Description'))
                        ->required()
                        ->maxLength(65535)
                        ->columnSpan([
                            'sm' => 2,
                        ]),
                ])->columns([
                    'sm' => 2,
                ])->columnSpan(2),

                Section::make()->schema([
                    Select::make('priority_id')
                        ->label(__('Priority'))
                        ->options(Priority::all()->pluck('name', 'id'))
                        ->default(app(TicketSettings::class)->default_priority)
                        ->searchable()
                        ->required(),

                    Select::make('ticket_statuses_id')
                        ->label(__('Status'))
                        ->options(TicketStatus::all()->pluck('name', 'id'))
                        ->searchable()
                        ->required()
                        ->hiddenOn('create')
                        ->hidden(
                            fn () => !auth()
                                ->user()
                                ->hasAnyRole(['Super Admin', 'Admin Unit', 'Staff Unit']),
                        ),

                    Placeholder::make('status')
                        ->label(__('Status'))
                        ->hiddenOn(['create', 'edit'])
                        ->content(fn (
                            ?Ticket $record,
                        ): string => $record ? $record->ticketStatus->name : '-')
                        ->hidden(
                            fn () => auth()
                                ->user()
                                ->hasAnyRole(['Super Admin', 'Admin Unit', 'Staff Unit']),
                        ),

                    Select::make('responsible_id')
                        ->label(__('Responsible'))
                        ->options(function (callable $get, ?Ticket $record) {
                            return User::whereHas('units', function (Builder $query) use ($get) {
                                $query->whereIn('id', $get('units') ?? []);
                            })
                            ->where(function (Builder $query) use ($record) {
                                // keep the current responsible listed even if inactive, so the field still shows it
                                $query->where('is_active', true)
                                    ->when($record?->responsible_id, fn (Builder $query, $id) => $query->orWhere('id', $id));
                            })
                            ->pluck('name', 'id');
                        })
                        ->searchable()
                        ->required()
                        ->hiddenOn('create')
                        ->hidden(
                            fn () => !auth()
                                ->user()
                                ->hasAnyRole(['Super Admin', 'Admin Unit']),
                        ),

                    Toggle::make('internal')
                        ->translateLabel()
                        ->required()
                        ->hidden(
                            fn () => !auth()
                                ->user()
                                ->hasAnyRole(['Super Admin']),
                        ),

                    Placeholder::make('owner_id')
                        ->label(__('Owner'))
                        ->content(fn (
                            ?Ticket $record,
                        ): string => $record ? $record->owner->name : '-'),

                    Placeholder::make('created_at')
                        ->translateLabel()
                        ->content(fn (
                            ?Ticket $record,
                        ): string => $record ? $record->created_at->diffForHumans() : '-'),

                    Placeholder::make('updated_at')
                        ->translateLabel()
                        ->content(fn (
                            ?Ticket $record,
                        ): string => $record ? $record->updated_at->diffForHumans() : '-'),
                ])->columnSpan(1),
            ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ticketStatus.name')
                    ->label(__('Status'))
                    ->sortable()
                    ->badge()
                    ->alignment(Alignment::Center)
                    ->color(function(Ticket $ticket) {
                        return $ticket->ticketStatus->color ? Color::generateV3Palette($ticket->ticketStatus->color) : 'gray';
                    }),

                TextColumn::make('title')
                    ->translateLabel()
                    ->sortable()
                    ->limit(40)
                    ->grow()
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();

                        if (strlen($state) <= $column->getCharacterLimit()) {
                            return null;
                        }

                        // Only render the tooltip if the column content exceeds the length limit.
                        return $state;
                    })
                    ->description(function (Ticket $ticket) {
                        return view('filament.tables.columns.ticket-description', compact('ticket'));
                    })
                    ->searchable(),

                TextColumn::make('category.name')
                    ->searchable()
                    ->label(__('Category'))
                    ->toggleable(),

                TextColumn::make('comments_count')
                    ->label(__('Comments'))
                    ->counts('comments')
                    ->alignment(Alignment::Center)
                    ->sortable(),

                TextColumn::make('owner.name')
                    ->searchable()
                    ->label(__('Owner'))
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('created_at')
                    ->dateTime(app(GeneralSettings::class)->datetime_format)
                    ->translateLabel()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('only_my_tickets')
                    ->translateLabel()
                    ->toggle()
                    ->query(function (Builder $query): Builder {
                        return $query->where('owner_id', auth()->user()->id);
                    }),

                SelectFilter::make('owner')
                    ->translateLabel()
                    ->visible(auth()->user()->roles->isNotEmpty())
                    ->relationship('owner', 'name'),

                SelectFilter::make('status')
                    ->translateLabel()
                    ->default('unclosed')
                    ->options(fn (): array => ['unclosed' => __('Unclosed')] + TicketStatus::query()->pluck('name', 'id')->all())
                    ->query(function (Builder $query, $data) {
                        if ($data['value']) {
                            if (is_numeric($data['value'])) {
                                return $query->where('ticket_statuses_id', $data['value']);
                            } else if ($data['value'] == 'unclosed') {
                                return $query->whereNotIn('ticket_statuses_id', app(TicketSettings::class)->closed_status);
                            }
                        }
                    }),

                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('')
                    ->size('lg')
                    ->tooltip(__('filament-actions::view.single.label')),

                EditAction::make()
                    ->label('')
                    ->size('lg')
                    ->tooltip(__('filament-actions::edit.single.label')),

                DeleteAction::make()
                    ->label('')
                    ->size('lg')
                    ->tooltip(__('filament-actions::delete.single.label')),

                RestoreAction::make()
                    ->label('')
                    ->size('lg')
                    ->tooltip(__('filament-actions::restore.single.label')),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
                ForceDeleteBulkAction::make(),
                RestoreBulkAction::make(),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            CommentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTickets::route('/'),
            'create' => CreateTicket::route('/create'),
            'view' => ViewTicket::route('/{record}'),
            'edit' => EditTicket::route('/{record}/edit'),
        ];
    }

    /**
     * Display tickets based on each role.
     *
     * If it is a Super Admin/Global Viewer, then display all tickets.
     * If it is a Admin Unit/Unit Viewer, then display tickets based on the tickets they have created and their unit id.
     * If it is a Staff Unit, then display tickets based on the tickets they have created and the tickets assigned to them.
     * If it is a Regular User, then display tickets based on the tickets they have created.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where(function ($query) {
            $user = auth()->user();

            if (!$user->hasAnyRole(['Super Admin'])) {
                $query->where('internal', false);
            }

            if ($user->hasAnyRole(['Super Admin', 'Global Viewer'])) {
                return;
            }

            if ($user->hasAnyRole(['Admin Unit', 'Unit Viewer'])) {
                $query->whereHas('units', function($query) use ($user) {
                    $query->whereIn('id', $user->units->pluck('id'));
                });
            } elseif ($user->hasRole('Staff Unit')) {
                $query->where('tickets.responsible_id', $user->id)->orWhere('tickets.owner_id', $user->id);
            } else {
                $query->where('tickets.owner_id', $user->id);
            }
        })
        ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

}
