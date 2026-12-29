<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\SettingsRequest;
use App\Services\Catalog\CatalogCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SettingsController extends Controller
{
    public function __construct(private CatalogCache $cache) {}

    public function edit(): View
    {
        return view('backend.settings.edit', ['cacheEnabled' => $this->cache->isEnabled()]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $this->cache->setEnabled($request->boolean('cache_enabled'));

        return redirect()->route('portal.settings.edit')->with('status', 'The settings were saved.');
    }

    public function clearCache(): RedirectResponse
    {
        $this->cache->clear();

        return redirect()->route('portal.settings.edit')->with('status', 'The cache was cleared.');
    }
}
