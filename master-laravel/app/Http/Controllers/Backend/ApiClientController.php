<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ApiClientState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\ApiClientRequest;
use App\Models\ApiClient;
use App\Support\PerPage;
use App\Support\PortalTimezone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;

class ApiClientController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();
        $state = ApiClientState::tryFrom($status);

        return view('backend.api-clients.index', [
            'clients' => ApiClient::query()
                ->withCount('workingKeys')
                ->when($search !== '', fn ($query) => $query->whereAny(['name', 'website_url', 'contact_name', 'contact_email'], 'like', "%{$search}%"))
                ->when($state, fn ($query) => $query->inState($state))
                ->when($status === ApiClient::ENDING_SOON, fn ($query) => $query->endingSoon())
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
    }

    public function create(PortalTimezone $timezone): View
    {
        $today = now($timezone->name());

        return view('backend.api-clients.create', [
            'startsOn' => $today->toDateString(),
            'endsOn' => $today->addYearNoOverflow()->toDateString(),
        ]);
    }

    public function store(ApiClientRequest $request): RedirectResponse
    {
        $client = ApiClient::create($request->validated());

        return redirect()->route('portal.api-clients.edit', $client)
            ->with('status', "{$client->name} was added. Create an API key for it below.");
    }

    /**
     * Also shows a key that was just created, once. See ApiKeyController::store().
     */
    public function edit(ApiClient $client): Response
    {
        $newKey = session('new_api_key');

        return response()
            ->view('backend.api-clients.edit', [
                'client' => $client,
                'keys' => $client->keys()->orderByRaw('cancelled_at is not null')->orderByDesc('id')->get(),
                'newKey' => $newKey ? Crypt::decryptString($newKey) : null,
            ])
            // Keeps the key out of the browser cache and the back button.
            ->header('Cache-Control', 'no-store, private');
    }

    public function update(ApiClientRequest $request, ApiClient $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()->route('portal.api-clients.index')->with('status', "{$client->name} was saved.");
    }

    /**
     * Its keys are deleted with it.
     */
    public function destroy(ApiClient $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('portal.api-clients.index')->with('status', "{$client->name} was deleted.");
    }
}
