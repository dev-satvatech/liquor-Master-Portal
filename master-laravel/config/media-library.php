<?php

/*
| Only the settings that differ from the package. Every other key comes from
| vendor/spatie/laravel-medialibrary/config/media-library.php.
*/

return [

    /*
    | One disk holds the images of every client website. It must be public,
    | because the image addresses are sent to those websites. The uploaded
    | originals are on a private disk, see "images" in config/portal.php.
    */

    'disk_name' => env('MEDIA_DISK', 'public'),

    /*
    | A safety net in bytes. The real limits are in config/portal.php.
    */

    'max_file_size' => 1024 * 1024 * 20,

    'allowed_extensions' => ['jpg', 'png', 'webp'],

    /*
    | The small and large versions are made during the upload, so no queue
    | worker is needed.
    */

    'queue_conversions_by_default' => false,

];
