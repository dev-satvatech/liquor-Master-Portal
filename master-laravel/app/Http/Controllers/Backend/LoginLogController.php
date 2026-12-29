<?php

namespace App\Http\Controllers\Backend;

use App\Enums\LoginResult;
use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LoginLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $result = $request->enum('result', LoginResult::class);

        return view('backend.users.sign-ins', [
            'logs' => LoginLog::query()
                ->with('user:id,name')
                ->when($search !== '', fn ($query) => $query->whereLike('email', "%{$search}%"))
                ->when($result, fn ($query) => $query->where('result', $result))
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }
}
