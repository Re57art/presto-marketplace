<?php

namespace App\Http\Controllers;

use App\Models\User;

class AdminController extends Controller
{
    public function confirmRevisor(string $token)
    {
        $user = User::findByRevisorRequestToken($token);

        return view('admin.confirm-revisor', compact('user', 'token'));
    }

    public function makeRevisor(string $token)
    {
        $user = User::findByRevisorRequestToken($token);

        if (! $user) {
            return redirect()->route('homepage')->with('error', __('ui.revisorRequestNotFound'));
        }

        $user->forceFill(['is_revisor' => true, 'revisor_requested_at' => null, 'revisor_request_token' => null])->save();

        return redirect()->route('homepage')->with('message', __('ui.revisorPromoted', ['name' => $user->name]));
    }
}
