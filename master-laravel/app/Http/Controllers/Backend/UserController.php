<?php

namespace App\Http\Controllers\Backend;

use App\Enums\PortalRole;
use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Lists\UserListRequest;
use App\Http\Requests\Backend\StoreUserRequest;
use App\Http\Requests\Backend\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use RespondsWithLists;

    public function __construct(private UserService $users) {}

    public function index(UserListRequest $request): View|JsonResponse
    {
        return $this->listResponse($request, 'backend.users.index', 'backend.users._results', [
            'users' => $this->filtered($request)
                ->with('roles')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
    }

    public function suggestions(UserListRequest $request): JsonResponse
    {
        return $this->suggestionsResponse($this->filtered($request), 'name', $request->search(), fn (User $user): ?string => $user->email);
    }

    public function create(Request $request): View
    {
        return view('backend.users.create', ['roles' => PortalRole::assignableBy($request->user())]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->safe()->except('role'), $request->enum('role', PortalRole::class));

        return redirect()->route('portal.users.index')->with('status', "{$user->name} was added.");
    }

    public function edit(Request $request, User $user): View
    {
        return view('backend.users.edit', [
            'user' => $user,
            'roles' => PortalRole::assignableBy($request->user()),
            'isSelf' => $user->is($request->user()),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->safe()->except('role'), $request->enum('role', PortalRole::class));

        return redirect()->route('portal.users.index')->with('status', "{$user->name} was saved.");
    }

    /**
     * @return Builder<User>
     */
    private function filtered(UserListRequest $request): Builder
    {
        $search = $request->search();
        $role = $request->enum('role', PortalRole::class);
        $status = $request->string('status')->toString();
        $signedIn = $request->string('signed_in')->toString();

        return User::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
            ->when($role, fn ($query) => $query->whereRelation('roles', 'name', $role->value))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($signedIn === 'yes', fn ($query) => $query->whereNotNull('last_login_at'))
            ->when($signedIn === 'no', fn ($query) => $query->whereNull('last_login_at'));
    }
}
