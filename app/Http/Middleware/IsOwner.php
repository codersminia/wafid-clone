<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IsOwner
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && $user->is_admin && $user->is_owner) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Access restricted to the account owner.',
            ], 403);
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('error', 'Personal Vault is restricted to the owner account.');
    }
}
