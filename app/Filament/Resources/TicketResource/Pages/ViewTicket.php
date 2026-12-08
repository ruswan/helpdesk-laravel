<?php

namespace App\Filament\Resources\TicketResource\Pages;

use Filament\Actions\EditAction;
use App\Filament\Resources\TicketResource;
use App\Support\Activitylog\ActivityLogTimelineSimpleAction;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\HtmlString;

class ViewTicket extends ViewRecord
{
    protected $listeners = ['refreshTicketFormView' => 'refreshForm'];

    protected static string $resource = TicketResource::class;

    public function refreshForm()
    {
        $this->fillForm();
    }

    protected function getHeaderActions(): array
    {
        return [
            ActivityLogTimelineSimpleAction::make('timeline')
                ->label(__('Histórico'))
                ->withRelations(['comments'])
                ->modifyProperties(function(array $properties) {
                    $newProperties = array_map(fn() => [], array_flip(array_keys($properties)));

                    $mappedProperties = [
                        'title' => __('Title'),
                        'description' => __('Description'),
                        'internal' => __('Internal'),
                        'comment' => __('Comment'),
                        'attachments' => __('Attachments'),
                        'priority.name' => __('Priority'),
                        'units' => __('Units'),
                        'owner.name' => __('Owner'),
                        'category.name' => __('Category'),
                        'ticketStatus.name' => __('Status'),
                        'responsible.name' => __('Responsible'),
                    ];

                    $htmlProperties = [
                        'description',
                        'comment',
                    ];

                    $booleanProperties = [
                        'internal',
                    ];

                    foreach (array_keys($properties) as $type) {
                        foreach ($mappedProperties as $key => $value) {
                            if (array_key_exists($type, $properties)
                                && array_key_exists($key, $properties[$type])
                            ) {
                                if (array_key_exists($key, array_flip($htmlProperties))) {
                                    $newProperties[$type][$value] = strip_tags($properties[$type][$key]);
                                } else if (array_key_exists($key, array_flip($booleanProperties))) {
                                    $newProperties[$type][$value] = $properties[$type][$key] == 1 ? __('Yes') : __('No') ;
                                } else {
                                    $newProperties[$type][$value] = $properties[$type][$key];
                                }
                            }
                        }
                    }

                    return $newProperties;
                }),

            EditAction::make(),
        ];
    }
}
