<?php

namespace App\Filament\Resources\TicketResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\FileUpload;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use App\Filament\Resources\TicketResource;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\TicketStatus;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\TicketSettings;
use Filament\Forms;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Component as Livewire;

class CommentsRelationManager extends RelationManager
{
    protected $listeners = ['refreshComments' => '$refresh'];

    protected static string $relationship = 'comments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Comments');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    protected function getCreateAuthorizationResponse(): Response
    {
        return Gate::inspect('create', [$this->getTable()->getModel(), $this->ownerRecord]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([
                    Select::make('ticket_statuses_id')
                        ->label(__('Change Status'))
                        ->options(TicketStatus::all()->pluck('name', 'id'))
                        ->searchable()
                        ->default(fn(Livewire $livewire) => $livewire->ownerRecord->ticket_statuses_id)
                        ->hiddenOn('edit')
                        ->hidden(
                            fn () => !auth()
                                ->user()
                                ->hasAnyRole(['Super Admin', 'Admin Unit', 'Staff Unit']),
                        ),

                    RichEditor::make('comment')
                        ->translateLabel()
                        ->required(),

                    FileUpload::make('attachments')
                        ->translateLabel()
                        ->directory('comment-attachments/' . date('m-y'))
                        ->maxSize(2000)
                        ->downloadable(),
                ])
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Comment'))
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('user.name')
                            ->translateLabel()
                            ->weight('bold')
                            ->grow(false),
                        TextColumn::make('created_at')
                            ->translateLabel()
                            ->dateTime(app(GeneralSettings::class)->datetime_format)
                            ->color('secondary'),
                    ]),
                    TextColumn::make('comment')
                        ->wrap()
                        ->html(),
                ]),
            ])
            ->filters([])
            ->headerActions([
                \Filament\Actions\Action::make('refresh')
                    ->translateLabel()
                    ->outlined()
                    ->dispatchSelf('refreshComments'),

                CreateAction::make()
                    ->label(__('Add Comment'))
                    ->mutateDataUsing(function (array $data, Livewire $livewire): array {
                        $data['user_id'] = auth()->id();
                        

                        return $data;
                    })
                    ->before(function (array $data, Livewire $livewire) {
                        $ticket = $livewire->ownerRecord;
                        if (array_key_exists('ticket_statuses_id', $data) && !empty($data['ticket_statuses_id'])) {
                            $ticket->update(['ticket_statuses_id' => $data['ticket_statuses_id']]);
                        }
                    })
                    ->after(function (array $data, Livewire $livewire) {
                        $livewire->dispatch('refreshTicketFormView');
                    }),
            ])
            ->recordActions([
                \Filament\Actions\Action::make('attachment')
                    ->translateLabel()
                    // ->action(function ($record) {
                    //     return response()->download('storage/' . $record->attachments);
                    // })
                    ->url(
                        fn ($record) => route('attachments.download', ['id' => $record->id]),
                        shouldOpenInNewTab: false
                    )
                    ->hidden(fn ($record) => $record->attachments == ''),

                EditAction::make(),
            ])
            ->toolbarActions([])
            ->paginated(false);
    }
}
