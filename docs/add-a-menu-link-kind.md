---
title: Add a menu link kind
weight: 30
description: Let editors point a menu item at something other than a URL, such as a legal page or a named route of your application.
doc_type: how-to
---

You end up with a new kind of menu link in the menu editor. An editor picks a reference, and your code turns it into the address, so a link survives a change of URL.

## Before you start

- `filagora/filagora-cms` installed.
- A package or application with a service provider.

## Steps

1. Register the kind in your service provider's `boot` method, with a resolver from the editor's reference to an address:

   ```php
   use Filagora\Cms\Navigation\NavigationLinkTypes;

   $this->app->make(NavigationLinkTypes::class)->register(
       'legal',
       fn (string $reference): ?string => route('legal.show', $reference),
       label: 'Legal page',
       references: [
           'privacy' => 'Privacy policy',
           'terms' => 'Terms of use',
       ],
   );
   ```

   The first argument is the kind's key and the second is the resolver. `label` is what the menu editor calls the kind, and `references` is the list an editor may pick from, as `value => label`.

2. Return `null` from the resolver for a reference that no longer exists. The item is then dropped for visitors.

3. For an action with no address, such as logging out, resolve to `#` and keep the placeholder:

   ```php
   $this->app->make(NavigationLinkTypes::class)->register('logout', fn (string $reference): ?string => '#', keepsPlaceholder: true, label: 'Log out');
   ```

   Draw the item as a form button or script link on your site.

## Check it worked

In the menu editor, a link's kind list now includes **Legal page**, with your references to pick from. Publish the menu and read it on your site: the item's `url` is the address your resolver returned.

## Related

- [Show pages and menus on your site](/docs/packages/cms/show-pages-and-menus-on-your-site/)
- [CMS package reference](/docs/packages/cms/)
