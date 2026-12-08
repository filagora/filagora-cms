<?php

declare(strict_types=1);

namespace Filagora\Cms\Filament\Resources\CmsBlocks\Tables;

use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\Models\CmsBlock;
use Filagora\Cms\Services\BlockDrafts;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CmsBlocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('draftCopy'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('filagora-cms::ui.cms_blocks_table.name'))->placeholder(__('filagora-cms::ui.cms_blocks_table.unnamed_block'))->searchable()->sortable(),
                TextColumn::make('slug')->searchable()->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => app(BlockTypeRegistry::class)->label($state)),
                IconColumn::make('is_published')->label(__('filagora-cms::ui.cms_blocks_table.published'))->boolean(),
                TextColumn::make('pending')
                    ->label(__('filagora-cms::ui.cms_blocks_table.draft'))
                    ->badge()
                    ->state(fn (CmsBlock $record): ?string => app(BlockDrafts::class)->hasPendingChanges($record) ? 'Unpublished changes' : null)
                    ->color('warning')
                    ->placeholder('—'),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(fn (): array => app(BlockTypeRegistry::class)->options()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('unpublish')
                    ->label(__('filagora-cms::ui.edit_cms_block.unpublish'))
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(__('filagora-cms::ui.edit_cms_block.unpublish_description'))
                    ->visible(fn (CmsBlock $record): bool => (bool) $record->is_published)
                    ->action(function (CmsBlock $record): void {
                        app(BlockDrafts::class)->setLive($record, false, auth()->user());
                        Notification::make()->success()->title(__('filagora-cms::ui.edit_cms_block.unpublished'))->send();
                    }),
                Action::make('publish')
                    ->label(__('filagora-cms::ui.edit_cms_block.publish'))
                    ->icon('heroicon-o-eye')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(__('filagora-cms::ui.edit_cms_block.publish_description'))
                    ->visible(fn (CmsBlock $record): bool => ! $record->is_published)
                    ->action(function (CmsBlock $record): void {
                        app(BlockDrafts::class)->setLive($record, true, auth()->user());
                        Notification::make()->success()->title(__('filagora-cms::ui.edit_cms_block.published'))->send();
                    }),
            ])
            ->recordActionsPosition(RecordActionsPosition::BeforeCells);
    }
}
