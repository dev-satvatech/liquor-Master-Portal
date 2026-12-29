<?php

namespace App\Http\Controllers\Backend;

use App\Enums\PortalRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\StoreUserRequest;
use App\Http\Requests\Backend\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $role = $request->enum('role', PortalRole::class);
        $status = $request->string('status')->toString();

        return view('backend.users.index', [
            'users' => User::query()
                ->with('roles')
                ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
                ->when($role, fn ($query) => $query->whereRelation('roles', 'name', $role->value))
                ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(25)
                ->withQueryString(),
        ]);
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
}
