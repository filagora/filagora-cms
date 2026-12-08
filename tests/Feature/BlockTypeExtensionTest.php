<?php

declare(strict_types=1);

use Filagora\Cms\BlockTypes\BlockType;
use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\BlockTypes\Fields\Field;
use Filagora\Cms\Filament\Blocks\BlockForm;

/** Adds a field before and after every type's own, and renames a type's `title`. */
function headingExtension(BlockType $type): BlockType
{
    $own = array_map(
        static fn (Field $field): Field => $field->key === 'title' ? $field->relabel('Sub-heading') : $field,
        $type->fields,
    );

    return $type->withFields([Field::text('heading', 'Heading'), ...$own, Field::select('background', 'Background', ['' => 'As is', 'white' => 'White'], '')]);
}

it('applies a profile\'s extension to every type with a form, whenever the type was registered', function () {
    $registry = app(BlockTypeRegistry::class);
    $registry->extend(headingExtension(...));
    $registry->register(new BlockType('late', 'Late', description: 'Registered after.', fields: [Field::text('title', 'Title')]));

    $keys = fn (BlockType $type): array => array_map(fn (Field $field): string => $field->key, $type->fields);

    expect($keys($registry->get('divider')))->toBe(['heading', 'style', 'background'])
        ->and($keys($registry->get('late')))->toBe(['heading', 'title', 'background'])
        ->and($keys($registry->all()['late']))->toBe(['heading', 'title', 'background'])
        ->and($registry->get('late')->description)->toBe('Registered after.')
        ->and($registry->get('late')->fields[1]->label)->toBe('Sub-heading')
        ->and($registry->options()['late'])->toBe('Late');
});

it('saves and loads the added fields with the block\'s own', function () {
    app(BlockTypeRegistry::class)->extend(headingExtension(...));

    $stored = BlockForm::prepare(['type' => 'divider', 'data' => ['heading' => ' Plans ', 'style' => 'dashed', 'background' => 'white']]);
    $older = BlockForm::fill(['type' => 'divider', 'data' => ['style' => 'dashed']]);

    expect($stored['data'])->toBe(['heading' => 'Plans', 'style' => 'dashed', 'background' => 'white'])
        ->and($older['data'])->toBe(['heading' => '', 'style' => 'dashed', 'background' => '']);
});

it('does not give a type without a form one, so its stored content is kept', function () {
    $registry = app(BlockTypeRegistry::class);
    $registry->extend(headingExtension(...));
    $registry->register(new BlockType('profile_only', 'Profile only'));

    expect($registry->get('profile_only')->hasForm())->toBeFalse()
        ->and(BlockForm::prepare(['type' => 'profile_only', 'data' => ['a' => 1]]))->not->toHaveKey('data');
});

it('keeps everything else about a field when it is relabelled', function () {
    $select = Field::select('columns', 'Columns', ['2' => 'Two'], '2', 'How many.')->asInteger()->showWhen(['kind' => 'grid']);
    $list = Field::strings('points', 'Points', markdown: true, itemLabel: 'Point');
    $items = Field::items('items', 'Items', [Field::text('title', 'Title')], titleKey: 'title', max: 3);
    $media = Field::media('Image', 'asset_id', 'url', 'alt');

    foreach ([$select, $list, $items, $media] as $field) {
        $renamed = $field->relabel('Other');

        expect($renamed->label)->toBe('Other')
            ->and($field->label)->not->toBe('Other')
            ->and([...get_object_vars($renamed), 'label' => $field->label])->toEqual(get_object_vars($field));
    }
});
