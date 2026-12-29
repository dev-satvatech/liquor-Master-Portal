<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ApiKeyAction;
use App\Enums\ApiKeyStatus;
use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\ApiKeyRequest;
use App\Http\Requests\Backend\Lists\ApiKeyListRequest;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Services\ApiKeyService;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Labels and pausing are changed without a page reload, see public/js/api-keys.js.
 */
class ApiKeyController extends Controller
{
    use RespondsWithLists;

    public function __construct(private ApiKeyService $keys) {}

    /**
     * The keys of all websites.
     */
    public function index(ApiKeyListRequest $request): View|JsonResponse
    {
        return $this->listResponse($request, 'backend.api-keys.index', 'backend.api-keys._results', [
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
        $key = $this->keys->create($client, $request->validated('label'));

        // Sessions are stored in the database, so the key is encrypted for the one request it is kept.
        return redirect()->route('portal.api-clients.edit', $client)->with('new_api_key', Crypt::encryptString($key));
    }

    public function update(ApiKeyRequest $request, ApiClient $client, ApiKey $key): JsonResponse
    {
        $key->update($request->validated());

        return $this->changed($client, $key, 'The label was saved.');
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

    /**
     * The parts of the page that show this key.
     */
    private function changed(ApiClient $client, ApiKey $key, string $message, int $status = 200): JsonResponse
    {
        $data = ['client' => $client, 'key' => $key];

        return $this->notStored([
            'message' => $message,
            'status' => $key->status()->value,
            'cells' => [
                'label' => view('backend.api-keys._label', $data)->render(),
                'status' => view('backend.api-keys._status', $data)->render(),
                'actions' => view('backend.api-keys._actions', $data)->render(),
            ],
            'history' => view('backend.api-keys._history', ['events' => $client->recentKeyEvents()])->render(),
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
