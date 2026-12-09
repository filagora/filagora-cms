<?php

declare(strict_types=1);

namespace Filagora\Cms\Filament\Resources\CmsPages\Tables;

use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsPage;
use Filagora\Cms\Support\WorkflowLabels;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CmsPagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['draft', 'tags']))
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('custom_route')->placeholder('-')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(__('filagora-cms::ui.cms_pages_table.state'))
                    ->badge()
                    ->state(fn (CmsPage $record): string => app(WorkflowLabels::class)->pageBadge($record)['label'])
                    ->color(fn (CmsPage $record): string => app(WorkflowLabels::class)->pageBadge($record)['color']),
                TextColumn::make('published_at')->label(__('filagora-cms::ui.cms_pages_table.first_published'))->dateTime()->sortable()->toggleable(),
                TextColumn::make('tags.name')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label(__('filagora-cms::ui.cms_pages_table.last_published'))->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(CmsPageStatus::options()),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([EditAction::make()])
            ->recordActionsPosition(RecordActionsPosition::BeforeCells)
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
