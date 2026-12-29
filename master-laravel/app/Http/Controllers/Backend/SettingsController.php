<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\LoginLogCleanupRequest;
use App\Http\Requests\Backend\SettingsRequest;
use App\Http\Requests\Backend\TimezoneRequest;
use App\Services\Catalog\CatalogCache;
use App\Support\LoginLogCleanup;
use App\Support\PortalTimezone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(private CatalogCache $cache) {}

    public function edit(PortalTimezone $timezone, LoginLogCleanup $cleanup): View
    {
        return view('backend.settings.edit', [
            'cacheEnabled' => $this->cache->isEnabled(),
            'cacheSeconds' => $this->cache->seconds(),
            'cacheSummary' => $this->cacheSummary(),
            'cleanup' => $cleanup->settings(),
            'cleanupSummary' => $cleanup->summary(),
            'timezone' => $timezone->name(),
            'timezones' => PortalTimezone::options(),
        ]);
    }

    public function update(SettingsRequest $request): JsonResponse|RedirectResponse
    {
        $this->cache->setEnabled($request->boolean('cache_enabled'), $request->integer('cache_seconds'));

        return $this->saved($request, 'The cache settings were saved.', ['summary' => $this->cacheSummary()]);
    }

    public function updateTimezone(TimezoneRequest $request, PortalTimezone $timezone): JsonResponse|RedirectResponse
    {
        $timezone->save($request->timezone());

        return $this->saved($request, 'The timezone was saved.', ['current_time' => $timezone->format(now())]);
    }

    public function updateLoginLogCleanup(LoginLogCleanupRequest $request, LoginLogCleanup $cleanup): JsonResponse|RedirectResponse
    {
        $cleanup->save($request->boolean('cleanup_enabled'), $request->integer('cleanup_days'));

        return $this->saved($request, 'The cleanup settings were saved.', ['summary' => $cleanup->summary()]);
    }

    public function clearCache(Request $request): JsonResponse|RedirectResponse
    {
        $this->cache->clear();

        return $this->saved($request, 'The cache was cleared.');
    }

    /**
     * JSON for the page script, and a redirect for a browser without it.
     *
     * @param  array<string, string>  $data  the texts on the page that changed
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
