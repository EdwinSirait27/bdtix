<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

// Dicek di setiap request, supaya akun yang dinonaktifkan langsung keluar walau session masih hidup.
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (! $user || ! ($reason = $user->accessDeniedReason())) {
            return $next($request);
        }

        Log::warning('Session ended: account not allowed', ['user_id' => $user->id, 'reason' => $reason]);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $reason], 401);
        }

        return redirect()->route('login')->with('error', $reason);
    }
}
