<?php

declare(strict_types=1);

use Filagora\Cms\BlockTypes\BlockType;
use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\Contracts\PageAppearanceSupport;
use Filagora\Cms\Contracts\PageLayoutSupport;
use Filagora\Cms\Filament\Resources\CmsMediaAssets\CmsMediaAssetResource;
use Filagora\Cms\Filament\Resources\CmsMediaAssets\Pages\CreateCmsMediaAsset;
use Filagora\Cms\Filament\Resources\CmsMediaAssets\Pages\EditCmsMediaAsset;
use Filagora\Cms\Filament\Resources\CmsMediaAssets\Pages\ListCmsMediaAssets;
use Filagora\Cms\Filament\Resources\CmsNavigations\CmsNavigationResource;
use Filagora\Cms\Filament\Resources\CmsNavigations\Pages\CreateCmsNavigation;
use Filagora\Cms\Filament\Resources\CmsNavigations\Pages\EditCmsNavigation;
use Filagora\Cms\Filament\Resources\CmsNavigations\Pages\ListCmsNavigations;
use Filagora\Cms\Filament\Resources\CmsNavigations\RelationManagers\VersionsRelationManager as MenuVersions;
use Filagora\Cms\Filament\Resources\CmsPages\CmsPageResource;
use Filagora\Cms\Filament\Resources\CmsPages\Pages\CreateCmsPage;
use Filagora\Cms\Filament\Resources\CmsPages\Pages\EditCmsPage;
use Filagora\Cms\Filament\Resources\CmsPages\Pages\ListCmsPages;
use Filagora\Cms\Filament\Resources\CmsPages\RelationManagers\BlocksRelationManager;
use Filagora\Cms\Filament\Resources\CmsPages\RelationManagers\VersionsRelationManager;
use Filagora\Cms\Filament\Resources\CmsPreviewShares\CmsPreviewShareResource;
use Filagora\Cms\Filament\Resources\CmsPreviewShares\Pages\ListCmsPreviewShares;
use Filagora\Cms\Filament\Resources\CmsTags\CmsTagResource;
use Filagora\Cms\Filament\Resources\CmsTags\Pages\CreateCmsTag;
use Filagora\Cms\Filament\Resources\CmsTags\Pages\EditCmsTag;
use Filagora\Cms\Filament\Resources\CmsTags\Pages\ListCmsTags;
use Filagora\Cms\Models\CmsBlock;
use Filagora\Cms\Models\CmsMediaAsset;
use Filagora\Cms\Models\CmsNavigation;
use Filagora\Cms\Models\CmsNavigationDraft;
use Filagora\Cms\Models\CmsPage;
use Filagora\Cms\Models\CmsPageDraft;
use Filagora\Cms\Models\CmsPreviewShare;
use Filagora\Cms\Models\CmsTag;
use Filagora\Cms\Preview\PreviewShares;
use Filagora\Cms\Services\NavigationDrafts;
use Filagora\Cms\Services\PageDrafts;
use Filagora\Cms\Tests\Support\TestUser;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

function cmsEditor(string ...$keys): TestUser
{
    $user = TestUser::make('Editor');

    foreach ($keys ?: ['filagora.cms.manage'] as $key) {
        UserEntitlementGrant::create(['user_id' => $user->id, 'entitlement_key' => $key, 'grant_type' => 'manual']);
    }

    actingAs($user);

    return $user;
}

function livePageWithBlocks(string $slug = 'about'): CmsPage
{
    $page = CmsPage::create(['slug' => $slug, 'title' => 'About', 'status' => 'published', 'published_at' => now()->subDay()])->refresh();
    $page->blocks()->create(['type' => 'hero', 'name' => 'Top', 'sort_order' => 1, 'data' => ['title' => 'Hello']]);

    return $page;
}

// ------------------------------------------------------------------ access

it('opens the CMS screens only to those holding the manage ability', function () {
    $resources = [CmsPageResource::class, CmsNavigationResource::class, CmsTagResource::class, CmsMediaAssetResource::class, CmsPreviewShareResource::class];

    cmsEditor('filagora.cms.preview');
    foreach ($resources as $resource) {
        expect($resource::canViewAny())->toBeFalse($resource);
    }

    cmsEditor();
    foreach ($resources as $resource) {
        expect($resource::canViewAny())->toBeTrue($resource);
    }
    expect(CmsPreviewShareResource::canCreate())->toBeFalse();
});

it('registers the screens on the panel under the Content group', function () {
    $panel = Filament::getPanel('admin');

    expect($panel->getResources())->toContain(CmsPageResource::class, CmsNavigationResource::class, CmsTagResource::class, CmsMediaAssetResource::class, CmsPreviewShareResource::class)
        ->and(CmsPageResource::getNavigationGroup())->toBe('Content');
});

it('keeps the screens closed to a user without the ability', function () {
    actingAs(TestUser::make('Nobody'));

    Livewire::test(ListCmsPages::class)->assertForbidden();
    Livewire::test(ListCmsNavigations::class)->assertForbidden();
});

// ------------------------------------------------------------------ pages

it('lists pages with their state, and filters by status', function () {
    cmsEditor();
    $live = livePageWithBlocks();
    $draft = CmsPage::create(['slug' => 'wip', 'title' => 'Work in progress'])->refresh();

    Livewire::test(ListCmsPages::class)
        ->assertCanSeeTableRecords([$live, $draft])
        ->assertSee('Published')
        ->assertSee('Draft')
        ->filterTable('status', 'draft')
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$live]);
});

it('hides the wide optional columns of the pages list by default, so it fits a laptop screen', function () {
    cmsEditor();
    livePageWithBlocks();

    $table = Livewire::test(ListCmsPages::class)->instance()->getTable();

    expect($table->getColumn('slug')->isToggledHiddenByDefault())->toBeTrue()
        ->and($table->getColumn('custom_route')->isToggledHiddenByDefault())->toBeTrue()
        ->and($table->getColumn('tags.name')->isToggledHiddenByDefault())->toBeTrue()
        ->and($table->getColumn('title')->isToggleable())->toBeFalse()
        ->and($table->getColumn('status')->isToggleable())->toBeFalse();
});

it('lists the most recently published page first and names the date columns', function () {
    cmsEditor();
    $old = CmsPage::create(['slug' => 'old', 'title' => 'Old', 'status' => 'published'])->refresh();
    $new = CmsPage::create(['slug' => 'new', 'title' => 'New', 'status' => 'published'])->refresh();
    CmsPage::query()->whereKey($old->id)->update(['updated_at' => now()->subDay()]);
    CmsPage::query()->whereKey($new->id)->update(['updated_at' => now()]);

    $component = Livewire::test(ListCmsPages::class)->assertCanSeeTableRecords([$new, $old], inOrder: true);
    $table = $component->instance()->getTable();

    expect($table->getColumn('updated_at')->getLabel())->toBe('Last published')
        ->and($table->getColumn('published_at')->getLabel())->toBe('First published');
});

it('creates a page as an unpublished draft with its tags', function () {
    cmsEditor();
    $tag = CmsTag::create(['name' => 'News', 'slug' => 'news']);

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => 'Privacy', 'slug' => 'privacy', 'custom_route' => 'privacy', 'tag_ids' => [$tag->id]])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = CmsPage::where('slug', 'privacy')->sole();
    expect($page->status->value)->toBe('draft')
        ->and($page->custom_route)->toBe('/privacy')
        ->and($page->tags->pluck('slug')->all())->toBe(['news']);
});

it('checks a new page: title and slug required, slug unique, route characters', function () {
    cmsEditor();
    livePageWithBlocks('taken');

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => '', 'slug' => ''])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'slug' => 'required']);

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => 'X', 'slug' => 'taken', 'custom_route' => 'bad route!'])
        ->call('create')
        ->assertHasFormErrors(['slug', 'custom_route']);
});

it('refuses a custom route another page already uses, however it is typed, instead of failing in the database', function () {
    cmsEditor();
    $taken = livePageWithBlocks('taken');
    $taken->update(['custom_route' => '/test']);
    $other = livePageWithBlocks('other');

    foreach (['/test', 'test', 'test/', '/test/'] as $typed) {
        Livewire::test(CreateCmsPage::class)
            ->fillForm(['title' => 'New', 'slug' => 'new-'.md5($typed), 'custom_route' => $typed])
            ->call('create')
            ->assertHasFormErrors(['custom_route']);
    }

    Livewire::test(EditCmsPage::class, ['record' => $other->getKey()])
        ->fillForm(['custom_route' => 'test'])
        ->call('save')
        ->assertHasFormErrors(['custom_route']);

    Livewire::test(EditCmsPage::class, ['record' => $taken->getKey()])
        ->fillForm(['custom_route' => '/test'])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => 'Free', 'slug' => 'free', 'custom_route' => 'test-two'])
        ->call('create')
        ->assertHasNoFormErrors();
});

it('limits the excerpt and SEO description of a new page to 500 characters', function () {
    cmsEditor();

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => 'News', 'slug' => 'news', 'excerpt' => str_repeat('a', 501), 'seo_description' => str_repeat('a', 501)])
        ->call('create')
        ->assertHasFormErrors(['excerpt' => 'max', 'seo_description' => 'max'])
        ->assertSee('The SEO description field must not be greater than 500 characters.');

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => 'News', 'slug' => 'news', 'excerpt' => str_repeat('é', 500), 'seo_description' => str_repeat('é', 500)])
        ->call('create')
        ->assertHasNoFormErrors();
});

it('applies the same limits when a page is edited', function () {
    cmsEditor();
    $page = livePageWithBlocks();

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
        ->fillForm(['excerpt' => str_repeat('a', 501), 'seo_description' => str_repeat('a', 501)])
        ->call('save')
        ->assertHasFormErrors(['excerpt' => 'max', 'seo_description' => 'max']);
});

it('says how the title, excerpt and tags of a page are used', function () {
    cmsEditor();

    Livewire::test(CreateCmsPage::class)
        ->assertSee('Names the page for editors, in the dashboard\'s lists. It is not the heading shown on the page.')
        ->assertSee('The main heading at the top of the page. Leave it blank to show no heading')
        ->assertSee('A short plain-text summary of up to 500 characters.')
        ->assertSee('They are not search engine or social media tags.');
});

it('explains the SEO title and description and counts their characters', function () {
    cmsEditor();

    Livewire::test(CreateCmsPage::class)
        ->assertSee('Used as the browser tab title and offered to search engines.')
        ->assertSee('Aim for 60 characters or fewer')
        ->assertSee('Aim for 120–160 characters saying what the page offers and why to visit. Maximum 500.')
        ->assertSee('0 characters (60 recommended)')
        ->assertSee('0 characters (120–160 recommended)');
});

it('counts the characters already saved in the SEO fields, not their bytes', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    $page->update(['seo_title' => 'Café', 'seo_description' => 'Crème brûlée']);

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
        ->assertSee('4 characters (60 recommended)')
        ->assertSee('12 characters (120–160 recommended)');
});

/**
 * Makes the site say it draws appearance choices for these slugs and routes, remembering what it was asked.
 */
function siteDrawsAppearanceFor(array $slugs, array $routes = []): ArrayObject
{
    $asked = new ArrayObject;

    app()->instance(PageAppearanceSupport::class, new class($slugs, $routes, $asked) implements PageAppearanceSupport
    {
        public function __construct(private array $slugs, private array $routes, private ArrayObject $asked) {}

        public function supportsAppearance(?string $slug, ?string $customRoute): bool
        {
            $this->asked->append([$slug, $customRoute]);

            return in_array($slug, $this->slugs, true) || in_array($customRoute, $this->routes, true);
        }
    });

    return $asked;
}

it('offers no appearance choices unless the site says it draws them', function () {
    cmsEditor();

    Livewire::test(CreateCmsPage::class)
        ->assertFormFieldIsHidden('background_style')
        ->assertFormFieldIsHidden('border_style')
        ->assertDontSee('Appearance');
});

it('offers the appearance choices for the pages the site names, as the slug and route change', function () {
    cmsEditor();
    $asked = siteDrawsAppearanceFor(['plain'], ['/privacy']);

    Livewire::test(CreateCmsPage::class)
        ->assertFormFieldIsHidden('background_style')
        ->fillForm(['slug' => 'plain'])
        ->assertFormFieldIsVisible('background_style')
        ->assertFormFieldIsVisible('border_style')
        ->assertSee('Appearance')
        ->fillForm(['slug' => 'templated', 'custom_route' => 'privacy/'])
        ->assertFormFieldIsVisible('background_style')
        ->fillForm(['custom_route' => 'services/x'])
        ->assertFormFieldIsHidden('background_style');

    expect(collect($asked)->pluck(1)->filter()->unique()->values()->all())->toBe(['/privacy', '/services/x']);
});

it('saves the appearance of a new page and stages edits to it', function () {
    cmsEditor();
    siteDrawsAppearanceFor(['plain']);

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => 'Plain', 'slug' => 'plain', 'background_style' => 'white', 'border_style' => null])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = CmsPage::where('slug', 'plain')->firstOrFail();

    expect($page->background_style)->toBe('white')->and($page->border_style)->toBeNull();

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
        ->assertFormSet(['background_style' => 'white', 'border_style' => null])
        ->fillForm(['border_style' => 'none'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->border_style)->toBeNull()
        ->and($page->draft->payload['page']['border_style'])->toBe('none');
});

it('leaves a page\'s heading to the editor: typing the label never fills it', function () {
    cmsEditor();

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => 'Fresh'])
        ->assertFormSet(['page_heading' => null, 'slug' => 'fresh'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CmsPage::where('slug', 'fresh')->firstOrFail()->page_heading)->toBeNull();

    $page = livePageWithBlocks();

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
        ->assertFormSet(['title' => 'About', 'page_heading' => 'About'])
        ->fillForm(['title' => 'About (admin name)'])
        ->assertFormSet(['page_heading' => 'About']);
});

it('saves a page with no heading, which shows none', function () {
    cmsEditor();

    Livewire::test(CreateCmsPage::class)
        ->fillForm(['title' => 'No heading', 'slug' => 'no-heading', 'page_heading' => ''])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CmsPage::where('slug', 'no-heading')->firstOrFail()->page_heading)->toBeNull();
});

it('opens a page on its working draft and saves edits to the draft, not the live page', function () {
    cmsEditor();
    $page = livePageWithBlocks();

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
        ->assertFormSet(['title' => 'About', 'slug' => 'about'])
        ->fillForm(['title' => 'About us', 'excerpt' => 'New excerpt'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->title)->toBe('About')
        ->and(CmsPageDraft::sole()->payload['page']['title'])->toBe('About us')
        ->and(CmsPageDraft::sole()->is_dirty)->toBeTrue();

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])->assertFormSet(['title' => 'About us']);
});

it('publishes the draft from the editor and records a version', function () {
    $editor = cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->saveDraftFields($page, ['title' => 'Published title']);

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
        ->callAction('publish', ['summary' => 'Big change'])
        ->assertNotified('Published');

    expect($page->refresh()->title)->toBe('Published title')
        ->and($page->versions()->first()->change_summary)->toBe('Big change')
        ->and($page->versions()->first()->created_by_id)->toBe($editor->id)
        ->and(CmsPageDraft::count())->toBe(0);
});

it('tells the editor why a publish was refused instead of failing', function () {
    cmsEditor();
    livePageWithBlocks('taken');
    $page = livePageWithBlocks('mine');
    app(PageDrafts::class)->saveDraftFields($page, ['slug' => 'taken']);

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
        ->callAction('publish')
        ->assertNotified('Cannot publish');

    expect($page->refresh()->slug)->toBe('mine');
});

it('schedules, cancels, discards and unpublishes', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->saveDraftFields($page, ['title' => 'Later']);
    $component = Livewire::test(EditCmsPage::class, ['record' => $page->getKey()]);

    $component->callAction('schedule', ['publish_at' => now()->addDay()->toDateTimeString(), 'summary' => 'Soon']);
    expect(CmsPageDraft::sole()->scheduled_publish_at)->not->toBeNull()
        ->and(CmsPageDraft::sole()->scheduled_summary)->toBe('Soon');

    $component->callAction('cancel_schedule');
    expect(CmsPageDraft::sole()->scheduled_publish_at)->toBeNull();

    $component->callAction('discard_draft');
    expect(CmsPageDraft::count())->toBe(1)
        ->and(CmsPageDraft::sole()->is_dirty)->toBeFalse()
        ->and($page->refresh()->title)->toBe('About');

    $component->callAction('unpublish');
    expect($page->refresh()->status->value)->toBe('draft');
});

it('manages draft variants from the editor', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    $component = Livewire::test(EditCmsPage::class, ['record' => $page->getKey()]);

    $component->callAction('new_variant', ['name' => 'Spring', 'from_live' => false]);
    expect(app(PageDrafts::class)->variantNames($page))->toBe(['Spring', 'Main']);

    $component->callAction('switch_variant', ['name' => 'Main']);
    expect(app(PageDrafts::class)->activeVariantName($page))->toBe('Main');

    $component->callAction('rename_variant', ['name' => 'Original']);
    $component->callAction('delete_variant', ['name' => 'Spring']);
    expect(app(PageDrafts::class)->variantNames($page))->toBe(['Original']);

    $component->callAction('new_variant', ['name' => 'original', 'from_live' => false])->assertNotified('Cannot change variants');
});

it('previews the draft: makes a link to the working draft and sends the editor to its tokened address', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->saveDraftFields($page, ['slug' => 'about-new']);

    $component = Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])->callAction('preview');

    $share = CmsPreviewShare::query()->latest('id')->firstOrFail();

    expect($share->pages())->toBe([$page->id => true])
        ->and($share->label)->toBe('Editor preview');
    $component->assertRedirect(url('/pages/about-new?preview='.$share->getRawOriginal('token')));
});

it('creates a preview link for a variant from the editor', function () {
    $editor = cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->ensureDraft($page);

    Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
        ->callAction('share_preview', ['variant' => 'Main', 'days' => 3, 'label' => 'For the board'])
        ->assertNotified('Preview link created');

    $share = CmsPreviewShare::sole();
    expect($share->label)->toBe('For the board')
        ->and($share->pages())->toBe([$page->id => 'Main'])
        ->and($share->created_by_id)->toBe($editor->id);
});

// ------------------------------------------------------------------ blocks and versions

it('adds, edits and removes staged blocks through the form of their type, and marks the draft dirty', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->ensureDraft($page);
    $manager = fn () => Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class]);

    $manager()->assertCanSeeTableRecords($page->draftBlocks()->get());

    $manager()->callTableAction('create', data: ['type' => 'cta_band', 'name' => 'Join', 'sort_order' => 2, 'data' => ['title' => ' Join us ', 'primary_label' => 'Go', 'primary_url' => '/join', 'junk' => 'x']])->assertHasNoTableActionErrors();
    $added = $page->draftBlocks()->where('name', 'Join')->sole();
    expect($added->data)->toBe(['title' => 'Join us', 'body' => '', 'theme' => 'dark', 'primary_label' => 'Go', 'primary_url' => '/join', 'secondary_label' => '', 'secondary_url' => ''])
        ->and($added->is_draft)->toBeTrue()
        ->and($added->is_reusable)->toBeFalse()
        ->and(CmsPageDraft::sole()->is_dirty)->toBeTrue()
        ->and($page->blocks()->count())->toBe(1);

    $manager()->callTableAction('edit', $added, data: ['type' => 'cta_band', 'name' => 'Join 2', 'sort_order' => 3, 'data' => ['title' => 'Changed', 'theme' => 'warm']])->assertHasNoTableActionErrors();
    expect($added->refresh()->name)->toBe('Join 2')->and($added->data['title'])->toBe('Changed')->and($added->data['theme'])->toBe('warm');

    $manager()->callTableAction('delete', $added);
    expect($page->draftBlocks()->count())->toBe(1);
});

it('loads a stored block into the form of its type, with defaults for what is missing', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->ensureDraft($page);
    $hero = $page->draftBlocks()->where('name', 'Top')->sole();

    Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
        ->mountTableAction('edit', $hero)
        ->assertTableActionDataSet(['type' => 'hero', 'name' => 'Top', 'data.title' => 'Hello', 'data.body' => '', 'data.cta_url' => '']);
});

it('has no JSON box, and says what to do before a type is chosen', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->ensureDraft($page);

    Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
        ->mountTableAction('create')
        ->assertSchemaComponentDoesNotExist('data_json')
        ->assertSchemaComponentExists('no_content_form', checkComponentUsing: fn ($component): bool => $component->isVisible())
        ->fillForm(['type' => 'divider'])
        ->assertSchemaComponentExists('no_content_form', checkComponentUsing: fn ($component): bool => ! $component->isVisible());
});

it('keeps the stored content of a type that has no form when the block is edited', function () {
    cmsEditor();
    app(BlockTypeRegistry::class)->register(new BlockType('profile_only', 'Profile only'));
    $page = livePageWithBlocks();
    app(PageDrafts::class)->ensureDraft($page);
    $odd = $page->draftBlocks()->create(['type' => 'profile_only', 'name' => 'Odd', 'sort_order' => 4, 'data' => ['a' => [1, 2]]]);

    Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
        ->callTableAction('edit', $odd, data: ['type' => 'profile_only', 'name' => 'Odd renamed', 'sort_order' => 4])
        ->assertHasNoTableActionErrors();

    expect($odd->refresh()->name)->toBe('Odd renamed')
        ->and($odd->data)->toBe(['a' => [1, 2]]);
});

it('shows a block of a type nobody registered, labelled as unknown, lets it be renamed, and keeps its content', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->ensureDraft($page);
    $odd = $page->draftBlocks()->create(['type' => 'old_site_type', 'name' => 'Odd', 'sort_order' => 9, 'data' => ['keep' => 'me']]);

    Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
        ->assertSee('Unknown type (Old Site Type)')
        ->callTableAction('edit', $odd, data: ['type' => 'old_site_type', 'name' => 'Odd 2', 'sort_order' => 9])
        ->assertHasNoTableActionErrors();

    expect($odd->refresh()->name)->toBe('Odd 2')
        ->and($odd->data)->toBe(['keep' => 'me']);
});

it('restores a recorded version into the draft from the versions list', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->saveDraftFields($page, ['title' => 'Version one']);
    $one = app(PageDrafts::class)->publish($page);
    app(PageDrafts::class)->saveDraftFields($page, ['title' => 'Version two']);
    app(PageDrafts::class)->publish($page);

    Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
        ->assertCanSeeTableRecords($page->versions)
        ->callTableAction('restore_version', $one)
        ->assertNotified('Version loaded into draft');

    expect(CmsPageDraft::sole()->payload['page']['title'])->toBe('Version one')
        ->and($page->refresh()->title)->toBe('Version two');
});

// ------------------------------------------------------------------ menus

it('creates a menu and lists it with its link count and state', function () {
    cmsEditor();

    Livewire::test(CreateCmsNavigation::class)
        ->fillForm(['name' => 'header', 'items' => [['label' => 'Home', 'type' => 'url', 'url' => '/', 'target' => '_self']]])
        ->call('create')
        ->assertHasNoFormErrors();

    $menu = CmsNavigation::where('name', 'header')->sole();
    Livewire::test(ListCmsNavigations::class)->assertCanSeeTableRecords([$menu])->assertSee('Published');

    Livewire::test(CreateCmsNavigation::class)->fillForm(['name' => 'header'])->call('create')->assertHasFormErrors(['name']);
});

it('edits a menu through its draft, publishes it, and applies a rename at once', function () {
    cmsEditor();
    $menu = CmsNavigation::create(['name' => 'footer', 'items' => [['label' => 'Old', 'url' => '/old']]]);

    $component = Livewire::test(EditCmsNavigation::class, ['record' => $menu->getKey()])
        ->assertFormSet(['name' => 'footer'])
        ->fillForm(['name' => 'footer2', 'items' => [['label' => 'New', 'type' => 'url', 'url' => '/new', 'target' => '_self']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($menu->refresh()->name)->toBe('footer2')
        ->and($menu->items[0]['label'])->toBe('Old')
        ->and(CmsNavigationDraft::sole()->items()[0]['label'])->toBe('New');

    $component->callAction('publish', ['summary' => 'Reworded'])->assertNotified('Published');

    expect($menu->refresh()->items[0]['label'])->toBe('New')
        ->and($menu->versions()->first()->change_summary)->toBe('Reworded');
});

it('stages a menu heading from the edit form and publishes it', function () {
    cmsEditor();
    $menu = CmsNavigation::create(['name' => 'footer_legal', 'title' => 'Legal', 'items' => [['label' => 'Privacy', 'type' => 'url', 'url' => '/privacy', 'target' => '_self']]]);

    $component = Livewire::test(EditCmsNavigation::class, ['record' => $menu->getKey()])
        ->assertFormSet(['title' => 'Legal'])
        ->fillForm(['title' => 'Policies'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($menu->refresh()->title)->toBe('Legal');

    $component->callAction('publish')->assertNotified('Published');

    expect($menu->refresh()->title)->toBe('Policies');

    Livewire::test(CreateCmsNavigation::class)->fillForm(['name' => 'footer_useful', 'title' => 'Useful Links'])->call('create')->assertHasNoFormErrors();
    expect(CmsNavigation::where('name', 'footer_useful')->sole()->title)->toBe('Useful Links');
});

it('schedules, discards and restores a menu from its versions', function () {
    cmsEditor();
    $menu = CmsNavigation::create(['name' => 'footer', 'items' => [['label' => 'One', 'url' => '/1']]]);
    app(NavigationDrafts::class)->saveDraft($menu, [['label' => 'Two', 'url' => '/2']]);
    $one = app(NavigationDrafts::class)->publish($menu);
    app(NavigationDrafts::class)->saveDraft($menu, [['label' => 'Three', 'url' => '/3']]);
    $component = Livewire::test(EditCmsNavigation::class, ['record' => $menu->getKey()]);

    $component->callAction('schedule', ['publish_at' => now()->addDay()->toDateTimeString()]);
    expect(CmsNavigationDraft::sole()->scheduled_publish_at)->not->toBeNull();
    $component->callAction('cancel_schedule');
    $component->callAction('discard_draft');
    expect($menu->refresh()->items[0]['label'])->toBe('Two');

    Livewire::test(MenuVersions::class, ['ownerRecord' => $menu, 'pageClass' => EditCmsNavigation::class])
        ->callTableAction('restore_version', $one);
    expect(CmsNavigationDraft::sole()->items()[0]['label'])->toBe('Two')
        ->and(CmsNavigationDraft::sole()->is_dirty)->toBeTrue();
});

it('previews a menu from its editor: a link to its working draft, opened at the home page', function () {
    cmsEditor();
    $menu = CmsNavigation::create(['name' => 'header', 'items' => []]);

    $component = Livewire::test(EditCmsNavigation::class, ['record' => $menu->getKey()])->callAction('preview');

    $share = CmsPreviewShare::query()->latest('id')->firstOrFail();

    expect($share->navigations())->toBe(['header' => true]);
    $component->assertRedirect(url('/').'?preview='.$share->getRawOriginal('token'));
});

// ------------------------------------------------------------------ tags

it('creates, edits and deletes tags, deriving the slug from the name', function () {
    cmsEditor();

    Livewire::test(CreateCmsTag::class)->fillForm(['name' => 'Release Notes', 'slug' => 'release-notes'])->call('create')->assertHasNoFormErrors();
    $tag = CmsTag::where('slug', 'release-notes')->sole();

    Livewire::test(ListCmsTags::class)->assertCanSeeTableRecords([$tag]);
    Livewire::test(EditCmsTag::class, ['record' => $tag->getKey()])->fillForm(['name' => 'Notes'])->call('save')->assertHasNoFormErrors();
    expect($tag->refresh()->name)->toBe('Notes')->and($tag->slug)->toBe('notes');

    Livewire::test(CreateCmsTag::class)->fillForm(['name' => 'Dup', 'slug' => 'notes'])->call('create')->assertHasFormErrors(['slug']);
    Livewire::test(EditCmsTag::class, ['record' => $tag->getKey()])->callAction('delete');
    expect(CmsTag::count())->toBe(0);
});

// ------------------------------------------------------------------ media

it('uploads a file as a media asset with its details read from the file', function () {
    $editor = cmsEditor();
    Storage::fake('public');

    Livewire::test(CreateCmsMediaAsset::class)
        ->fillForm(['path' => UploadedFile::fake()->image('hero.png', 30, 10), 'alt_text' => 'A hero'])
        ->call('create')
        ->assertHasNoFormErrors();

    $asset = CmsMediaAsset::sole();
    expect($asset->alt_text)->toBe('A hero')
        ->and($asset->mime_type)->toBe('image/png')
        ->and($asset->width())->toBe(30)
        ->and($asset->uploaded_by_id)->toBe($editor->id)
        ->and(Storage::disk('public')->exists($asset->path))->toBeTrue()
        ->and($asset->path)->toStartWith('cms-media/');
});

it('bulk uploads several files, one record each', function () {
    cmsEditor();
    Storage::fake('public');

    Livewire::test(ListCmsMediaAssets::class)
        ->callAction('bulkUpload', [
            'folder_mode' => 'new',
            'new_subdirectory' => 'heroes/home',
            'paths' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
        ])
        ->assertNotified('2 media assets uploaded');

    expect(CmsMediaAsset::count())->toBe(2)
        ->and(CmsMediaAsset::first()->path)->toStartWith('cms-media/heroes/home/');
});

dataset('refused uploads', [
    'a server script' => ['tool.php', 'text/x-php'],
    'another script ending' => ['tool.phtml', 'text/x-php'],
    'a web page' => ['page.html', 'text/html'],
    'a vector drawing' => ['logo.svg', 'image/svg+xml'],
    'a name with no ending' => ['README', 'text/plain'],
    'an image under a script ending' => ['photo.php', 'image/png'],
    'a web page under an image ending' => ['photo.png', 'text/html'],
]);

it('refuses a file that is not an accepted type', function (string $name, string $type) {
    cmsEditor();
    Storage::fake('public');

    Livewire::test(CreateCmsMediaAsset::class)
        ->fillForm(['path' => UploadedFile::fake()->create($name, 1, $type)])
        ->call('create')
        ->assertHasFormErrors(['path']);

    expect(CmsMediaAsset::count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with('refused uploads');

it('refuses the whole bulk upload when one file is not an accepted type', function (string $name, string $type) {
    cmsEditor();
    Storage::fake('public');

    Livewire::test(ListCmsMediaAssets::class)
        ->callAction('bulkUpload', ['paths' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->create($name, 1, $type)]])
        ->assertHasActionErrors(['paths']);

    expect(CmsMediaAsset::count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with('refused uploads');

it('stores a file under a tidied form of its name, keeping the name it came with on the record', function (string $given, string $stored) {
    cmsEditor();
    Storage::fake('public');

    Livewire::test(CreateCmsMediaAsset::class)
        ->fillForm(['path' => UploadedFile::fake()->image($given)])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CmsMediaAsset::sole()->path)->toBe('cms-media/'.$stored)
        ->and(CmsMediaAsset::sole()->filename)->toBe($given);
})->with([
    'kept as it is' => ['Powered_by-Badge.png', 'Powered_by-Badge.png'],
    'spaces, brackets and a capital ending' => ['My Photo (1).PNG', 'My-Photo-1.png'],
    'a second ending' => ['tool.php.png', 'tool-php.png'],
    'a leading dot' => ['.hidden.png', 'hidden.png'],
    'nothing usable' => ['???.png', 'file.png'],
]);

it('never replaces a stored file with another of the same name', function () {
    cmsEditor();
    Storage::fake('public');
    Storage::disk('public')->put('cms-media/hero.png', 'already here');

    Livewire::test(CreateCmsMediaAsset::class)
        ->fillForm(['path' => UploadedFile::fake()->image('hero.png')])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(ListCmsMediaAssets::class)
        ->callAction('bulkUpload', ['paths' => [UploadedFile::fake()->image('hero.png'), UploadedFile::fake()->image('hero.png')]])
        ->assertHasNoActionErrors();

    expect(Storage::disk('public')->get('cms-media/hero.png'))->toBe('already here')
        ->and(CmsMediaAsset::query()->orderBy('id')->pluck('path')->all())->toBe(['cms-media/hero-2.png', 'cms-media/hero-3.png', 'cms-media/hero-4.png']);
});

it('does not take the address of a file in place of an upload', function () {
    cmsEditor();
    Storage::fake('public');
    Storage::disk('public')->put('elsewhere/secret.png', 'x');

    Livewire::test(CreateCmsMediaAsset::class)
        ->set('data.path', ['given' => 'elsewhere/secret.png'])
        ->call('create')
        ->assertHasFormErrors(['path']);

    expect(CmsMediaAsset::count())->toBe(0);
});

it('takes the types the host lists', function () {
    config(['filagora-cms.media.accepted' => ['svg' => ['image/svg+xml']]]);
    cmsEditor();
    Storage::fake('public');

    Livewire::test(CreateCmsMediaAsset::class)
        ->fillForm(['path' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml')])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CmsMediaAsset::sole()->path)->toBe('cms-media/logo.svg');
});

it('still edits a stored asset whose type is no longer accepted', function () {
    cmsEditor();
    Storage::fake('public');
    Storage::disk('public')->put('cms-media/old.svg', '<svg/>');
    $asset = CmsMediaAsset::create(['path' => 'cms-media/old.svg', 'filename' => 'old.svg', 'mime_type' => 'image/svg+xml']);

    Livewire::test(EditCmsMediaAsset::class, ['record' => $asset->getKey()])
        ->fillForm(['alt_text' => 'Old logo'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($asset->refresh()->alt_text)->toBe('Old logo')->and($asset->path)->toBe('cms-media/old.svg');
});

it('lists media with how many blocks use each, and filters images from other files', function () {
    cmsEditor();
    $image = CmsMediaAsset::create(['path' => 'cms-media/a.png', 'filename' => 'a.png', 'mime_type' => 'image/png']);
    $doc = CmsMediaAsset::create(['path' => 'cms-media/b.pdf', 'filename' => 'b.pdf', 'mime_type' => 'application/pdf']);
    CmsBlock::create(['type' => 'image', 'data' => ['asset_id' => $image->id]]);

    Livewire::test(ListCmsMediaAssets::class)
        ->assertCanSeeTableRecords([$image, $doc])
        ->filterTable('kind', 'image')
        ->assertCanSeeTableRecords([$image])
        ->assertCanNotSeeTableRecords([$doc]);
});

it('asks for confirmation before deleting a media asset that is still used, and removes the file when it goes', function () {
    cmsEditor();
    Storage::fake('public');
    Storage::disk('public')->put('cms-media/used.png', 'x');
    $asset = CmsMediaAsset::create(['disk' => 'public', 'path' => 'cms-media/used.png', 'filename' => 'used.png', 'mime_type' => 'image/png']);
    CmsBlock::create(['type' => 'image', 'data' => ['asset_id' => $asset->id]]);

    Livewire::test(EditCmsMediaAsset::class, ['record' => $asset->getKey()])
        ->callAction('delete', ['confirm_in_use_delete' => false]);
    expect(CmsMediaAsset::count())->toBe(1)->and(Storage::disk('public')->exists('cms-media/used.png'))->toBeTrue();

    Livewire::test(EditCmsMediaAsset::class, ['record' => $asset->getKey()])
        ->callAction('delete', ['confirm_in_use_delete' => true]);
    expect(CmsMediaAsset::count())->toBe(0)->and(Storage::disk('public')->exists('cms-media/used.png'))->toBeFalse();
});

// ------------------------------------------------------------------ preview links

it('lists preview links and revokes one', function () {
    cmsEditor();
    $page = livePageWithBlocks();
    app(PageDrafts::class)->ensureDraft($page);
    $share = app(PreviewShares::class)->create(TestUser::make(), [], [$page->id => 'Main'], 3, 'Board');

    Livewire::test(ListCmsPreviewShares::class)
        ->assertCanSeeTableRecords([$share])
        ->assertSee('Board')
        ->assertSee('Active')
        ->callTableAction('revoke', $share)
        ->assertNotified('Link revoked');

    expect($share->refresh()->revoked_at)->not->toBeNull();

    Livewire::test(ListCmsPreviewShares::class)->assertSee('Revoked');
});

it('offers no page layout choice unless the site says it has one', function () {
    cmsEditor();

    Livewire::test(CreateCmsPage::class)
        ->assertFormFieldIsHidden('layout_style')
        ->assertDontSee('Appearance');
});

it('offers the page layout choice, and the appearance choices with the framed layout', function () {
    cmsEditor();
    app()->instance(PageLayoutSupport::class, new class implements PageLayoutSupport
    {
        public function offersLayoutChoice(): bool
        {
            return true;
        }
    });

    Livewire::test(CreateCmsPage::class)
        ->assertFormFieldIsVisible('layout_style')
        ->assertFormFieldIsHidden('background_style')
        ->fillForm(['layout_style' => 'framed'])
        ->assertFormFieldIsVisible('background_style')
        ->assertFormFieldIsVisible('border_style')
        ->fillForm(['title' => 'Download', 'slug' => 'download', 'layout_style' => 'framed'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CmsPage::where('slug', 'download')->firstOrFail()->layout_style)->toBe('framed');
});
