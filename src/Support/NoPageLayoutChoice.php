<?php

declare(strict_types=1);

namespace Filagora\Cms\Support;

use Filagora\Cms\Contracts\PageLayoutSupport;

/**
 * The default: no page layout choice is offered.
 */
final class NoPageLayoutChoice implements PageLayoutSupport
{
    public function offersLayoutChoice(): bool
    {
        return false;
    }
}
