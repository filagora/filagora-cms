# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [0.4.21] - 2026-12-17

### Added

- The Comparison panel has an **Eyebrow alignment** choice (`eyebrow_align`) and a side line under its card or image: **Side icon class** and **Side text** (`aside_icon_class`, `aside_text`).

## [0.4.20] - 2026-12-17

### Changed

- The Comparison matrix's row **Highlight column** hint says a blank follows the highlighted column headers.

## [0.4.19] - 2026-12-17

### Added

- A Testimonial slider quote is a Markdown field, and each testimonial has a **Card background** choice (As is, White, None), stored as `card_background`.

## [0.4.18] - 2026-12-15

### Added

- A page has a **Page layout** choice (Automatic or Framed), kept in a new nullable `layout_style` column of the CMS pages table, for a site whose templates give some addresses a layout of their own: a page set to Framed gets the standard framed layout at any address. It is staged in the draft and published, versioned, restored and previewed with the page, and the publish summary names it. The form shows it only when the host binds `PageLayoutSupport` to say it has the choice (the default says no), and a Framed page also shows the Background and Border choices. The migration adds the column only if it is missing.

## [0.4.17] - 2026-12-12

### Added

- A Testimonial slider block (`testimonial_slider`): a Title and Body, and entries with a name, role, library photo, star rating (0 to 5, default 5) and quote. Your view draws the slider.

## [0.4.16] - 2026-12-11

### Added

- The Icon callout and the Split info panel have a Button icon class box. It starts with the icon the button always had (speech bubbles, an arrow), and clearing it gives a button with no icon. A block saved before keeps its icon until someone clears it.

## [0.4.15] - 2026-12-10

### Fixed

- The page form now refuses a custom route another page already uses (`test`, `/test` and `test/` are the same route), with the message "Another page already uses this custom route." It used to check only the slug, so a duplicate route reached the database's unique key and the editor got a server error.

## [0.4.14] - 2026-12-09

### Changed

- Publishing a page always stamps its updated time, including when only blocks changed. The pages list sorts by it, newest first, and names its date columns **Last published** (updated time) and **First published**.

## [0.4.13] - 2026-12-08

### Added

- The Feature list can be bulleted or numbered and set in one, two or three columns (`list_style`, `columns`). Your view draws them.
- The Call-to-action band has a **No background** theme (`theme: none`), and its Body shows a character count.
- The Icon callout takes a library image to show in place of the icon (`image_asset_id`, `image_url`, `image_alt`).
- `ScalarField::withCounter()` and `withHelp()`, and `Items::withFields()`.

### Changed

- "Warm gradient band" is called **Warm band**.
- A Logo grid entry picks its image from the media library (`image_asset_id` beside `image_url`). An entry saved with only an address keeps it. "Name" is called **Logo label**, and Link URL says that a relative or full address works.

## [0.4.12] - 2026-12-08

### Added

- `BlockTypeRegistry::extend()` changes the form of every block type that has one, so a site or profile package can give them all the same fields, with `BlockType::withFields()` and `Field::relabel()` to rearrange and rename a type's own. Types without a form are left alone.

### Changed

- A block's "Name" is called **Block label** in the block form and lists, and the "Add page block" window is **Add content block**.
- Typing a new page's label no longer fills in its Page heading. The heading is optional and says so: a page created without one has none.

## [0.4.11] - 2026-12-04

### Changed

- The Gallery block accepts at most 24 images. The form's Add button stops at 24 and saving more is refused with a message. A gallery already saved with more keeps working and is only refused when it is saved again with more than 24.
- The Gallery's help text no longer says "One image per row", which read as a description of the layout. It says an entry is one image, that they sit side by side in equal tiles, and that the limit is 24.

## [0.4.10] - 2026-12-04

### Changed

- A reusable block can be unpublished with one click, as a page can: **Unpublish** on the block's edit page and in the list, asking for confirmation and acting at once, with a version recorded. **Publish** now also shows for an unpublished block and puts it live at once; with unpublished edits it applies them too. Before, the Published toggle only staged the change, so a block stayed live until the editor saved a draft and then published it. The toggle now shows only when a block is created; on an existing block the page shows its status. Unpublished edits stay a draft when a block is unpublished.

### Fixed

- "View snapshot" on a version of a block, page or menu opened a box whose text was almost invisible in the dashboard's dark theme (pale text on a pale box), so it looked as if nothing happened. The snapshot now takes the colours of the page.

## [0.4.9] - 2026-12-04

### Added

- A page has a **Page heading**, stored in a new nullable `page_heading` column of the CMS pages table: the main heading a site draws at the top of the page (its `<h1>`). Blank means the page draws no heading, for example when a block supplies it. It is staged, published, versioned, restored, previewed and shown in the draft comparison with the page's other fields, and the page search finds it. The migration fills the column from the title for every existing page, so no page changes; a page created without the key gets its title as heading, and the form fills a new page's heading from its label until the heading is edited.
- `CmsPage::displayTitle()` returns the heading, or the label when there is none, for a site's browser-tab title, search results and structured data.

### Changed

- The page form's "Title" is now **Page label**. It names the page for editors, in the dashboard's lists, and is no longer described as the page's heading.

## [0.4.8] - 2026-12-03

### Removed

- The "Content (JSON)" box of the block form is gone. It showed before a type was chosen and for a block whose type has no form of its own, and an editor had no use for it. Before a type is chosen the form says to choose one; a type with no form says it has no content to edit; a block whose type is no longer registered says its content is kept. In every such case saving the block leaves its stored content as it was. A type that needs content should have a form: register its fields with the block type.

## [0.4.7] - 2026-12-03

### Added

- Every image picker in a block form (Image, Gallery, card grids, hero backgrounds and the rest) has an "Upload a new image" button. The upload goes into the media library, with alt text, and is picked at once. It is offered only to a user who may create media.
- The Image block has a Size (the image's own size, small, medium, large or full width) and an Alignment (centre, left or right). A block saved before these existed has neither stored; a site decides how it draws such a block, and saving it from the form stores the defaults (the image's own size, centred).

### Changed

- The image picker no longer has an "Image URL" box: an image comes from the media library. A block saved earlier with only an address keeps it, and the form carries it through unchanged. Picking a library image replaces it, and clearing the picked image of a block now clears the image.

## [0.4.6] - 2026-12-01

### Added

- A page can carry a background (plain white or none) and a border (none), kept in the new `background_style` and `border_style` columns. They are staged in the draft and published, scheduled, versioned, restored and previewed with the page, and the publish summary names them. Empty means the site's normal look, and older drafts and versions leave the page's current choice alone. The migration adds each column only if it is missing.
- The `PageAppearanceSupport` contract says which pages offer these choices; the page form shows its Appearance section only for those. The default offers none, so a site that does not draw them shows no fields that do nothing. The slug and custom route fields now update the form as you leave them, so the section follows what you type.

## [0.4.5] - 2026-12-01

### Changed

- The page form's SEO title and SEO description say what they are for and how long to make them (60 characters or fewer for the title, 120 to 160 for the description), and show a live character count as you type. The advice is not enforced; the limits stay at 255 and 500 characters.

## [0.4.4] - 2026-11-30

### Fixed

- Opening a saved block no longer loses the entries of gallery, stat strip, link grid, logo grid, accordion list, icon card grid and checklist callout blocks, or of a registered type whose field key another type uses for a different kind of field. A save after reopening stored the entries blank.
- Split info panel and comparison panel blocks with paragraphs can be saved again.
- The block form builds the fields of the chosen type only, so a field of one type no longer affects another's content.

The stored format is unchanged. A block already saved this way keeps its entries nested under `text` and is not repaired; restore it from its version history or correct it by hand.

## [0.4.3] - 2026-11-30

### Changed

- The page form says how the title, excerpt and tags are used.
- The excerpt and SEO description of a page are limited to 500 characters. A page that already holds a longer one must have it shortened before its form saves.

## [0.4.2] - 2026-11-28

### Changed

- The media library takes only the file types in the new `media.accepted` config (common images, PDF, audio, video, text, archive and office files). Both the name ending and the content must match. SVG and HTML are not in the default list; files already stored are not affected.
- Uploads are no longer stored under the name they came with. The name keeps its letters, digits, dashes and underscores, its ending is lower-cased, and a number is added when the folder already holds that name, so an upload never replaces a file. To replace one, delete its asset first.
- The upload fields refuse a file address that does not belong to the record.

## [0.4.1] - 2026-11-22

### Fixed

- The Pages list fits a 1440px screen without zooming out: the slug, custom route and tags columns are hidden by default, and the editor can toggle any of the optional columns from the column picker.

## [0.4.0] - 2026-11-21

### Changed

- **Breaking:** a preview is carried by the address alone. `/page?preview=TOKEN` shows the drafts a preview link names, and the same address without it is always the live page; no session or cookie is used. The editors' Preview buttons now make (or reuse) a link to the **working draft** of the page or menu, valid for a day, and open its address with the token. `PreviewShares::open()` no longer takes a `PreviewSession` and starts no session; it counts the visit and returns the share. The "include everything in my current preview" option on Share preview link is gone, since there is no session selection to include.
- A link can name a menu or page as `true`, the working draft as it is now, as well as a pinned variant.
- `MarkPreviewResponsesUncacheable` now acts on a request with a token, and also sends `Referrer-Policy: no-referrer`.

### Added

- `CarryPreviewToken`, added to the `web` group (switch off with `filagora-cms.preview.carry_token`): while a request has a token, links to other pages of the site and redirects within it keep it, so a draft menu can be followed across the site. `filagora-cms.preview.carry_token_except` lists path prefixes to leave alone, and an anchor with `data-preview-skip` is never changed.
- `PreviewShares::workingDraft()`, `PreviewUrl::with()` and `PreviewUrl::has()`, and `PreviewSession::token()` and `expiresAt()`.

### Removed

- The session preview: `PreviewSession::addPage()`, `addNavigation()`, `remove()`, `clear()`, `startShare()`, `currentSelection()`, `isShared()`, `sharedUntil()`, `isFromUrl()`, `isViewingLive()`, the `SESSION_KEY` and `SHARE_SESSION_KEY` constants, and `?preview=off` (a request without the parameter is the live page).

## [0.3.8] - 2026-11-20

### Added

- A preview can be chosen by the address, for one request and with no session: `?preview=TOKEN` (a usable share's token) shows that share's pinned drafts, and `?preview=off` shows the live site even while a preview is on, so a preview and the original can be compared at the same URL in two tabs. An unknown, revoked or expired token is served live. A token in the address wins over an editor's own preview for that request, and starts no session and counts no open. `PreviewSession::isFromUrl()` and `isViewingLive()` let a banner say which. The parameter name is `filagora-cms.preview.query_parameter` (default `preview`).

### Changed

- `MarkPreviewResponsesUncacheable` also marks a `?preview=off` response uncacheable and noindex, and sends `Referrer-Policy: no-referrer` with any response it marks, so a token in the address is not passed on to other sites.

## [0.3.7] - 2026-11-20

### Added

- A menu can have a heading (`cms_navigations.title`, optional), edited on the menu form and staged in the draft like its links, so it is versioned, diffed on publish, restorable and previewable. `CmsContent::navigationTitle($name)` returns it, or null so a site can fall back to its own heading. Adds a migration (guarded, so a site that already has the column is unaffected) and updates the schema snapshot.
- `ResolvesPreviewedMenuTitles`, an optional contract beside `PreviewResolver`, for previews that serve a menu's staged heading. `PreviewResolver` itself is unchanged.

## [0.3.6] - 2026-11-14

### Changed

- The licence names Ian Wilson as the copyright holder. No code changes.

## [0.3.5] - 2026-11-13

### Changed

- The README's What it provides section has the same sub-sections as every other Filagora package (Overview, Tables, Commands, Events, Access, Using it). No code changes.

## [0.3.4] - 2026-11-13

### Changed

- The README follows the layout shared by every Filagora package (What it provides, Requirements, Install, Configuration, Extending, Testing, Local development, Licence), so the docs page built from it reads the same as the others. No code changes.

## [0.3.3] - 2026-10-28

### Added

- `CmsSearch::pages()` takes a `MatchingStrategy` (default `All`, unchanged), passed to the engine. Requires `filagora/filagora-search` `^0.1.1`.

## [0.3.2] - 2026-10-25

### Fixed

- `MarkPreviewResponsesUncacheable` was added to the `web` group on the router only, and the HTTP kernel overwrites the router's groups from its own whenever it syncs them, so in a real application the middleware was missing and previews could be cached and indexed. It is now appended through the kernel.

## [0.3.1] - 2026-10-16

### Fixed

- The database page search matched block text case-sensitively (MariaDB keeps JSON columns in a case-sensitive collation), so "browse" did not find a block saying "Browse". It now compares in lower case.

## [0.3.0] - 2026-10-16

### Added

- **Search** with `filagora/filagora-search` (suggested, not required): `CmsPageSearchIndex` (published pages with title, excerpt, SEO fields, slug and live block text, capped by `search.content_limit`; the publication time is a field so a scheduled page is left out until due), `CmsSearch::pages()` (live pages only, hits re-checked against the row), `CmsPageDatabaseSearch` (the same query from the tables, newest first) and `BlockText`. A saved or deleted live block keeps its page's document current.

## [0.2.2] - 2026-10-14

### Changed

- **`filagora-entitlements` is now optional.** The staff abilities, and which menu items a visitor sees, go through core's `AccessChecker`; entitlements answers it when installed, a host can bind its own. Gates come from core's `GateAbilities`, the screens use core's `GatedByAbility`, the module now requires only `core`, and `filagora-entitlements` moves from `require` to `suggest`. Without it the menu editor's "visible for" field is a free-text list of keys instead of an entitlement picker. Behaviour with entitlements installed is unchanged. Requires `filagora/filagora-core` `^0.2.1`.

## [0.2.1] - 2026-10-14

- `ScalarField::withFallback()` (also on `Field::text()` and the other text factories): wording a block saved before a field existed shows in the form, and optionally replaces a blank value on save. For site block types whose older rows lack newer text keys.
- `ScalarField::asInteger()`: a select whose choice is saved as a whole number (column counts).

## [0.2.0] - 2026-10-13

First release under the `filagora/filagora-cms` name (the unreleased `zcwilt/forumkit-cms` was never published).

- All editor text now lives in `resources/lang/en/ui.php` (publish the lang files to translate it); a test checks every referenced key exists.

- Typed block forms: a field DSL (`Filagora\Cms\BlockTypes\Fields\Field`) on `BlockType`, forms for all 19 generic types, JSON editor kept as the fallback for field-less or unregistered types.
- Reusable blocks screen (`CmsBlockResource`) working on the staged copy, with publish, discard, delete and versions.

- Filament plugin `ForumKitCmsPlugin` with screens for pages (draft editor, variants, share link, preview, publish, schedule, discard, unpublish, pending-changes panel, staged blocks, versions), menus (same workflow, nested link editor), tags, media (upload, bulk upload, usage, guarded delete) and preview links; navigation group "Content".
- `PageUrlResolver` contract (default: custom route or `/pages/{slug}`), `WorkflowLabels`, `MediaAssets` service, link-kind labels and references on `NavigationLinkTypes`, `CmsPreviewShare::url()` (route named in `forumkit-cms.preview.share_route`).
- `PreviewSession` falls back to the application's session store when the request has none (a Livewire call).

- Preview session (`PreviewSession`, the `PreviewResolver` implementation), shared preview links (`PreviewShares`: create, open, revoke, landing page) and the `MarkPreviewResponsesUncacheable` middleware (added to the `web` group unless switched off).
- Abilities `forumkit.cms.manage` and `forumkit.cms.preview`, mapped in `forumkit-cms.gates` and declared as entitlements.

- Menu staged-edit workflow (`NavigationDrafts`): working draft, named variants, discard, stale check, publish with a version, restore, schedule, `itemsForVariant`; `NavigationDraftDiff`; event `CmsNavigationPublished`. `forumkit:cms:publish-due` now publishes due menus too.

- Page staged-edit workflow (`PageDrafts`): working draft, named variants (create, switch, rename, delete), discard, stale check, publish with a version, restore a version to the draft, scheduled publishing, in-memory preview of the draft or any variant. `PageVersioning` snapshots; `PageDraftDiff` describes what publishing would change.
- Reusable block workflow (`BlockDrafts`): staged copy, pending-change check, publish with a version, restore.
- Events `CmsPagePublished` and `CmsBlockPublished`; `PageDrafts::isPublishing()` for listeners that react to each saved row.
- Command `forumkit:cms:publish-due`.
- `DraftOperationFailed` (carries the HTTP status a frontend would answer with).

- `CmsContent` readers: published pages, by slug and by custom route (preview token for drafts), menus with a cache, reusable blocks, media lookups.
- `NavigationItems` and `NavigationLinkTypes`: visitor-safe menu items and site-registered link kinds.
- `BlockTypeRegistry` with nineteen generic block types, aliases, unknown-type handling and media paths; `MediaAssetUsage`.
- `PreviewResolver` contract (default `NoPreview`) so the readers can serve previews.
- Config `navigation_cache_seconds`.

- The fourteen CMS tables, matching the shape of the site they were extracted from, with a schema snapshot for `forumkit:adopt`.
- Models, the `CmsPageStatus` enum and a model-resolution helper (`forumkit-cms.models`, overridable under `forumkit.models`).
