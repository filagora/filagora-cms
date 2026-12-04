<?php

declare(strict_types=1);

use Filagora\Cms\BlockTypes\BlockType;
use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\BlockTypes\Fields\Media;
use Filagora\Cms\BlockTypes\GenericBlockTypes;
use Filagora\Cms\Filament\Blocks\BlockForm;
use Filagora\Cms\Filament\Resources\CmsPages\Pages\EditCmsPage;
use Filagora\Cms\Filament\Resources\CmsPages\RelationManagers\BlocksRelationManager;
use Filagora\Cms\Models\CmsMediaAsset;
use Filagora\Cms\Models\CmsPage;
use Filagora\Cms\Services\PageDrafts;
use Filagora\Cms\Tests\Support\TestUser;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

function formLibraryImage(): CmsMediaAsset
{
    Storage::fake('public');
    Storage::disk('public')->put('cms-media/x.png', 'x');

    return CmsMediaAsset::create(['disk' => 'public', 'path' => 'cms-media/x.png', 'filename' => 'x.png', 'mime_type' => 'image/png'])->refresh();
}

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $user = TestUser::make('Editor');
    UserEntitlementGrant::create(['user_id' => $user->id, 'entitlement_key' => 'filagora.cms.manage', 'grant_type' => 'manual']);
    actingAs($user);
});

it('turns a stored typed block into form state, upgrading and defaulting', function () {
    $form = BlockForm::fill(['type' => 'divider', 'name' => 'Line', 'data' => null]);
    $legacy = BlockForm::fill(['type' => 'stat_strip', 'data' => ['title' => 'T', 'items' => ['Plain']]]);

    expect($form['data'])->toBe(['style' => 'solid'])
        ->and($legacy['data']['items'][0]['headline'])->toBe('Plain');
});

it('leaves the content of a block with no form exactly as stored', function () {
    app(BlockTypeRegistry::class)->register(new BlockType('profile_only', 'Profile only'));

    $form = BlockForm::fill(['type' => 'profile_only', 'name' => 'Odd', 'data' => ['a' => ['b' => 'é']]]);
    $stored = BlockForm::prepare($form);
    $unknown = BlockForm::prepare(BlockForm::fill(['type' => 'never_heard_of', 'name' => 'Old', 'data' => ['x' => 1]]));

    expect($form['data'])->toBe([])
        ->and($stored)->not->toHaveKey('data')
        ->and($stored['name'])->toBe('Odd')
        ->and($unknown)->not->toHaveKey('data');
});

it('saves a typed block by cleaning the form state', function () {
    $stored = BlockForm::prepare(['type' => 'divider', 'name' => 'Line', 'data' => ['style' => 'dashed', 'other' => 'dropped']]);

    expect($stored['data'])->toBe(['style' => 'dashed']);
});

it('builds a form for every generic type that opens, lists its fields and saves what it shows', function (string $key) {
    $page = CmsPage::create(['slug' => 'p', 'title' => 'P'])->refresh();
    app(PageDrafts::class)->ensureDraft($page);
    $type = app(BlockTypeRegistry::class)->get($key);
    $values = $type->hydrate([]);

    $manager = Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class]);
    $manager->callTableAction('create', data: ['type' => $key, 'name' => $key, 'sort_order' => 1, 'data' => $values])->assertHasNoTableActionErrors();

    expect($page->draftBlocks()->where('name', $key)->sole()->data)->toBe($type->normalize($values));
})->with(array_map(fn (BlockType $type): string => $type->key, GenericBlockTypes::all()));

it('starts a block from its type\'s defaults when the type is chosen', function () {
    $page = CmsPage::create(['slug' => 'p', 'title' => 'P'])->refresh();
    app(PageDrafts::class)->ensureDraft($page);

    Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
        ->mountTableAction('create')
        ->fillForm(['type' => 'cta_band'])
        ->assertSchemaStateSet(['data.theme' => 'dark', 'data.title' => '']);
});

it('clearing the picked image of a saved block clears its image, while an image saved by address survives a save', function () {
    $asset = formLibraryImage();

    $picked = BlockForm::fill(['type' => 'image', 'data' => ['asset_id' => $asset->id, 'url' => $asset->publicUrl(), 'alt' => '', 'caption' => '']]);
    $picked['data']['asset_id'] = null;

    $legacy = BlockForm::fill(['type' => 'image', 'data' => ['asset_id' => null, 'url' => 'https://cdn.example.test/old.png', 'alt' => '', 'caption' => '']]);

    expect(BlockForm::prepare($picked)['data'])->toMatchArray(['asset_id' => null, 'url' => ''])
        ->and(BlockForm::prepare($legacy)['data'])->toMatchArray(['asset_id' => null, 'url' => 'https://cdn.example.test/old.png']);
});

it('records an upload from the picker in the library, with its alt text and uploader, and returns its id', function () {
    Storage::fake('public');
    Storage::disk('public')->put('cms-media/new.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));

    $id = BlockForm::createUploadedAsset(['path' => 'cms-media/new.png', 'filename' => 'new.png', 'alt_text' => ' A pixel ']);
    $asset = CmsMediaAsset::findOrFail($id);

    expect($asset->path)->toBe('cms-media/new.png')
        ->and($asset->filename)->toBe('new.png')
        ->and($asset->alt_text)->toBe('A pixel')
        ->and($asset->uploaded_by_id)->toBe(auth()->id())
        ->and($asset->width())->toBe(1);
});

it('offers an upload beside the image picker, and an address only as a hidden carrier', function () {
    $page = CmsPage::create(['slug' => 'p', 'title' => 'P'])->refresh();
    app(PageDrafts::class)->ensureDraft($page);

    Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
        ->mountTableAction('create')
        ->fillForm(['type' => 'image'])
        ->assertSchemaComponentExists('block-data.asset_id', checkComponentUsing: fn ($component): bool => $component->hasCreateOptionActionFormSchema())
        ->assertSchemaComponentExists('block-data.url', checkComponentUsing: fn ($component): bool => $component instanceof Hidden);
});

it('shares the picker with the gallery, so its images can be uploaded the same way', function () {
    $gallery = app(BlockTypeRegistry::class)->get('gallery');

    expect($gallery->fields[0]->fields[0])->toBeInstanceOf(Media::class);
});

function galleryItems(int $count): array
{
    return array_map(fn (int $i): array => ['asset_id' => null, 'url' => "https://example.test/{$i}.png", 'alt' => "Image {$i}", 'caption' => ''], range(1, $count));
}

it('saves a gallery of up to 24 images and refuses a 25th', function () {
    $page = CmsPage::create(['slug' => 'p', 'title' => 'P'])->refresh();
    app(PageDrafts::class)->ensureDraft($page);

    $manager = Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class]);

    $manager->callTableAction('create', data: ['type' => 'gallery', 'name' => 'Full', 'sort_order' => 1, 'data' => ['items' => galleryItems(24)]])
        ->assertHasNoTableActionErrors();
    expect($page->draftBlocks()->where('name', 'Full')->sole()->data['items'])->toHaveCount(24);

    Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
        ->callTableAction('create', data: ['type' => 'gallery', 'name' => 'Over', 'sort_order' => 2, 'data' => ['items' => galleryItems(25)]])
        ->assertHasTableActionErrors();

    expect($page->draftBlocks()->where('name', 'Over')->exists())->toBeFalse();
});

it('keeps a gallery saved with more than 24 images as it is, and only refuses it when it is saved again', function () {
    $big = ['items' => galleryItems(30)];

    expect(BlockForm::fill(['type' => 'gallery', 'data' => $big])['data']['items'])->toHaveCount(30)
        ->and(BlockForm::prepare(BlockForm::fill(['type' => 'gallery', 'data' => $big]))['data']['items'])->toHaveCount(30);
});

it('says in the gallery help that images sit side by side in equal tiles, up to 24', function () {
    $items = app(BlockTypeRegistry::class)->get('gallery')->fields[0];

    expect($items->max)->toBe(24)
        ->and($items->help)->toContain('up to 24')->toContain('equal tiles')
        ->and($items->help)->not->toContain('One image per row');
});
