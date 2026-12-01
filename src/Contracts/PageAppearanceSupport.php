<?php

declare(strict_types=1);

namespace Filagora\Cms\Contracts;

/**
 * Whether the site draws a page's background and border choices. The page form shows its Appearance
 * section only when this says yes, so a site whose templates ignore the choices shows no fields that
 * do nothing. The default says no for every page.
 *
 * The slug and custom route are what the editor has typed, not yet saved; the custom route is
 * normalised as the page model does on save (a leading slash, none at the end, `null` when blank).
 */
interface PageAppearanceSupport
{
    public function supportsAppearance(?string $slug, ?string $customRoute): bool;
}
