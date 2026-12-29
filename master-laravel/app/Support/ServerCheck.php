<?php

namespace App\Support;

use App\Enums\PortalRole;
use App\Enums\ProductStatus;
use App\Models\Option;
use App\Models\ProductFamily;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\UserRoleSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Checks if this server is ready for visitors. It changes nothing and never returns secrets.
 *
 * A problem must be solved before going live. A warning is a choice the owner may make.
 */
class ServerCheck
{
    public const OK = 'ok';

    public const WARNING = 'warning';

    public const PROBLEM = 'problem';

    /** Saved every minute by the scheduler, see routes/console.php. */
    public const SCHEDULER_LAST_RUN = 'scheduler_last_run';

    /** Text that shows that the web server sent the file itself. */
    private const PRIVATE_FILES = ['.env' => 'APP_KEY=', 'composer.json' => '"laravel/framework"'];

    /**
     * @return list<array{level: string, name: string, advice: string}>
     */
    public function run(): array
    {
        return [
            ...$this->configuration(),
            ...$this->files(),
            ...$this->database(),
            ...$this->website(),
        ];
    }

    /**
     * @return list<array{level: string, name: string, advice: string}>
     */
    private function configuration(): array
    {
        return [
            $this->result('Live environment', app()->isProduction(), 'Set APP_ENV=production in .env.'),
            $this->result('Error details hidden', ! config('app.debug'), 'Set APP_DEBUG=false in .env. Error pages now show code and settings to visitors.'),
            $this->result('Address uses HTTPS', $this->usesHttps(), 'Set APP_URL in .env to the https:// address of the portal.'),
            $this->result('Sign-in cookie only over HTTPS', config('session.secure') === true, 'Set SESSION_SECURE_COOKIE=true in .env.', self::WARNING),
            $this->result('Browsers told to use only HTTPS', config('portal.hsts_seconds') > 0, 'Set HSTS_SECONDS=31536000 in .env once the certificate is known to renew itself.', self::WARNING),
            $this->result('Email is sent', ! in_array(config('mail.default'), ['log', 'array'], true), 'Fill in the MAIL_* values in .env. Until then nobody receives a password reset email.', self::WARNING),
            $this->result('Configuration saved for speed', app()->configurationIsCached(), 'Run "php artisan optimize".', self::WARNING),
        ];
    }

    /**
     * @return list<array{level: string, name: string, advice: string}>
     */
    private function files(): array
    {
        $folders = array_filter(
            [storage_path('app/private'), storage_path('app/public'), storage_path('framework/views'), storage_path('logs'), app()->bootstrapPath('cache')],
            fn (string $folder): bool => ! is_dir($folder) || ! is_writable($folder),
        );
        $results = [
            $this->result('Folders can be written', $folders === [], 'Make these folders writable for the web server: '.implode(', ', $folders)),
            $this->result('Images can be resized', function_exists('imagewebp') && function_exists('exif_read_data'), 'Turn on the PHP extensions gd (with WebP) and exif.'),
            $this->result('Original photos are private', config('portal.images.originals_disk') !== config('media-library.disk_name'), 'MEDIA_ORIGINALS_DISK and MEDIA_DISK must be different disks.'),
        ];

        if (config('media-library.disk_name') === 'public') {
            $link = realpath(public_path('storage'));
            $results[] = $this->result('Images can be opened', $link !== false && $link === realpath(storage_path('app/public')), 'Run "php artisan storage:link".');
        }

        $env = app()->environmentFilePath();

        if (PHP_OS_FAMILY !== 'Windows' && is_file($env)) {
            $results[] = $this->result('Other users of the server cannot read .env', (fileperms($env) & 0004) === 0, 'Run "chmod 640 .env", then check that the portal still opens.', self::WARNING);
        }

        return $results;
    }

    /**
     * @return list<array{level: string, name: string, advice: string}>
     */
    private function database(): array
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            return [$this->result('Database connection', false, 'Check the DB_* values in .env.')];
        }

        $migrator = app('migrator');
        $pending = array_diff(
            array_keys($migrator->getMigrationFiles(database_path('migrations'))),
            $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [],
        );
        $results = [
            $this->result('Database connection', true),
            $this->result('Database is up to date', $pending === [], 'Make a backup, then run "php artisan migrate --force". Missing: '.count($pending).'.'),
        ];

        // The other checks need the tables.
        if ($pending !== []) {
            return $results;
        }

        $active = User::where('is_active', true);
        $lastRun = Option::values([self::SCHEDULER_LAST_RUN])[self::SCHEDULER_LAST_RUN] ?? null;

        return [
            ...$results,
            $this->result('Active Super Admin', (clone $active)->whereHas('roles', fn ($roles) => $roles->where('name', PortalRole::SuperAdmin->value))->exists(), 'Run "php artisan portal:create-super-admin".'),
            $this->result('No sample users', (clone $active)->whereIn('email', array_keys(UserRoleSeeder::USERS))->doesntExist(), 'Deactivate the users with an @example.com address under Users & roles.'),
            $this->result('No sample products', ProductFamily::where('product_family_slug', 'like', 'test-%')->where('product_family_status', ProductStatus::Published->value)->doesntExist(), 'Products whose slug starts with "test-" are published, so client websites receive them.', self::WARNING),
            $this->result('Earlier photos are private', Media::where('disk', '!=', config('portal.images.originals_disk'))->doesntExist(), 'Run "php artisan portal:protect-originals".'),
            $this->result('Scheduled tasks run', $lastRun !== null && CarbonImmutable::parse($lastRun, 'UTC')->greaterThan(now()->subMinutes(5)), 'Add the cron line from DEPLOYMENT.md, then wait two minutes.'),
        ];
    }

    /**
     * Opens the website the way a visitor does.
     *
     * @return list<array{level: string, name: string, advice: string}>
     */
    private function website(): array
    {
        $url = rtrim((string) config('app.url'), '/');

        try {
            $opens = $this->get("{$url}/up")->status() === 200;
            $files = $this->publicFiles($url);
        } catch (ConnectionException) {
            return [$this->result('Website opens', false, "This server could not open {$url} itself. Open it in a browser, and check that {$url}/composer.json does not show a file.", self::WARNING)];
        }

        $results = [
            $this->result('Website opens', $opens, "{$url}/up does not answer with 200. The reason can be in storage/logs."),
            $this->result('Private files are closed', $files === [], 'Everyone can open '.implode(' and ', $files).'. Point the web address to the public folder. If .env was open, replace every password and key in it.'),
        ];

        if ($this->usesHttps()) {
            try {
                $response = $this->get('http://'.Str::after($url, 'https://'));
                $redirects = $response->redirect() && str_starts_with($response->header('Location'), 'https://');
            } catch (ConnectionException) {
                // Nothing answers without HTTPS.
                $redirects = true;
            }

            $results[] = $this->result('http:// goes to https://', $redirects, 'Turn on the redirect to HTTPS at the hosting provider.');
        }

        return $results;
    }

    /**
     * Also below the name of this folder, for when the address points to the folder above it.
     *
     * @return list<string>
     */
    private function publicFiles(string $url): array
    {
        $public = [];

        foreach (['', basename(base_path()).'/'] as $folder) {
            foreach (self::PRIVATE_FILES as $file => $text) {
                $response = $this->get("{$url}/{$folder}{$file}");

                if ($response->successful() && str_contains($response->body(), $text)) {
                    $public[] = "{$url}/{$folder}{$file}";
                }
            }
        }

        return $public;
    }

    private function get(string $url): Response
    {
        return Http::timeout(10)->connectTimeout(5)->withoutRedirecting()->get($url);
    }

    private function usesHttps(): bool
    {
        return str_starts_with((string) config('app.url'), 'https://');
    }

    /**
     * @return array{level: string, name: string, advice: string}
     */
    private function result(string $name, bool $passed, string $advice = '', string $otherwise = self::PROBLEM): array
    {
        return ['level' => $passed ? self::OK : $otherwise, 'name' => $name, 'advice' => $passed ? '' : $advice];
    }
}
