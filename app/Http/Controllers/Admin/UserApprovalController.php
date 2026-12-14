<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserApprovalController extends Controller
{
    public function index(): View
    {
        return view('admin.user-approvals', [
            'pendingUsers' => User::query()
                ->where('approval_status', 'pending')
                ->latest('created_at')
                ->paginate(20),
            'roleOptions' => UserRole::options(),
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->approval_status === 'pending', 404);

        $validated = $request->validate([
            'role' => ['nullable', Rule::in(array_keys(UserRole::options()))],
        ]);

        $user->forceFill([
            'role' => $validated['role'] ?? UserRole::EndUser->value(),
            'approval_status' => 'approved',
            'is_active' => true,
        ])->save();

        $roleLabel = UserRole::options()[$user->role] ?? str($user->role)->replace('_', ' ')->title()->toString();

        return back()->with('status', "Approved the account for {$user->email} with {$roleLabel} access.");
    }

    public function reject(User $user): RedirectResponse
    {
        abort_unless($user->approval_status === 'pending', 404);

        $user->forceFill([
            'approval_status' => 'rejected',
            'is_active' => false,
        ])->save();

        return back()->with('status', "Rejected the account request for {$user->email}.");
    }
}
