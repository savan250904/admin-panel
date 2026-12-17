<?php

namespace App\Http\Middleware;

use App\Support\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureBranchScope
{
    public function __construct(private BranchContext $branchContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Your account has been deactivated.',
                ]);
            }

            $stored = $request->session()->get(BranchContext::SESSION_KEY);
            if ($stored === 'all' && ! $user->hasPermission('branches.switch_any')) {
                abort(403, 'Unauthorized branch scope.');
            }

            if (is_numeric($stored) && ! $user->canAccessBranch((int) $stored)) {
                abort(403, 'Unauthorized branch selection.');
            }

            // Initialize valid default scope for session
            $this->branchContext->currentSelection($user);
        }

        return $next($request);
    }
}
