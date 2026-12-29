<?php

namespace App\Http\Controllers\Backend;

use App\Enums\LoginResult;
use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Lists\LoginLogListRequest;
use App\Models\LoginLog;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class LoginLogController extends Controller
{
    use RespondsWithLists;

    public function index(LoginLogListRequest $request): View|JsonResponse
    {
        return $this->listResponse($request, 'backend.users.sign-ins', 'backend.users._sign-in-results', [
            'logs' => $this->filtered($request)
                ->with('user:id,name')
                ->latest('id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
    }

    /**
     * Every email address once.
     */
    public function suggestions(LoginLogListRequest $request): JsonResponse
    {
        return $this->notStored(['suggestions' => $request->search() === '' ? [] : $this->filtered($request)
            ->distinct()
            ->orderBy('email')
            ->limit(self::SUGGESTIONS)
            ->pluck('email')
            ->map(fn (string $email): array => ['text' => $email, 'detail' => null])
            ->all(),
        ]);
    }

    /**
     * @return Builder<LoginLog>
     */
    private function filtered(LoginLogListRequest $request): Builder
    {
        $search = $request->search();
        $result = $request->enum('result', LoginResult::class);

        return LoginLog::query()
            ->when($search !== '', fn ($query) => $query->whereLike('email', "%{$search}%"))
            ->when($result, fn ($query) => $query->where('result', $result));
    }
}
