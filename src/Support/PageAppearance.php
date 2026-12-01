<?php

declare(strict_types=1);

namespace Filagora\Cms\Support;

/**
 * The choices a page offers for how its content area is drawn. An empty value is the site's normal
 * look; what each value looks like is the site's to decide.
 */
final class PageAppearance
{
    public const BACKGROUND_WHITE = 'white';

    public const BACKGROUND_NONE = 'none';

    public const BORDER_NONE = 'none';

    /** The page fields that hold these choices. */
    public const FIELDS = ['background_style', 'border_style'];

    /**
     * @return array<string, string> value => label
     */
    public static function backgrounds(): array
    {
        return [
            self::BACKGROUND_WHITE => __('filagora-cms::ui.page_appearance.background_white'),
            self::BACKGROUND_NONE => __('filagora-cms::ui.page_appearance.background_none'),
        ];
    }

    /**
     * @return array<string, string> value => label
     */
    public static function borders(): array
    {
        return [
            self::BORDER_NONE => __('filagora-cms::ui.page_appearance.border_none'),
        ];
    }

    /**
     * What an editor reads for a stored value: the choice's label, "Default" when empty, and the
     * value itself when it is one this package does not know.
     */
    public static function label(string $field, mixed $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return __('filagora-cms::ui.page_appearance.default');
        }

        $options = $field === 'border_style' ? self::borders() : self::backgrounds();

        return $options[$value] ?? $value;
    }
}
