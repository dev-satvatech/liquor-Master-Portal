<?php

namespace App\Support;

use App\Rules\ReadableImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Number;

/**
 * Limits for uploaded images, from config/portal.php and the PHP settings of the server.
 */
class ImageUpload
{
    public const ACCEPT = 'image/jpeg,image/png,image/webp';

    /**
     * PHP refuses larger files itself, so its limit counts too.
     */
    public static function maxKilobytes(): int
    {
        return (int) min(config('portal.images.max_kilobytes'), UploadedFile::getMaxFilesize() / 1024);
    }

    /**
     * Largest total of one upload in bytes, with some room for the other fields. 0 means no limit.
     */
    public static function maxTotalBytes(): int
    {
        return max(0, ini_parse_quantity((string) ini_get('post_max_size')) - 65536);
    }

    /**
     * The type is read from the contents of the file, not from its name.
     *
     * @return list<mixed>
     */
    public static function rules(): array
    {
        $side = config('portal.images.max_dimension');

        return ['bail', 'file', 'max:'.self::maxKilobytes(), 'mimes:jpg,png,webp', "dimensions:max_width={$side},max_height={$side}", new ReadableImage];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $field): array
    {
        $side = config('portal.images.max_dimension');
        $tooLarge = ':attribute is too large. The limit is '.self::maxSizeLabel().'.';

        return [
            "{$field}.file" => ':attribute was not uploaded. Try again.',
            "{$field}.uploaded" => $tooLarge,
            "{$field}.max" => $tooLarge,
            "{$field}.mimes" => ':attribute is not a JPG, PNG or WebP image.',
            "{$field}.dimensions" => ":attribute cannot be used. An image can be up to {$side} pixels wide and high.",
        ];
    }

    public static function hint(bool $multiple = false): string
    {
        return 'JPG, PNG or WebP, up to '.self::maxSizeLabel().($multiple ? ' each.' : '.');
    }

    private static function maxSizeLabel(): string
    {
        return Number::fileSize(self::maxKilobytes() * 1024, maxPrecision: 1);
    }
}
