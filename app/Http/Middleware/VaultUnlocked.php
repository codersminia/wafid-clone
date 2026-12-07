<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VaultUnlocked
{
    public const IDLE_TIMEOUT_SECONDS = 900; // 15 minutes

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (!$user || !$user->is_admin || !$user->is_owner) {
            return redirect()->route('admin.dashboard');
        }

        if (empty($user->vault_pin)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status'   => 'locked',
                    'message'  => 'Please set up your Personal Vault PIN first.',
                    'redirect' => route('admin.personal_vault.setup_pin'),
                ], 423);
            }

            return redirect()->route('admin.personal_vault.setup_pin');
        }

        $unlockedAt = $request->session()->get('personal_vault_unlocked_at');
        $unlockedUserId = $request->session()->get('personal_vault_user_id');
        $now = now()->timestamp;

        $isUnlocked = $unlockedAt
            && (int) $unlockedUserId === (int) $user->id
            && ($now - (int) $unlockedAt) <= self::IDLE_TIMEOUT_SECONDS;

        if (!$isUnlocked) {
            $wasPreviouslyUnlocked = (bool) $unlockedAt;
            $request->session()->forget(['personal_vault_unlocked_at', 'personal_vault_user_id']);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status'   => 'locked',
                    'message'  => 'Personal Vault is locked. Please enter your PIN.',
                    'redirect' => route('admin.personal_vault.unlock'),
                ], 423);
            }

            $redirect = redirect()->route('admin.personal_vault.unlock');
            if ($wasPreviouslyUnlocked) {
                $redirect->with('info', 'Your Personal Vault was automatically locked due to inactivity.');
            }

            return $redirect;
        }

        // Refresh idle timer on each unlocked request
        $request->session()->put('personal_vault_unlocked_at', $now);

        return $next($request);
    }
}
