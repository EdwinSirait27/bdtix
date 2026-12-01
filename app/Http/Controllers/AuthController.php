<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use App\Services\LoginThrottle;


class AuthController extends Controller
{
    public function loginPage()
    {
        return view('auth.login');
    }

    public function login(Request $request)
{
    $request->validate([
        'username' => 'required|string|max:100',
        'password' => 'required|string|max:255',
    ]);

    $username = mb_strtolower(trim($request->username));
    $ip       = $request->ip();

    $user     = User::with('employee')->where('username', $request->username)->first();
    $throttle = new LoginThrottle($request, $user, $username);

    // Dihitung sebelum password dicek, supaya request paralel tidak bisa melewati batas
    if ($seconds = $throttle->attempt()) {
        Log::warning('Login rate limited', ['username' => $username, 'ip' => $ip]);
        return back()->withInput($request->only('username'))->with('error', "Too many failed attempts. Try again in {$seconds} seconds.");
    }

    // Dicek sebelum password: jawabannya sama untuk akun yang ada maupun tidak, jadi pesan ini
    // tidak membocorkan akun mana yang masih memakai password default.
    $defaultPassword = fn (string $name) => mb_strtolower(trim($request->password)) === mb_strtolower(trim($name));

    if ($defaultPassword($request->username)) {
        return $this->defaultPasswordResponse($request, $username);
    }

    // Auth::validate tetap dipanggil walau user tidak ada, agar waktu responsnya serupa
    $valid = Auth::validate([
        'username' => $request->username,
        'password' => $request->password,
    ]);

    if (! $valid || ! $user) {
        Log::info('Login failed', ['username' => $username, 'ip' => $ip]);
        return back()->withInput($request->only('username'))->with('error', 'Wrong username or password');
    }

    // Tolak password default. Dibandingkan dengan username asli dari DB, bukan input, karena MySQL
    // menganggap ejaan seperti 'budí' sama dengan 'budi'.
    if ($defaultPassword($user->username)) {
        return $this->defaultPasswordResponse($request, $username);
    }

    if ($reason = $user->accessDeniedReason()) {
        return back()->withInput($request->only('username'))->with('error', $reason);
    }

    $throttle->succeeded();

    Auth::login($user);
    $request->session()->regenerate();

    Log::info('Login successful', ['username' => $username, 'ip' => $ip]);

    return redirect()
        ->intended(route('dashboard'))
        ->with('success', 'Login successful');
}

    private function defaultPasswordResponse(Request $request, string $username)
    {
        Log::warning('Login blocked: password same as username', ['username' => $username, 'ip' => $request->ip()]);

        return back()
            ->withInput($request->only('username'))
            ->with('warning', 'Password tidak boleh sama dengan username. Silakan ganti password di HRX terlebih dahulu, lalu login kembali.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
