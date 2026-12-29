<?php

namespace App\Http\Controllers\Backend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Auth\ForgotPasswordRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;

use function Illuminate\Support\defer;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('backend.auth.forgot-password');
    }

    /**
     * The answer and its timing are the same whether or not the account exists.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $credentials = ['email' => $request->validated('email'), 'is_active' => true];

        defer(fn () => Password::sendResetLink($credentials));

        return back()->with('status', 'If an active account uses this email, a reset link is on its way.');
    }
}
