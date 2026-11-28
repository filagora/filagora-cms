<?php

declare(strict_types=1);

namespace Filagora\Cms\Media;

use Closure;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * What the media library takes, and the name it stores a file under. The files are served from
 * the site's own address, so only the types listed in `media.accepted` are taken: the ending of
 * the name and the type of the content must both be listed, and belong together.
 */
final class MediaUploads
{
    private const NAME_LENGTH = 100;

    /**
     * Apply the rules to an upload field.
     */
    public static function configure(FileUpload $upload): FileUpload
    {
        return $upload
            ->acceptedFileTypes(static fn (): array => self::mimeTypes())
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                if ($value instanceof UploadedFile && ! self::accepts($value)) {
                    $fail(__('filagora-cms::messages.media.refused_type', [
                        'file' => $value->getClientOriginalName(),
                        'types' => implode(', ', array_keys(self::types())),
                    ]));
                }
            })
            ->getUploadedFileNameForStorageUsing(static fn (BaseFileUpload $component, TemporaryUploadedFile $file): string => self::storageName(
                $file->getClientOriginalName(),
                $component->getDisk(),
                (string) $component->getDirectory(),
            ))
            // A field's value is an upload or the record's own file, never another address.
            ->preventFilePathTampering();
    }

    /**
     * @return array<string, list<string>> the content types each name ending may have
     */
    public static function types(): array
    {
        return (array) config('filagora-cms.media.accepted', []);
    }

    /**
     * @return list<string>
     */
    public static function mimeTypes(): array
    {
        return array_values(array_unique(array_merge([], ...array_values(self::types()))));
    }

    public static function accepts(UploadedFile $file): bool
    {
        $types = self::types()[Str::lower($file->getClientOriginalExtension())] ?? [];

        return in_array($file->getMimeType(), $types, true);
    }

    /**
     * The name to store an accepted file under: letters, digits, dashes and underscores from its
     * own name, its ending in lower case, and a number when the directory already holds that name.
     */
    public static function storageName(string $originalName, Filesystem $disk, string $directory): string
    {
        $extension = Str::lower(pathinfo($originalName, PATHINFO_EXTENSION));
        $stem = (string) preg_replace('/[^A-Za-z0-9_-]+/', '-', Str::ascii(pathinfo($originalName, PATHINFO_FILENAME)));
        $stem = trim(Str::substr($stem, 0, self::NAME_LENGTH), '-');
        $stem = $stem === '' ? 'file' : $stem;

        $name = "{$stem}.{$extension}";

        for ($number = 2; $disk->exists(trim("{$directory}/{$name}", '/')); $number++) {
            $name = "{$stem}-{$number}.{$extension}";
        }

        return $name;
    }
}
