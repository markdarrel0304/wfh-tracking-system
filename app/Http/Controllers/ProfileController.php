<?php

namespace App\Http\Controllers;

use App\AuditLogger;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Deactivate the user's account while retaining employee history.
     */
    public function destroy(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_if($request->user()->role === 'admin', 403, 'Use another administrator to change your administrator access.');
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $request, $auditLogger): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($account->role === 'admin', 403, 'Use another administrator to change your administrator access.');
            $account->update(['is_active' => false, 'remember_token' => Str::random(60)]);
            $account->employee()->update(['status' => 'inactive']);
            $auditLogger->record($account, 'user.deactivated', $account, 'Deactivated own account while retaining employee history.', [], $request);
        });

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
