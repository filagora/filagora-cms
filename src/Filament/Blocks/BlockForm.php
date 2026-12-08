<?php

declare(strict_types=1);

namespace Filagora\Cms\Filament\Blocks;

use Filagora\Cms\BlockTypes\BlockType;
use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\BlockTypes\Fields\Field;
use Filagora\Cms\BlockTypes\Fields\Items;
use Filagora\Cms\BlockTypes\Fields\Media;
use Filagora\Cms\BlockTypes\Fields\ScalarField;
use Filagora\Cms\BlockTypes\Fields\ScalarKind;
use Filagora\Cms\BlockTypes\Fields\StringList;
use Filagora\Cms\Filament\Forms\CmsMarkdownEditor;
use Filagora\Cms\Filament\Resources\CmsMediaAssets\CmsMediaAssetResource;
use Filagora\Cms\Filament\Resources\CmsMediaAssets\Schemas\CmsMediaAssetForm;
use Filagora\Cms\Media\MediaAssets;
use Filagora\Cms\Media\MediaUploads;
use Filagora\Cms\Models\CmsBlock;
use Filagora\Cms\Models\CmsMediaAsset;
use Filagora\Cms\Support\Models;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;

/**
 * The form of a block (type, name, order, and the content fields of its type) and the two
 * conversions around it: a stored block into form state (`fill`), form state into what to store
 * (`prepare`). A block of a registered type with fields gets a form built from those fields. Any
 * other type (unknown, or registered without fields) has no content to edit here: its stored
 * content is left exactly as it is, and the form says so.
 *
 * Form state keeps a typed block's content under `data`, so the saved JSON is that state, cleaned.
 */
final class BlockForm
{
    /**
     * The type, name and order fields, and the content fields for the block's type.
     *
     * @return list<Component>
     */
    public static function components(): array
    {
        $registry = app(BlockTypeRegistry::class);

        $components = [
            Select::make('type')
                ->label(__('filagora-cms::ui.block_form.type'))
                ->options(function (?CmsBlock $record) use ($registry): array {
                    $options = $registry->options();

                    if ($record !== null && ! isset($options[$record->type])) {
                        $options[$record->type] = $registry->label($record->type);
                    }

                    return $options;
                })
                ->required()
                ->searchable()
                ->live()
                ->afterStateUpdated(function (Set $set, ?string $state) use ($registry): void {
                    // Content is per type: start the new type from its defaults.
                    $set('data', $registry->get((string) $state)?->hydrate([]) ?? []);
                }),
            TextInput::make('name')->label(__('filagora-cms::ui.block_form.name'))->maxLength(255),
            TextInput::make('sort_order')->label(__('filagora-cms::ui.block_form.display_order'))->numeric()->minValue(0)->default(0)->required()
                ->helperText(__('filagora-cms::ui.block_form.lower_values_appear_first')),
        ];

        // Only the chosen type's fields are built. Types share field keys with different shapes, and
        // a hidden field still reads, and reshapes, the state under its key.
        $current = fn (Get $get): ?BlockType => $registry->get((string) $get('type'));

        $components[] = Group::make([
            Group::make()
                ->schema(fn (Get $get): array => self::fields($current($get)->fields ?? []))
                ->statePath('data')
                ->key('block-data')
                ->columnSpanFull(),
        ])
            ->visible(fn (Get $get): bool => $current($get)?->hasForm() ?? false)
            ->columnSpanFull();

        $components[] = Placeholder::make('no_content_form')
            ->hiddenLabel()
            ->content(function (Get $get) use ($registry): string {
                $key = (string) $get('type');

                return match (true) {
                    $key === '' => __('filagora-cms::ui.block_form.choose_a_block_type_to_begin'),
                    $registry->get($key) === null => __('filagora-cms::ui.block_form.type_not_available_content_kept'),
                    default => __('filagora-cms::ui.block_form.type_has_no_editable_content'),
                };
            })
            ->visible(fn (Get $get): bool => ! ($current($get)?->hasForm() ?? false))
            ->columnSpanFull();

        return $components;
    }

    /**
     * Form state for a stored block.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    public static function fill(array $record): array
    {
        $type = app(BlockTypeRegistry::class)->get((string) ($record['type'] ?? ''));
        $data = is_array($record['data'] ?? null) ? $record['data'] : [];

        if ($type?->hasForm()) {
            $record['data'] = $type->hydrate($data);

            return $record;
        }

        $record['data'] = [];

        return $record;
    }

    /**
     * What to store for submitted form state.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public static function prepare(array $form): array
    {
        $type = app(BlockTypeRegistry::class)->get((string) ($form['type'] ?? ''));
        $submitted = is_array($form['data'] ?? null) ? $form['data'] : [];

        if ($type?->hasForm()) {
            $form['data'] = $type->normalize($submitted);
        } else {
            // No form shows this type's content, so the form has nothing to say about it: leaving the key
            // out lets a save keep what is stored.
            unset($form['data']);
        }

        return $form;
    }

    /**
     * @param  list<Field>  $fields
     * @return list<Component>
     */
    public static function fields(array $fields): array
    {
        $components = [];

        foreach ($fields as $field) {
            array_push($components, ...self::component($field));
        }

        return $components;
    }

    /**
     * @return list<Component>
     */
    private static function component(Field $field): array
    {
        $components = match (true) {
            $field instanceof ScalarField => [self::scalar($field)],
            $field instanceof StringList => [self::stringList($field)],
            $field instanceof Items => [self::items($field)],
            $field instanceof Media => self::media($field),
            default => [],
        };

        if ($field->visibleWhen !== null) {
            $conditions = $field->visibleWhen;

            return [Group::make($components)
                ->visible(fn (Get $get): bool => collect($conditions)->every(fn (mixed $expected, string $sibling): bool => ($get($sibling) ?? self::defaultOf($field, $sibling)) === $expected))
                ->columnSpanFull()];
        }

        return $components;
    }

    /**
     * What a sibling select holds before the editor touches it: its default, which is what is stored.
     */
    private static function defaultOf(Field $field, string $sibling): ?string
    {
        foreach (app(BlockTypeRegistry::class)->all() as $type) {
            foreach ($type->fields as $candidate) {
                if ($candidate instanceof ScalarField && $candidate->key === $sibling && $candidate->kind === ScalarKind::Select) {
                    return $candidate->default;
                }
            }
        }

        return null;
    }

    private static function scalar(ScalarField $field): Component
    {
        $component = match ($field->kind) {
            ScalarKind::Text, ScalarKind::Url => TextInput::make($field->key)->maxLength($field->kind === ScalarKind::Url ? 2048 : 500),
            ScalarKind::Textarea => Textarea::make($field->key)->rows($field->rows)->columnSpanFull(),
            ScalarKind::Markdown => CmsMarkdownEditor::make($field->key)->rows($field->rows)->columnSpanFull(),
            ScalarKind::Select => Select::make($field->key)->options($field->options)->default($field->default)->native(false),
            ScalarKind::Toggle => Toggle::make($field->key)->default(false),
            ScalarKind::Number => TextInput::make($field->key)->numeric()->minValue(1),
        };

        $component->label($field->label);

        // A Markdown editor already carries the note about Markdown.
        $help = $field->kind !== ScalarKind::Markdown ? $field->help : null;

        if ($field->counter) {
            $note = $field->kind === ScalarKind::Markdown ? __('filagora-cms::ui.cms_markdown_editor.markdown_is_supported_inline_html_in') : (string) $help;

            $component->helperText(fn (Component $component): HtmlString => self::counted($component->getStatePath(), $note));
        } elseif ($help !== null) {
            $component->helperText($help);
        }

        return $component;
    }

    /**
     * Help text with a count of the characters typed, kept up to date in the browser.
     */
    private static function counted(string $statePath, string $note): HtmlString
    {
        $count = '($wire.$get('.Js::from($statePath).') ?? \'\').length';
        $suffix = Js::from(' '.__('filagora-cms::ui.block_form.characters'));

        return new HtmlString(e($note).' <span x-data x-text="'.e($count.' + '.$suffix).'"></span>');
    }

    private static function stringList(StringList $field): Component
    {
        $entry = $field->markdown
            ? CmsMarkdownEditor::make('text')->label($field->itemLabel)->rows(3)->required()
            : TextInput::make('text')->label($field->itemLabel)->required();

        return Repeater::make($field->key)
            ->label($field->label)
            ->simple($entry)
            ->defaultItems(0)
            ->addActionLabel('Add '.mb_strtolower($field->itemLabel))
            ->reorderableWithButtons()
            ->helperText($field->help)
            ->columnSpanFull();
    }

    private static function items(Items $field): Component
    {
        $titleKey = $field->titleKey;

        return Repeater::make($field->key)
            ->label($field->label)
            ->schema(self::fields($field->fields))
            ->defaultItems(0)
            ->addActionLabel('Add')
            ->reorderableWithButtons()
            ->cloneable()
            ->collapsible()
            ->collapsed()
            ->itemLabel(fn (array $state): ?string => $titleKey !== null && filled($state[$titleKey] ?? null) ? (string) $state[$titleKey] : null)
            ->maxItems($field->max)
            ->helperText($field->help)
            ->columnSpanFull();
    }

    /**
     * @return list<Component>
     */
    private static function media(Media $field): array
    {
        $components = [
            Select::make($field->assetKey)
                ->label($field->label)
                ->options(fn (): array => self::imageOptions())
                ->searchable()
                ->helperText($field->help ?? __('filagora-cms::ui.block_form.pick_an_image_or_upload_a_new_one'))
                ->createOptionForm(self::uploadForm())
                ->createOptionUsing(fn (array $data): int => self::createUploadedAsset($data))
                ->createOptionAction(fn (Action $action): Action => $action
                    ->label(__('filagora-cms::ui.block_form.upload_a_new_image'))
                    ->tooltip(__('filagora-cms::ui.block_form.upload_a_new_image'))
                    ->modalHeading(__('filagora-cms::ui.block_form.upload_a_new_image'))
                    ->modalSubmitActionLabel(__('filagora-cms::ui.block_form.upload'))
                    ->visible(fn (): bool => CmsMediaAssetResource::canCreate())),
            // Carries the address of an image saved before images had to come from the library.
            Hidden::make($field->urlKey),
        ];

        if ($field->altKey !== null) {
            $components[] = TextInput::make($field->altKey)->label(__('filagora-cms::ui.block_form.alt_text'))->helperText(__('filagora-cms::ui.block_form.if_left_blank_the_chosen_images'));
        }

        return $components;
    }

    /**
     * The fields of the upload offered beside the picker: the file and its alt text, stored at the
     * root of the media library like any other upload.
     *
     * @return list<Component>
     */
    private static function uploadForm(): array
    {
        return [
            MediaUploads::configure(FileUpload::make('path'))
                ->label(__('filagora-cms::ui.block_form.image_file'))
                ->disk('public')
                ->directory(CmsMediaAssetForm::ROOT)
                ->visibility('public')
                ->image()
                ->storeFileNamesIn('filename')
                ->required(),
            TextInput::make('alt_text')
                ->label(__('filagora-cms::ui.block_form.alt_text'))
                ->maxLength(255)
                ->helperText(__('filagora-cms::ui.cms_media_asset_form.describe_the_image_for_people_who')),
        ];
    }

    /**
     * Records an upload from the picker in the media library and returns its id, which the picker selects.
     *
     * @param  array<string, mixed>  $data
     */
    public static function createUploadedAsset(array $data): int
    {
        $path = trim((string) ($data['path'] ?? ''));
        $filename = trim((string) ($data['filename'] ?? ''));

        $asset = app(MediaAssets::class)->createFromUploadedPaths(
            [$path],
            $filename !== '' ? [$path => $filename] : [],
            auth()->id(),
        )->first();

        $asset->forceFill(['alt_text' => trim((string) ($data['alt_text'] ?? '')) ?: null])->save();

        return (int) $asset->id;
    }

    /**
     * @return array<int, string>
     */
    private static function imageOptions(): array
    {
        $options = [];

        /** @var CmsMediaAsset $asset */
        foreach (Models::class('media_asset')::query()->where('mime_type', 'like', 'image/%')->orderBy('filename')->get() as $asset) {
            $options[(int) $asset->id] = $asset->filename.' ('.$asset->path.')';
        }

        return $options;
    }
}
