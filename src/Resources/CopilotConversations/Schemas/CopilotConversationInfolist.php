<?php

declare(strict_types=1);

namespace EslamRedaDiv\FilamentCopilot\Resources\CopilotConversations\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CopilotConversationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament-copilot::filament-copilot.conversation_details'))
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                    ->schema([
                        TextEntry::make('title')
                            ->label(__('filament-copilot::filament-copilot.title')),
                        TextEntry::make('panel_id')
                            ->label(__('filament-copilot::filament-copilot.panel'))
                            ->badge(),
                        TextEntry::make('participant_type')
                            ->label(__('filament-copilot::filament-copilot.participant_type')),
                        TextEntry::make('participant_id')
                            ->label(__('filament-copilot::filament-copilot.participant_id')),
                        TextEntry::make('created_at')
                            ->label(__('filament-copilot::filament-copilot.created_at'))
                            ->dateTime(),
                    ])
                    ->columns(5),
                Section::make(__('filament-copilot::filament-copilot.messages'))
                ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('messages')
                            ->schema([
                                TextEntry::make('role')
                                    ->label(__('filament-copilot::filament-copilot.role'))
                                    ->badge()
                                    ->color(fn ($state): string => match ($state?->value ?? $state) {
                                        'user' => 'info',
                                        'assistant' => 'success',
                                        'system' => 'warning',
                                        'tool' => 'gray',
                                        default => 'gray',
                                    }),
                                TextEntry::make('rating')
                                    ->label(__('filament-copilot::filament-copilot.feedback_rating'))
                                    ->badge()
                                    ->formatStateUsing(fn ($state): string => ($state?->value ?? $state) === 'positive'
                                        ? __('filament-copilot::filament-copilot.thumbs_up')
                                        : __('filament-copilot::filament-copilot.thumbs_down'))
                                    ->color(fn ($state): string => ($state?->value ?? $state) === 'positive' ? 'success' : 'danger')
                                    ->visible(fn ($record): bool => $record->rating !== null),
                                TextEntry::make('feedback.category')
                                    ->label(__('filament-copilot::filament-copilot.feedback_category'))
                                    ->badge()
                                    ->visible(fn ($record): bool => $record->feedback !== null),
                                TextEntry::make('metadata')
                                ->hidden(),
                                TextEntry::make('content')
                                    ->label(__('filament-copilot::filament-copilot.content'))
                                    ->markdown()
                                    ->formatStateUsing(function(Get $get, $state, $record){
                                        $metadata = $get('metadata');

                                        if (!isset($metadata['source_mentions']) || !is_array($metadata['source_mentions'])) {
                                            return $state;
                                        }

                                        $source_mentions = $metadata['source_mentions'][0];
                                        $source_label = $source_mentions['label'];
                                        // source_label e.g.  Folio.about.description
                                        $source_label = str_starts_with($source_label, '@') ? substr($source_label, 1) : $source_label;
                                        // source_url e.g. /admin/pages/2/edit 
                                        $source_url = $source_mentions['url'];

                                        $state = $state . "<br>". '<a href="' . $source_url . '" target="_blank" 
                                        class="inline-flex items-center px-2 py-0.5 bg-primary-100 text-primary-700 text-[10px] rounded border border-primary-200"> Source: ' . $source_label . '</a>';

                                        return $state;
                                    })
                                    ->html()
                                    ->columnSpanFull(),
                                
                                TextEntry::make('input_tokens')
                                    ->label(__('filament-copilot::filament-copilot.input_tokens'))
                                    ->numeric()
                                    ->placeholder('—')
                                    ->visible(fn ($record): bool => $record->input_tokens !== null),
                                TextEntry::make('output_tokens')
                                    ->label(__('filament-copilot::filament-copilot.output_tokens'))
                                    ->numeric()
                                    ->placeholder('—')
                                    ->visible(fn ($record): bool => $record->output_tokens !== null),
                                TextEntry::make('created_at')
                                    ->label(__('filament-copilot::filament-copilot.time'))
                                    ->dateTime(),
                            ])->columns(4),
                    ]),
            ]);
    }
}
