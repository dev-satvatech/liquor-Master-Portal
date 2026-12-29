<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ApiClientState;
use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\ApiClientRequest;
use App\Http\Requests\Backend\Lists\ApiClientListRequest;
use App\Models\ApiClient;
use App\Support\PerPage;
use App\Support\PortalTimezone;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;

class ApiClientController extends Controller
{
    use RespondsWithLists;

    private const KEYS_PER_PAGE = 25;

    public function index(ApiClientListRequest $request): View|JsonResponse
    {
        return $this->listResponse($request, 'backend.api-clients.index', 'backend.api-clients._results', [
            'clients' => $this->filtered($request)
                ->withCount('activeKeys')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
    }

    public function suggestions(ApiClientListRequest $request): JsonResponse
    {
        return $this->suggestionsResponse($this->filtered($request), 'name', $request->search(), fn (ApiClient $apiClient): ?string => parse_url($apiClient->website_url, PHP_URL_HOST) ?: $apiClient->website_url);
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
    public function edit(ApiClient $client): Response|RedirectResponse
    {
        $keys = $client->keys()->orderByRaw('cancelled_at is not null')->orderByDesc('id')->paginate(self::KEYS_PER_PAGE);

        // The last key of the last page was deleted.
        if ($keys->isEmpty() && $keys->currentPage() > 1) {
            session()->reflash();

            return redirect()->route('portal.api-clients.edit', [$client, 'page' => $keys->lastPage()]);
        }

        $newKey = session('new_api_key');

        return response()
            ->view('backend.api-clients.edit', [
                'client' => $client,
                'keys' => $keys,
                'lastUsed' => $client->keys()->latest('last_used_at')->first()?->last_used_at,
                'events' => $client->recentKeyEvents(),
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

    /**
     * @return Builder<ApiClient>
     */
    private function filtered(ApiClientListRequest $request): Builder
    {
        $search = $request->search();
        $status = $request->string('status')->toString();
        $keys = $request->string('keys')->toString();
        $state = ApiClientState::tryFrom($status);

        return ApiClient::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'website_url', 'contact_name', 'contact_email'], 'like', "%{$search}%"))
            ->when($state, fn ($query) => $query->inState($state))
            ->when($status === ApiClient::ENDING_SOON, fn ($query) => $query->endingSoon())
            ->when($keys === 'yes', fn ($query) => $query->whereHas('activeKeys'))
            ->when($keys === 'no', fn ($query) => $query->whereDoesntHave('activeKeys'));
    }
}
