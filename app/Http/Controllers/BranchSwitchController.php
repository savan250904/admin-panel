<?php

namespace App\Http\Controllers;

use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchSwitchController extends Controller
{
    public function switch(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $validated = $request->validate([
            'branch_scope' => ['required', 'string', 'max:32'],
        ]);

        $user = $request->user();
        abort_if(! $user, 401);

        $branchContext->switchScope($user, $validated['branch_scope']);

        return back()->with('status', 'Active branch context updated.');
    }
}
