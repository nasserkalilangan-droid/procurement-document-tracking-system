<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterUserRequest $request): RedirectResponse
    {
        User::query()->create([
            ...$request->safe()->only(['name', 'email', 'office', 'password']),
            'role' => 'end_user',
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        return redirect()
            ->route('login')
            ->with('status', 'Your account request was received. You can sign in after an administrator approves it.');
    }
}
