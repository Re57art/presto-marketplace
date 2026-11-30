<?php

namespace App\Http\Controllers;

use App\Models\User;

class AdminController extends Controller
{
    public function confirmRevisor(User $user)
    {
        return view('admin.confirm-revisor', compact('user'));
    }

    public function makeRevisor(User $user)
    {
        $user->is_revisor = true;
        $user->save();

        return redirect()->route('homepage')->with('message', __('ui.revisorPromoted', ['name' => $user->name]));
    }
}
