<?php

declare(strict_types=1);

use Filagora\Cms\BlockTypes\BlockType;
use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\BlockTypes\Fields\Field;
use Filagora\Cms\BlockTypes\Fields\Items;
use Filagora\Cms\BlockTypes\Fields\Media;
use Filagora\Cms\BlockTypes\Fields\ScalarField;
use Filagora\Cms\BlockTypes\Fields\ScalarKind;
use Filagora\Cms\BlockTypes\Fields\StringList;
use Filagora\Cms\BlockTypes\GenericBlockTypes;
use Filagora\Cms\Filament\Resources\CmsBlocks\Pages\CreateCmsBlock;
use Filagora\Cms\Filament\Resources\CmsBlocks\Pages\EditCmsBlock;
use Filagora\Cms\Filament\Resources\CmsPages\Pages\EditCmsPage;
use Filagora\Cms\Filament\Resources\CmsPages\RelationManagers\BlocksRelationManager;
use Filagora\Cms\Models\CmsBlock;
use Filagora\Cms\Models\CmsPage;
use Filagora\Cms\Services\PageDrafts;
use Filagora\Cms\Tests\Support\TestUser;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $user = TestUser::make('Editor');
    UserEntitlementGrant::create(['user_id' => $user->id, 'entitlement_key' => 'filagora.cms.manage', 'grant_type' => 'manual']);
    actingAs($user);
});

/**
 * A value for every field the form shows, none of them a default.
 *
 * @param  list<Field>  $fields
 * @return array<string, mixed>
 */
function filledValues(array $fields): array
{
    $values = [];

    foreach ($fields as $field) {
        // A field that stays hidden is not saved, so it is left empty.
        foreach ($field->visibleWhen ?? [] as $sibling => $expected) {
            if (($values[$sibling] ?? null) !== $expected) {
                continue 2;
            }
        }

        if ($field instanceof ScalarField) {
            $values[$field->key] = match ($field->kind) {
                ScalarKind::Url => 'https://example.test/'.$field->key,
                // The card aside is the one with a list of its own.
                ScalarKind::Select => $field->key === 'aside_type' ? 'card' : (string) array_key_last($field->options),
                ScalarKind::Toggle => true,
                ScalarKind::Number => 2,
                default => 'Value of '.$field->key,
            };
        } elseif ($field instanceof StringList) {
            $values[$field->key] = ['First of '.$field->key, 'Second of '.$field->key];
        } elseif ($field instanceof Items) {
            $values[$field->key] = [filledValues($field->fields), filledValues($field->fields)];
        } elseif ($field instanceof Media) {
            $values[$field->urlKey] = 'https://example.test/image.jpg';

            if ($field->altKey !== null) {
                $values[$field->altKey] = 'Alt text';
            }
        }
    }

    return $values;
}

/**
 * Values as the form holds them: each entry of a string list sits under `text`.
 *
 * @param  list<Field>  $fields
 * @param  array<string, mixed>  $values
 * @return array<string, mixed>
 */
function asFormState(array $fields, array $values): array
{
    foreach ($fields as $field) {
        if ($field instanceof StringList) {
            $values[$field->key] = array_map(fn (string $text): array => ['text' => $text], $values[$field->key] ?? []);
        } elseif ($field instanceof Items) {
            $values[$field->key] = array_map(fn (array $item): array => asFormState($field->fields, $item), $values[$field->key] ?? []);
        }
    }

    return $values;
}

function formType(string $key): BlockType
{
    return app(BlockTypeRegistry::class)->get($key) ?? throw new RuntimeException("No block type {$key}");
}

/**
 * @return array<string, mixed>
 */
function filledData(string $key): array
{
    return formType($key)->normalize(filledValues(formType($key)->fields));
}

function draftPage(): CmsPage
{
    $page = CmsPage::create(['slug' => 'p', 'title' => 'P'])->refresh();
    app(PageDrafts::class)->ensureDraft($page);

    return $page;
}

function pageBlock(CmsPage $page, string $type): CmsBlock
{
    return $page->draftBlocks()->create(['type' => $type, 'name' => 'Block', 'sort_order' => 1, 'data' => filledData($type), 'is_reusable' => false, 'is_published' => false]);
}

function blocksManager(CmsPage $page): Testable
{
    return Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class]);
}

$genericTypes = array_map(fn (BlockType $type): string => $type->key, GenericBlockTypes::all());

it('leaves a page block\'s content as it was when it is opened and saved', function (string $key) {
    $page = draftPage();
    $block = pageBlock($page, $key);

    blocksManager($page)->callTableAction('edit', $block)->assertHasNoTableActionErrors();

    expect($block->refresh()->data)->toEqual(filledData($key));
})->with($genericTypes);

it('leaves a reusable block\'s content as it was when it is opened and saved', function (string $key) {
    $block = CmsBlock::create(['type' => $key, 'name' => 'Block', 'slug' => 'block', 'sort_order' => 0, 'data' => filledData($key), 'is_reusable' => true, 'is_published' => false]);

    Livewire::test(EditCmsBlock::class, ['record' => $block->getKey()])->call('save')->assertHasNoFormErrors();

    expect($block->draftCopy()->sole()->data)->toEqual(filledData($key));
})->with($genericTypes);

it('loads each stored paragraph into its own entry', function (string $key) {
    $page = draftPage();
    $block = $page->draftBlocks()->create(['type' => $key, 'name' => 'Block', 'sort_order' => 1, 'data' => ['paragraphs' => ['One', 'Two']], 'is_reusable' => false, 'is_published' => false]);

    $state = blocksManager($page)->mountTableAction('edit', $block)->get('mountedActions.0.data.data.paragraphs');

    expect(array_values($state))->toBe([['text' => 'One'], ['text' => 'Two']]);
})->with(['split_info_panel', 'comparison_panel']);

dataset('type switches', [
    'list to grouped entries' => ['feature_list', 'accordion_list'],
    'grouped entries to list' => ['accordion_list', 'feature_list'],
    'no list to nested lists' => ['hero', 'comparison_matrix'],
    'paragraphs to other paragraphs' => ['split_info_panel', 'comparison_panel'],
]);

it('saves the new type\'s content after the type of an open page block is changed', function (string $from, string $to) {
    $page = draftPage();
    $block = pageBlock($page, $from);

    blocksManager($page)
        ->mountTableAction('edit', $block)
        ->fillForm(['type' => $to])
        ->fillForm(['data' => asFormState(formType($to)->fields, filledData($to))])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors();

    expect($block->refresh()->type)->toBe($to)
        ->and($block->data)->toEqual(filledData($to));
})->with('type switches');

it('saves the chosen type\'s content after the type of a new reusable block is changed', function (string $from, string $to) {
    Livewire::test(CreateCmsBlock::class)
        ->fillForm(['type' => $from])
        ->fillForm(['type' => $to, 'slug' => 'block', 'sort_order' => 0])
        ->fillForm(['data' => asFormState(formType($to)->fields, filledData($to))])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CmsBlock::where('slug', 'block')->sole()->data)->toEqual(filledData($to));
})->with('type switches');
