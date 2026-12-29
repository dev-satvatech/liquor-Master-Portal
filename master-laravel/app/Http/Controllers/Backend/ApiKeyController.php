<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ApiKeyAction;
use App\Enums\ApiKeyStatus;
use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\ApiKeyLimitsRequest;
use App\Http\Requests\Backend\ApiKeyRequest;
use App\Http\Requests\Backend\Lists\ApiKeyListRequest;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Services\ApiKeyService;
use App\Services\ApiLimits;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Labels, limits and pausing are changed without a page reload, see public/js/api-keys.js.
 */
class ApiKeyController extends Controller
{
    use RespondsWithLists;

    public function __construct(private ApiKeyService $keys, private ApiLimits $limits) {}

    /**
     * The keys of all websites.
     */
    public function index(ApiKeyListRequest $request): View|JsonResponse
    {
        return $this->listResponse($request, 'backend.api-keys.index', 'backend.api-keys._results', [
            'defaultLimits' => $this->limits->defaults(),
            'keys' => $this->filtered($request)
                ->with('client')
                ->orderByRaw('cancelled_at is not null')
                ->orderByDesc('id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
    }

    /**
     * Labels that contain the search text. Many keys can have the same label, so each is listed once.
     */
    public function suggestions(ApiKeyListRequest $request): JsonResponse
    {
        $search = $request->search();

        return $this->notStored(['suggestions' => $search === '' ? [] : $this->filtered($request)
            ->where('label', 'like', "%{$search}%")
            ->toBase()
            ->select('label')
            ->selectRaw('count(*) as total')
            ->groupBy('label')
            ->orderBy('label')
            ->limit(self::SUGGESTIONS)
            ->get()
            ->map(fn (object $row): array => ['text' => $row->label, 'detail' => $row->total.($row->total === 1 ? ' key' : ' keys')])
            ->all(),
        ]);
    }

    public function store(ApiKeyRequest $request, ApiClient $client): RedirectResponse
    {
        $this->keys->create($client, $request->validated('label'));

        // The key itself is not in the answer. It is only sent by reveal().
        return redirect()->route('portal.api-clients.edit', $client)->with('status', 'The key was created. Use Copy key in the list below, and put the key on the website\'s server.');
    }

    public function update(ApiKeyRequest $request, ApiClient $client, ApiKey $key): JsonResponse
    {
        $key->update($request->validated());

        return $this->changed($client, $key, 'The label was saved.');
    }

    public function updateLimits(ApiKeyLimitsRequest $request, ApiClient $client, ApiKey $key): JsonResponse
    {
        $key->update($request->validated());

        return $this->changed($client, $key, $key->customLimits() === []
            ? 'The key uses the default limits.'
            : 'The limits of the key were saved.');
    }

    /**
     * The full key, for Show key and Copy key. This is the only answer of the portal that contains it.
     */
    public function reveal(Request $request, ApiClient $client, ApiKey $key): JsonResponse
    {
        $fullKey = $this->keys->reveal($key, $request->user());

        if ($fullKey === null) {
            return $this->notStored(['message' => $key->key_encrypted === null
                ? 'This key cannot be shown, because its full text is not stored. Create a new key to replace it.'
                : 'This key cannot be shown, because APP_KEY of the portal has changed. The key still works. Create a new key to replace it.',
            ])->setStatusCode(409);
        }

        return $this->notStored(['key' => $fullKey, 'history' => $this->history($client)]);
    }

    public function pause(Request $request, ApiClient $client, ApiKey $key): JsonResponse
    {
        return $this->change($request, $client, $key, ApiKeyAction::Paused);
    }

    public function resume(Request $request, ApiClient $client, ApiKey $key): JsonResponse
    {
        return $this->change($request, $client, $key, ApiKeyAction::Resumed);
    }

    public function cancel(ApiClient $client, ApiKey $key): RedirectResponse
    {
        $this->keys->cancel($key);

        return redirect()->route('portal.api-clients.edit', $client)->with('status', "The key {$key->key_start}… was cancelled.");
    }

    /**
     * Returns to the list it was deleted from.
     */
    public function destroy(Request $request, ApiClient $client, ApiKey $key): RedirectResponse
    {
        $this->keys->delete($key, $request->user());

        return redirect()->back(fallback: route('portal.api-clients.edit', $client))->with('status', "The key {$key->key_start}… was deleted.");
    }

    private function change(Request $request, ApiClient $client, ApiKey $key, ApiKeyAction $action): JsonResponse
    {
        $key = $this->keys->change($key, $action, $request->user());

        return match ($key->status()) {
            ApiKeyStatus::Active => $this->changed($client, $key, 'The key is active.'),
            ApiKeyStatus::Paused => $this->changed($client, $key, 'The key is paused.'),
            // Someone else cancelled it in the meantime. The answer also updates the row.
            ApiKeyStatus::Cancelled => $this->changed($client, $key, 'This key was cancelled, so it cannot be paused or resumed.', 409),
        };
    }

    private function history(ApiClient $client): string
    {
        return view('backend.api-keys._history', ['events' => $client->recentKeyEvents()])->render();
    }

    /**
     * The parts of the page that show this key.
     */
    private function changed(ApiClient $client, ApiKey $key, string $message, int $status = 200): JsonResponse
    {
        $data = ['client' => $client, 'key' => $key, 'defaultLimits' => $this->limits->defaults()];

        return $this->notStored([
            'message' => $message,
            'status' => $key->status()->value,
            'cells' => [
                'label' => view('backend.api-keys._label', $data)->render(),
                'limits' => view('backend.api-keys._limits', $data)->render(),
                'status' => view('backend.api-keys._status', $data)->render(),
                'actions' => view('backend.api-keys._actions', $data)->render(),
            ],
            'history' => $this->history($client),
        ])->setStatusCode($status);
    }

    /**
     * @return Builder<ApiKey>
     */
    private function filtered(ApiKeyListRequest $request): Builder
    {
        $search = $request->search();
        $status = ApiKeyStatus::tryFrom($request->string('status')->toString());

        return ApiKey::query()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereAny(['label', 'key_start'], 'like', "%{$search}%")
                ->orWhereHas('client', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))))
            ->when($status, fn (Builder $query) => $query->inStatus($status));
    }
}
