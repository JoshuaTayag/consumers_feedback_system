<?php

namespace App\Http\Controllers\UserManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserManagement\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** The logged-in user's own password. */
class ChangePasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change_password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->password = $request->validated('password');
        $user->save();

        return redirect()->route('home')->with('success', 'Your password has been changed.');
    }
}
