<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ApiRequestResult;
use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\ApiRequestLog;
use App\Support\PerPage;
use App\Support\PortalDay;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ApiRequestLogController extends Controller
{
    /**
     * The log can hold millions of rows, so the rows are not counted.
     */
    public function __invoke(Request $request): View
    {
        return view('backend.api-logs.index', [
            'logs' => $this->filtered($request)
                ->with('client:id,name')
                ->latest()
                ->latest('id')
                ->simplePaginate(PerPage::from($request))
                ->withQueryString(),
            'clients' => ApiClient::orderBy('name')->orderBy('id')->pluck('name', 'id')->all(),
        ]);
    }

    /**
     * @return Builder<ApiRequestLog>
     */
    private function filtered(Request $request): Builder
    {
        $search = $request->string('q')->trim()->toString();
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
