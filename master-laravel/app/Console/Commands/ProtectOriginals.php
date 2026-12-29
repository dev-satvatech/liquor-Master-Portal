<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

/**
 * For images uploaded before originals had their own disk. New uploads do not need it.
 */
#[Signature('portal:protect-originals')]
#[Description('Move the originals of uploaded images from the public to the private disk. Can be run again.')]
class ProtectOriginals extends Command
{
    public function handle(): int
    {
        $private = config('portal.images.originals_disk');

        // The configuration was cached before the update that added this disk.
        if ($private === null) {
            $this->components->error('The saved configuration is from an earlier version. Run "php artisan optimize:clear" and try again.');

            return self::FAILURE;
        }

        if ($private === config('media-library.disk_name')) {
            $this->components->error('MEDIA_ORIGINALS_DISK and MEDIA_DISK are the same disk, so originals would stay public.');

            return self::FAILURE;
        }

        $moved = $failed = 0;

        foreach (Media::where('disk', '!=', $private)->lazyById() as $media) {
            if ($this->move($media, $private)) {
                $moved++;
            } else {
                $failed++;
                $this->components->warn("Image {$media->id} was not moved, because its file {$media->file_name} is missing or cannot be moved.");
            }
        }

        $this->components->info("Originals moved: {$moved}. Not moved: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * The record changes last, so a move that stopped halfway is finished by the next run.
     */
    private function move(Media $media, string $private): bool
    {
        $from = Storage::disk($media->disk);
        $to = Storage::disk($private);
        $path = PathGeneratorFactory::create($media)->getPath($media).$media->file_name;

        if ($from->exists($path)) {
            $stream = $from->readStream($path);

            if (! $stream || ! $to->put($path, $stream) || $to->size($path) !== $from->size($path) || ! $from->delete($path)) {
                return false;
            }
        } elseif (! $to->exists($path)) {
            return false;
        }

        // Without events and without a new updated_at: nothing changes for websites.
        Media::whereKey($media->id)->toBase()->update([
            'disk' => $private,
            'conversions_disk' => $media->conversions_disk ?: $media->disk,
        ]);

        return true;
    }
}
