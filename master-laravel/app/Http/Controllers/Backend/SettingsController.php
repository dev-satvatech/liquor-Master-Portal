<?php

namespace App\Http\Controllers\Backend;

use App\Enums\CleanupFrequency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\ApiLimitsRequest;
use App\Http\Requests\Backend\LoginLogCleanupRequest;
use App\Http\Requests\Backend\SettingsRequest;
use App\Http\Requests\Backend\TimezoneRequest;
use App\Models\LoginLog;
use App\Services\ApiLimits;
use App\Services\Catalog\CatalogCache;
use App\Support\LoginLogCleanup;
use App\Support\PortalTimezone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SettingsController extends Controller
{
    public function __construct(private CatalogCache $cache) {}

    public function edit(PortalTimezone $timezone, LoginLogCleanup $cleanup, ApiLimits $apiLimits): View
    {
        return view('backend.settings.edit', [
            'apiLimits' => $apiLimits->defaults(),
            'cacheEnabled' => $this->cache->isEnabled(),
            'cacheSeconds' => $this->cache->seconds(),
            'cacheSummary' => $this->cacheSummary(),
            'cleanup' => $cleanup->settings(),
            'cleanupTexts' => $cleanup->texts(),
            'timezone' => $timezone->name(),
            'timezones' => PortalTimezone::options(),
        ]);
    }

    public function update(SettingsRequest $request): JsonResponse|RedirectResponse
    {
        $this->cache->setEnabled($request->boolean('cache_enabled'), $request->integer('cache_seconds'));

        return $this->saved($request, 'The cache settings were saved.', ['texts' => ['cache' => $this->cacheSummary()]]);
    }

    public function updateTimezone(TimezoneRequest $request, PortalTimezone $timezone, LoginLogCleanup $cleanup): JsonResponse|RedirectResponse
    {
        $timezone->save($request->timezone());

        return $this->saved($request, 'The timezone was saved.', ['texts' => ['current-time' => $timezone->format(now()), ...$cleanup->texts()]]);
    }

    public function updateApiLimits(ApiLimitsRequest $request, ApiLimits $limits): JsonResponse|RedirectResponse
    {
        $limits->saveDefaults($request->validated());

        return $this->saved($request, 'The default API limits were saved.');
    }

    public function updateLoginLogCleanup(LoginLogCleanupRequest $request, LoginLogCleanup $cleanup): JsonResponse|RedirectResponse
    {
        $cleanup->save(
            $request->boolean('cleanup_enabled'),
            $request->enum('cleanup_frequency', CleanupFrequency::class),
            $request->validated('cleanup_time'),
            $request->integer('cleanup_days'),
        );

        return $this->saved($request, 'The cleanup settings were saved.', ['texts' => $cleanup->texts()]);
    }

    /**
     * Deletes every sign-in log, whatever its age. Who did it is written to the application log.
     */
    public function flushLoginLogs(Request $request, LoginLogCleanup $cleanup): JsonResponse|RedirectResponse
    {
        $deleted = LoginLog::query()->delete();
        Log::notice('All sign-in logs were deleted in the portal.', ['user_id' => $request->user()->id, 'deleted' => $deleted]);

        return $this->saved($request, 'All sign-in logs were deleted.', ['texts' => $cleanup->texts()]);
    }

    public function clearCache(Request $request): JsonResponse|RedirectResponse
    {
        $this->cache->clear();

        return $this->saved($request, 'The cache was cleared.');
    }

    /**
     * JSON for the page script, and a redirect for a browser without it.
     *
     * @param  array{texts?: array<string, string>}  $data  the texts on the page that changed, by data-text name
     */
    private function saved(Request $request, string $message, array $data = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, ...$data]);
        }

        return redirect()->route('portal.settings.edit')->with('status', $message);
    }

    private function cacheSummary(): string
    {
        return $this->cache->isEnabled()
            ? 'The cache is on. A response is kept for '.number_format($this->cache->seconds()).' seconds at most.'
            : 'The cache is off now, so nothing is kept.';
    }
}
