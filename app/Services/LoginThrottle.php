<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Pembatas percobaan login. Semua hitungan ditambah SEBELUM password dicek, sehingga
 * request paralel tidak bisa melewati batas. Login yang berhasil mengembalikan hitungannya.
 *
 * - akun + IP : 5x / menit
 * - IP        : 100x gagal / 15 menit (satu kantor bisa berbagi satu IP)
 * - akun      : setelah 10x gagal / 15 menit tidak dikunci, tetapi diberi jeda 2, 4, 8, 16, lalu 30 detik
 *
 * Perangkat yang pernah berhasil login ke akun itu hanya dibatasi 5x / menit per perangkat,
 * jadi orang lain tidak bisa menghalangi pemilik akun masuk dari perangkatnya sendiri.
 */
class LoginThrottle
{
    private const COOKIE           = 'bdtix_known_device';
    private const COOKIE_MINUTES   = 60 * 24 * 90;
    private const PER_MINUTE       = 5;
    private const IP_MAX           = 100;
    private const ACCOUNT_FREE     = 10;
    private const ACCOUNT_MAX_WAIT = 30;
    private const WINDOW           = 900;

    private string $account;
    private ?string $deviceKey = null;

    public function __construct(private Request $request, private ?User $user, string $username)
    {
        // Kunci memakai id akun dari DB: variasi ejaan (aksen, huruf lebar) tetap satu hitungan
        $this->account = $user ? "id:{$user->id}" : 'name:' . sha1(mb_strtolower($username));

        $device = $this->device();
        if ($user && in_array($user->id, $device['users'], true)) {
            $this->deviceKey = 'login-device:' . sha1($device['token']) . '|' . $this->account;
        }
    }

    // Catat satu percobaan. Mengembalikan jumlah detik harus menunggu, atau null bila boleh lanjut.
    public function attempt(): ?int
    {
        if ($this->deviceKey) {
            return $this->hit($this->deviceKey, self::PER_MINUTE, 60);
        }

        return $this->hit($this->pairKey(), self::PER_MINUTE, 60)
            ?? $this->hit($this->ipKey(), self::IP_MAX, self::WINDOW)
            ?? $this->accountDelay();
    }

    public function succeeded(): void
    {
        if ($this->deviceKey) {
            $this->clear($this->deviceKey);
        } else {
            $this->clear($this->pairKey());
            $this->clear($this->accountKey());
            Cache::decrement($this->ipKey());
        }

        $this->rememberDevice();
    }

    private function hit(string $key, int $max, int $decay): ?int
    {
        if ($this->increment($key, $decay) <= $max) {
            return null;
        }

        return max(1, (int) Cache::get("{$key}:until") - now()->timestamp);
    }

    // Tidak memakai RateLimiter::hit(): pada request paralel pertama ia bisa menulis ulang
    // hitungan menjadi 1, sehingga batasnya terlampaui. add + increment di sini atomik.
    private function increment(string $key, int $decay): int
    {
        for ($try = 0; $try < 3; $try++) {
            if (Cache::add($key, 0, $decay)) {
                Cache::put("{$key}:until", now()->addSeconds($decay)->timestamp, $decay);
            }

            $hits = Cache::increment($key);

            // false bila kunci kedaluwarsa tepat di antara add dan increment
            if ($hits !== false) {
                return (int) $hits;
            }
        }

        return PHP_INT_MAX;
    }

    private function clear(string $key): void
    {
        Cache::forget($key);
        Cache::forget("{$key}:until");
    }

    private function accountDelay(): ?int
    {
        $over = $this->increment($this->accountKey(), self::WINDOW) - self::ACCOUNT_FREE;

        if ($over <= 0) {
            return null;
        }

        $slot = 'login-slot:' . $this->account;
        $wait = min(self::ACCOUNT_MAX_WAIT, 2 ** min($over, 5));

        // Cache::add atomik: hanya satu percobaan yang lolos per jeda
        if (Cache::add($slot, now()->addSeconds($wait)->timestamp, $wait)) {
            return null;
        }

        return max(1, (int) Cache::get($slot) - now()->timestamp);
    }

    private function rememberDevice(): void
    {
        $device = $this->device();

        // Simpan beberapa akun, karena komputer toko bisa dipakai bergantian
        $users = array_diff($device['users'], [$this->user->id]);
        $users = array_slice([$this->user->id, ...$users], 0, 10);

        Cookie::queue(Cookie::make(
            self::COOKIE,
            json_encode(['token' => $device['token'], 'users' => $users]),
            self::COOKIE_MINUTES,
            httpOnly: true,
        ));
    }

    // Cookie dienkripsi Laravel, jadi isinya tidak bisa dibuat atau diubah dari luar
    private function device(): array
    {
        $cookie = $this->request->cookie(self::COOKIE);
        $data   = is_string($cookie) ? json_decode($cookie, true) : null;

        return [
            'token' => is_string($data['token'] ?? null) ? $data['token'] : Str::random(40),
            'users' => is_array($data['users'] ?? null) ? $data['users'] : [],
        ];
    }

    private function pairKey(): string
    {
        return 'login-attempt:' . $this->account . '|' . $this->request->ip();
    }

    private function accountKey(): string
    {
        return 'login-account:' . $this->account;
    }

    private function ipKey(): string
    {
        return 'login-ip:' . $this->request->ip();
    }
}
