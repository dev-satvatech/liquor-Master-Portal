<?php

namespace App\Services;

use App\Support\SortOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Stores images in the shared media library. Files must be validated with ImageUpload::rules() first.
 */
class ImageService
{
    /**
     * The stored name has a random part, so the address of an image of a draft
     * cannot be guessed. The address does not change when the product is renamed.
     *
     * Only the smaller versions are public. The original goes to a private disk, because
     * its name follows from theirs and a photo can contain the location where it was taken.
     *
     * @param  string  $label  name of the product or brand, used in the file name
     */
    public function add(HasMedia $owner, UploadedFile $file, string $collection, string $label): Media
    {
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()];

        return $owner->addMedia($file)
            ->usingName(Str::limit($file->getClientOriginalName(), 250, ''))
            ->usingFileName(ltrim(Str::limit(Str::slug($label), 80, '').'-'.Str::lower(Str::random(12)), '-').".{$extension}")
            ->storingConversionsOnDisk(config('media-library.disk_name'))
            ->toMediaCollection($collection, config('portal.images.originals_disk'));
    }

    /**
     * Places an image after or before another one of the same product.
     *
     * @return array<int, int> image ID => sort order
     *
     * @throws ValidationException
     */
    public function move(Model&HasMedia $owner, Media $image, ?int $after, ?int $before): array
    {
        return DB::transaction(function () use ($owner, $image, $after, $before): array {
            // Lock before any other read, so two moves at the same time follow each other.
            $owner->newQuery()->whereKey($owner->getKey())->lockForUpdate()->get();

            return SortOrder::move($owner->images()->get(), 'order_column', $image->id, $after, $before);
        });
    }
}
