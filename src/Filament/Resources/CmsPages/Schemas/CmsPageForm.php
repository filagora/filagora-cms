<?php

declare(strict_types=1);

namespace Filagora\Cms\Filament\Resources\CmsPages\Schemas;

use Closure;
use Filagora\Cms\Contracts\PageAppearanceSupport;
use Filagora\Cms\Contracts\PageLayoutSupport;
use Filagora\Cms\Filament\Resources\CmsPages\Pages\EditCmsPage;
use Filagora\Cms\Models\CmsPage;
use Filagora\Cms\Support\Models;
use Filagora\Cms\Support\PageAppearance;
use Filagora\Cms\Support\WorkflowLabels;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

class CmsPageForm
{
    /** The excerpt and the SEO description are short summaries, though their columns hold far more. */
    private const SUMMARY_MAX_LENGTH = 500;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'xl' => 2])->schema([
                    Grid::make(1)->schema([
                        self::contentSection(),
                        self::appearanceSection(),
                        self::seoSection(),
                    ]),
                    Grid::make(1)->schema([
                        View::make('filagora-cms::filament.pending-changes')
                            ->viewData(['record' => $schema->getRecord()])
                            ->visible(fn (?CmsPage $record): bool => $record !== null),
                        self::publishingSection(),
                        View::make('filagora-cms::filament.page-blocks-panel')
                            ->viewData(['record' => $schema->getRecord(), 'pageClass' => EditCmsPage::class])
                            ->visible(fn (?CmsPage $record): bool => $record !== null),
                    ]),
                ]),
            ]);
    }

    public static function contentSection(): Section
    {
        return Section::make(__('filagora-cms::ui.cms_page_form.page_content'))
            ->description(__('filagora-cms::ui.cms_page_form.set_the_page_label_heading_url_and'))
            ->columnSpan(1)
            ->schema([
                TextInput::make('title')
                    ->label(__('filagora-cms::ui.cms_page_form.page_label'))
                    ->required()
                    ->maxLength(255)
                    ->helperText(__('filagora-cms::ui.cms_page_form.page_label_help'))
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                        if (($get('slug') ?? '') === Str::slug((string) $old)) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('page_heading')
                    ->label(__('filagora-cms::ui.cms_page_form.page_heading'))
                    ->maxLength(255)
                    ->helperText(__('filagora-cms::ui.cms_page_form.page_heading_help')),
                TextInput::make('slug')
                    ->label(__('filagora-cms::ui.cms_page_form.slug'))
                    ->required()
                    ->maxLength(255)
                    ->unique(table: (new (Models::class('page')))->getTable(), column: 'slug', ignorable: fn (?CmsPage $record) => $record)
                    ->live(onBlur: true)
                    ->helperText(__('filagora-cms::ui.cms_page_form.used_for_the_default_page_route')),
                TextInput::make('custom_route')
                    ->label(__('filagora-cms::ui.cms_page_form.custom_route'))
                    ->maxLength(255)
                    ->nullable()
                    ->live(onBlur: true)
                    ->placeholder(__('filagora-cms::ui.cms_page_form.mycustompath'))
                    ->rule('regex:/^\/?[A-Za-z0-9\-_\/]+$/')
                    ->validationMessages(['regex' => 'The custom route may only contain letters, numbers, dashes, underscores, and forward slashes.'])
                    ->rule(fn (?CmsPage $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        // The table keeps routes as `/x/y`, so `x`, `/x` and `x/` are one route.
                        $route = CmsPage::normalizeRoute(is_string($value) ? $value : null);

                        if ($route === null) {
                            return;
                        }

                        $taken = Models::class('page')::query()
                            ->where('custom_route', $route)
                            ->when($record !== null, fn ($query) => $query->whereKeyNot($record->getKey()))
                            ->exists();

                        if ($taken) {
                            $fail('Another page already uses this custom route.');
                        }
                    })
                    ->helperText(__('filagora-cms::ui.cms_page_form.use_this_when_the_page_should'))
                    ->columnSpanFull(),
                Textarea::make('excerpt')
                    ->label(__('filagora-cms::ui.cms_page_form.excerpt'))
                    ->rows(4)
                    ->maxLength(self::SUMMARY_MAX_LENGTH)
                    ->columnSpanFull()
                    ->helperText(__('filagora-cms::ui.cms_page_form.plain_text_summary', ['max' => self::SUMMARY_MAX_LENGTH])),
                Select::make('tag_ids')
                    ->label(__('filagora-cms::ui.cms_page_form.tags'))
                    ->options(fn (): array => Models::class('tag')::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->columnSpanFull()
                    ->helperText(__('filagora-cms::ui.cms_page_form.groups_related_pages')),
            ])
            ->columns(2);
    }

    public static function publishingSection(): Section
    {
        return Section::make(__('filagora-cms::ui.cms_page_form.publishing'))
            ->description(__('filagora-cms::ui.cms_page_form.changes_are_saved_to_a_draft'))
            ->columnSpan(1)
            ->schema([
                Placeholder::make('workflow_status')
                    ->label(__('filagora-cms::ui.cms_page_form.status'))
                    ->content(fn (?CmsPage $record): string => $record === null
                        ? 'New pages start as drafts and are not public until published.'
                        : app(WorkflowLabels::class)->describePage($record))
                    ->visible(fn (?CmsPage $record): bool => $record !== null),
            ])
            ->columns(1);
    }

    /**
     * A character count for a field's hint. The page counts again in the browser as the editor types.
     */
    private static function characterCount(?string $state, string $template): Htmlable
    {
        return view('filagora-cms::filament.character-count', ['count' => mb_strlen((string) $state), 'template' => $template]);
    }

    /**
     * The background and border choices, shown only for pages the site says it draws them for.
     */
    public static function appearanceSection(): Section
    {
        return Section::make(__('filagora-cms::ui.cms_page_form.appearance'))
            ->description(__('filagora-cms::ui.cms_page_form.how_the_content_area_is_drawn'))
            ->columnSpan(1)
            ->visible(fn (Get $get): bool => self::drawsAppearance($get) || app(PageLayoutSupport::class)->offersLayoutChoice())
            ->schema([
                Select::make('layout_style')
                    ->label(__('filagora-cms::ui.cms_page_form.layout'))
                    ->options(PageAppearance::layouts())
                    ->placeholder(__('filagora-cms::ui.page_appearance.layout_automatic'))
                    ->helperText(__('filagora-cms::ui.cms_page_form.layout_help'))
                    ->live()
                    ->visible(fn (): bool => app(PageLayoutSupport::class)->offersLayoutChoice())
                    ->columnSpanFull(),
                Select::make('background_style')
                    ->label(__('filagora-cms::ui.cms_page_form.background'))
                    ->options(PageAppearance::backgrounds())
                    ->placeholder(__('filagora-cms::ui.page_appearance.default'))
                    ->helperText(__('filagora-cms::ui.cms_page_form.background_help'))
                    ->visible(fn (Get $get): bool => self::drawsAppearance($get)),
                Select::make('border_style')
                    ->label(__('filagora-cms::ui.cms_page_form.border'))
                    ->options(PageAppearance::borders())
                    ->placeholder(__('filagora-cms::ui.page_appearance.default'))
                    ->helperText(__('filagora-cms::ui.cms_page_form.border_help'))
                    ->visible(fn (Get $get): bool => self::drawsAppearance($get)),
            ])
            ->columns(2);
    }

    /**
     * Whether the page is drawn with the background and border choices: its template draws them, or
     * the editor chose the framed layout, which does.
     */
    private static function drawsAppearance(Get $get): bool
    {
        return $get('layout_style') === PageAppearance::LAYOUT_FRAMED
            || app(PageAppearanceSupport::class)->supportsAppearance(
                filled($get('slug')) ? trim((string) $get('slug')) : null,
                CmsPage::normalizeRoute($get('custom_route')),
            );
    }

    public static function seoSection(): Section
    {
        return Section::make(__('filagora-cms::ui.cms_page_form.seo'))
            ->description(__('filagora-cms::ui.cms_page_form.optional_fields_for_search_engines_and'))
            ->columnSpan(1)
            ->schema([
                TextInput::make('seo_title')
                    ->label(__('filagora-cms::ui.cms_page_form.seo_title'))
                    ->maxLength(255)
                    ->helperText(__('filagora-cms::ui.cms_page_form.seo_title_help'))
                    ->hint(fn (?string $state): Htmlable => self::characterCount($state, __('filagora-cms::ui.cms_page_form.seo_title_count'))),
                Textarea::make('seo_description')
                    ->label(__('filagora-cms::ui.cms_page_form.seo_description'))
                    ->validationAttribute(__('filagora-cms::ui.cms_page_form.seo_description'))
                    ->rows(3)
                    ->maxLength(self::SUMMARY_MAX_LENGTH)
                    ->columnSpanFull()
                    ->helperText(__('filagora-cms::ui.cms_page_form.seo_description_help', ['max' => self::SUMMARY_MAX_LENGTH]))
                    ->hint(fn (?string $state): Htmlable => self::characterCount($state, __('filagora-cms::ui.cms_page_form.seo_description_count'))),
            ])
            ->columns(1);
    }
}
