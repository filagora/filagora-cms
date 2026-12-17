<?php

declare(strict_types=1);

use Filagora\Cms\BlockTypes\BlockType;
use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\BlockTypes\Fields\Field;
use Filagora\Cms\BlockTypes\Fields\Items;
use Filagora\Cms\BlockTypes\Fields\Media;
use Filagora\Cms\BlockTypes\Fields\ScalarField;

function optionsType(string $key): BlockType
{
    return app(BlockTypeRegistry::class)->get($key) ?? throw new RuntimeException("No block type {$key}");
}

function optionsField(array $fields, string $key): Field
{
    foreach ($fields as $field) {
        if ($field->key === $key) {
            return $field;
        }
    }

    throw new RuntimeException("No field {$key}");
}

it('lets a feature list be numbered and set in up to three columns, and keeps an older one as it was', function () {
    $type = optionsType('feature_list');

    expect($type->normalize($type->hydrate(['items' => ['One']])))->toMatchArray(['list_style' => 'bulleted', 'columns' => 1])
        ->and($type->normalize(['list_style' => 'numbered', 'columns' => '3']))->toMatchArray(['list_style' => 'numbered', 'columns' => 3])
        ->and(optionsField($type->fields, 'columns')->options)->toBe([1 => 'One', 2 => 'Two', 3 => 'Three']);
});

it('offers a call-to-action band with no background, and counts the characters of its body', function () {
    $fields = optionsType('cta_band')->fields;

    expect(optionsField($fields, 'theme')->options)->toBe(['dark' => 'Dark centered band', 'warm' => 'Warm band', 'none' => 'No background'])
        ->and(optionsField($fields, 'body')->counter)->toBeTrue();
});

it('picks a logo from the media library and keeps the address of one saved before', function () {
    $items = optionsField(optionsType('logo_grid')->fields, 'items');
    assert($items instanceof Items);

    $saved = optionsType('logo_grid')->normalize(optionsType('logo_grid')->hydrate(['items' => [['name' => 'Acme', 'image_url' => 'https://cdn.example.test/a.png']]]));

    expect(optionsField($items->fields, 'name')->label)->toBe('Logo label')
        ->and(optionsField($items->fields, 'url')->help)->toContain('full address')
        ->and(optionsField($items->fields, 'image_asset_id'))->toBeInstanceOf(Media::class)
        ->and($saved['items'][0])->toMatchArray(['image_asset_id' => null, 'image_url' => 'https://cdn.example.test/a.png'])
        ->and(optionsType('logo_grid')->allMediaPaths())->toContain('items.*.image_asset_id');
});

it('lets a testimonial carry a library photo and a star rating, five by default', function () {
    $items = optionsField(optionsType('testimonial_slider')->fields, 'items');
    assert($items instanceof Items);

    $saved = optionsType('testimonial_slider')->normalize(optionsType('testimonial_slider')->hydrate(['items' => [['name' => 'Ada', 'quote' => 'Great.']]]));

    expect(optionsField($items->fields, 'image_asset_id'))->toBeInstanceOf(Media::class)
        ->and(optionsField($items->fields, 'stars')->options)->toHaveKeys(['5', '0'])
        ->and($saved['items'][0])->toMatchArray(['name' => 'Ada', 'stars' => 5, 'quote' => 'Great.', 'image_asset_id' => null])
        ->and(optionsType('testimonial_slider')->allMediaPaths())->toContain('items.*.image_asset_id');
});

it('takes Markdown in a testimonial quote and offers each card a background, as is by default', function () {
    $items = optionsField(optionsType('testimonial_slider')->fields, 'items');
    assert($items instanceof Items);

    $saved = optionsType('testimonial_slider')->normalize(['items' => [
        ['name' => 'Ada', 'quote' => '**Great.**'],
        ['name' => 'Grace', 'quote' => '<em>Fine.</em>', 'card_background' => 'white'],
    ]]);

    expect(optionsField($items->fields, 'card_background')->options)->toHaveKeys(['as_is', 'white', 'none'])
        ->and(array_column($saved['items'], 'card_background'))->toBe(['as_is', 'white'])
        ->and(array_column($saved['items'], 'quote'))->toBe(['**Great.**', '<em>Fine.</em>']);
});

it('offers a comparison panel an eyebrow alignment of its own and a side line under the aside', function () {
    $fields = optionsType('comparison_panel')->fields;
    $saved = optionsType('comparison_panel')->normalize([]);

    expect(optionsField($fields, 'eyebrow_align')->options)->toHaveKeys(['left', 'center', 'right'])
        ->and($saved)->toMatchArray(['eyebrow_align' => 'left', 'aside_icon_class' => '', 'aside_text' => '']);
});

it('lets an icon callout show a library image', function () {
    expect(optionsField(optionsType('icon_callout')->fields, 'image_asset_id'))->toBeInstanceOf(Media::class)
        ->and(optionsType('icon_callout')->allMediaPaths())->toContain('image_asset_id');
});

it('lets a site reword a field\'s help and change the fields of a repeated group, keeping the rest', function () {
    $field = Field::text('icon_class', 'Icon class')->showWhen(['kind' => 'a']);
    $items = Field::items('items', 'Cards', [$field], titleKey: 'title', max: 4);
    assert($field instanceof ScalarField);

    $reworded = $field->withHelp('Where to find one.');
    $changed = $items->withFields([$reworded]);

    expect($reworded->help)->toBe('Where to find one.')
        ->and($field->help)->toBeNull()
        ->and($reworded->visibleWhen)->toBe(['kind' => 'a'])
        ->and($changed->fields)->toBe([$reworded])
        ->and([$changed->key, $changed->titleKey, $changed->max])->toBe(['items', 'title', 4]);
});
