<?php

declare(strict_types=1);

namespace Filagora\Cms\Support;

use Filagora\Cms\Contracts\PageAppearanceSupport;

/**
 * The default: no page draws appearance choices, so the form does not offer them.
 */
final class NoPageAppearance implements PageAppearanceSupport
{
    public function supportsAppearance(?string $slug, ?string $customRoute): bool
    {
        return false;
    }
}
