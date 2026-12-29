<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\SettingsRequest;
use App\Http\Requests\Backend\TimezoneRequest;
use App\Services\Catalog\CatalogCache;
use App\Support\PortalTimezone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SettingsController extends Controller
{
    public function __construct(private CatalogCache $cache) {}

    public function edit(PortalTimezone $timezone): View
    {
        return view('backend.settings.edit', [
            'cacheEnabled' => $this->cache->isEnabled(),
            'timezone' => $timezone->name(),
            'timezones' => PortalTimezone::options(),
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $this->cache->setEnabled($request->boolean('cache_enabled'));

        return redirect()->route('portal.settings.edit')->with('status', 'The settings were saved.');
    }

    public function updateTimezone(TimezoneRequest $request, PortalTimezone $timezone): RedirectResponse
    {
        $timezone->save($request->validated('timezone'));

        return redirect()->route('portal.settings.edit')->with('status', 'The timezone was saved.');
    }

    public function clearCache(): RedirectResponse
    {
        $this->cache->clear();

        return redirect()->route('portal.settings.edit')->with('status', 'The cache was cleared.');
    }
}
