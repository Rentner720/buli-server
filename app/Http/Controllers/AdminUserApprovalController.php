<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminUserApprovalController extends Controller
{
    public function show(User $user)
    {
        abort_unless(auth()->user()->is_admin, 403);

        return view('admin.approve-user', [
            'user' => $user,
        ]);
    }

    public function approve(Request $request, User $user)
    {
        abort_unless(auth()->user()->is_admin, 403);

        $user->update([
            'approved' => true,
        ]);

        return redirect()
            ->route('admin.approve-user', $user)
            ->with(
                'status',
                'Der Benutzer wurde erfolgreich freigeschaltet.'
            );
    }
}