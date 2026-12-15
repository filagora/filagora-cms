<?php

declare(strict_types=1);

namespace Filagora\Cms\Contracts;

/**
 * Whether the site lets a page choose the framed layout over the one its address gives it. The page
 * form shows its Page layout choice only when this says yes, so a site whose templates ignore it
 * shows no field that does nothing. The default says no.
 */
interface PageLayoutSupport
{
    public function offersLayoutChoice(): bool;
}
