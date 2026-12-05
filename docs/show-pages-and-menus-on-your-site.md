---
title: Show pages and menus on your site
weight: 10
description: Read published pages, their blocks and menus from your own routes, with previews of unpublished changes handled for you.
doc_type: how-to
---

You end up with a route of your own that serves a published CMS page with its blocks, and a menu drawn from the CMS. The package has no front end, so the routes, controllers and views are yours.

## Before you start

- `filagora/filagora-cms` installed, its migrations run or adopted, and the plugin registered on your Filament panel.
- A published page and a menu, made in the dashboard under **Content**.

## Steps

1. Read a page with `CmsContent`. It returns `null` unless the page is published, so a draft page is a 404:

   ```php
   use Filagora\Cms\Services\CmsContent;

   public function show(string $slug, CmsContent $cms)
   {
       $page = $cms->publishedPageBySlug($slug, request()->query('preview'));

       abort_if($page === null, 404);

       return view('cms.page', ['page' => $page, 'blocks' => $page->blocks]);
   }
   ```

   A page with a custom route, such as `/about`, is read with `publishedPageByCustomRoute()`. The second argument is the preview token: a draft page is served only to a request that carries its token.

2. Draw the page. `$page->displayTitle()` is the main heading, falling back to the page label, and `$page->blocks` are the live blocks in order. Each block has a `type` and a `data` array, so pick a view by type:

   ```blade
   <h1>{{ $page->displayTitle() }}</h1>

   @foreach ($blocks as $block)
       @includeIf('cms.blocks.'.$block->type, ['data' => $block->data])
   @endforeach
   ```

   A block's `type` is a free string, so a type your site no longer draws still loads. `@includeIf` skips it quietly.

3. Read a menu and make it safe for visitors:

   ```php
   use Filagora\Cms\Navigation\NavigationItems;

   $items = app(NavigationItems::class)->normalize($cms->navigationItems('main'));
   ```

   Unknown link kinds become plain URLs, URLs are limited to relative paths and http(s), items the visitor lacks the entitlements for are dropped, and so are empty placeholders. Each item has a `label`, a `url` and `children`. `navigationTitle('footer')` gives a menu's optional heading, or `null`.

4. Schedule publishing, if editors schedule pages or menus:

   ```php
   Schedule::command('filagora:cms:publish-due')->everyMinute();
   ```

## Check it worked

Open the page's route and see the live content, not the draft. Visit the same route with `?preview=` and a preview link's token from the dashboard to see the draft. The route without the parameter always shows the live page.

## Related

- [Add a block type](/docs/packages/cms/add-a-block-type/)
- [Add a menu link kind](/docs/packages/cms/add-a-menu-link-kind/)
- [CMS package reference](/docs/packages/cms/)
