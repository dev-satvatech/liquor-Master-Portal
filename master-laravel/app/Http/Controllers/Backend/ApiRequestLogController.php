<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ApiRequestResult;
use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Lists\ApiRequestLogListRequest;
use App\Models\ApiClient;
use App\Models\ApiRequestLog;
use App\Support\PerPage;
use App\Support\PortalDay;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class ApiRequestLogController extends Controller
{
    use RespondsWithLists;

    /** Suggestions come from this many of the newest requests, so that a long log stays fast. */
    private const SUGGESTION_ROWS = 5000;

    /**
     * The log can hold millions of rows, so the rows are not counted.
     */
    public function index(ApiRequestLogListRequest $request): View|JsonResponse
    {
        return $this->listResponse($request, 'backend.api-logs.index', 'backend.api-logs._results', [
            'logs' => $this->filtered($request)
                ->with('client:id,name')
                ->latest()
                ->latest('id')
                ->simplePaginate(PerPage::from($request))
                ->withQueryString(),
        ], fn (): array => ['clients' => ApiClient::orderBy('name')->orderBy('id')->pluck('name', 'id')->all()]);
    }

    /**
     * Addresses, key starts and IP addresses that contain the search text, most recent first.
     */
    public function suggestions(ApiRequestLogListRequest $request): JsonResponse
    {
        $search = $request->search();

        if ($search === '') {
            return $this->notStored(['suggestions' => []]);
        }

        $suggestions = $this->filtered($request)
            ->where('id', '>', (int) ApiRequestLog::max('id') - self::SUGGESTION_ROWS)
            ->latest('id')
            ->limit(200)
            ->get(['id', 'address', 'key_start', 'ip_address'])
            ->flatMap(fn (ApiRequestLog $log): array => [
                ['text' => $log->address, 'detail' => 'Address'],
                ['text' => $log->key_start, 'detail' => 'Key'],
                ['text' => $log->ip_address, 'detail' => 'IP address'],
            ])
            ->filter(fn (array $suggestion): bool => mb_stripos($suggestion['text'] ?? '', $search) !== false)
            ->unique('text')
            ->take(self::SUGGESTIONS)
            ->values()
            ->all();

        return $this->notStored(['suggestions' => $suggestions]);
    }

    /**
     * @return Builder<ApiRequestLog>
     */
    private function filtered(ApiRequestLogListRequest $request): Builder
    {
        $search = $request->search();
        $website = $request->string('website')->toString();
        $result = $request->string('result')->toString();
        $from = PortalDay::start($request->string('from')->toString());
        $until = PortalDay::end($request->string('to')->toString());

        return ApiRequestLog::query()
            ->when($search !== '', fn (Builder $query) => $query->whereAny(['address', 'ip_address', 'key_start'], 'like', "%{$search}%"))
            ->when($website === 'deleted', fn (Builder $query) => $query->whereNull('api_client_id')->whereNotNull('client_name'))
            ->when($website === 'unknown', fn (Builder $query) => $query->whereNull('api_client_id')->whereNull('client_name'))
            ->when(ctype_digit($website), fn (Builder $query) => $query->where('api_client_id', $website))
            ->when($result === 'errors', fn (Builder $query) => $query->where('status', '>=', 400))
            ->when(ApiRequestResult::tryFrom($result), fn (Builder $query, ApiRequestResult $result) => $result->filter($query))
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($until, fn (Builder $query) => $query->where('created_at', '<', $until));
    }
}
