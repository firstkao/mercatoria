<?php

namespace App\Http\Requests\Auth;

use App\Models\AuthLog;
use App\Models\Spammer;
use App\Models\SpammerIp;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Maksimal percobaan gagal per pasangan email+IP sebelum pasangan itu dikunci (PRD 7.5 / 8.1).
     */
    public const MAX_IP_ATTEMPTS = 5;

    /**
     * Maksimal percobaan gagal per akun lintas IP. Dinaikkan jauh di atas batas per-IP
     * supaya orang lain tidak bisa mengunci akun pemiliknya (lockout DoS).
     */
    public const MAX_ACCOUNT_ATTEMPTS = 20;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Cek lockout & spammer, lalu coba autentikasi (PRD 7.5, 8.1, 10.3).
     */
    public function authenticate(): void
    {
        $email = Str::lower((string) $this->input('email'));
        $ip = $this->clientIp();

        $this->ensureIsNotLockedOut($email, $ip);

        if (Spammer::blocksIdentity($email, null)) {
            AuthLog::record(AuthLog::ACTION_LOGIN_FAILED, $email, null, 'identitas diblokir');

            // PRD 10.5: IP yang mencoba login dengan identitas ter-block ikut dicatat.
            if ($ip = get_real_ip($this)) {
                SpammerIp::recordAttempt($ip, (string) $this->userAgent(), $this->blockedSpammerId($email));
            }

            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak dapat digunakan untuk login.',
            ]);
        }

        if (! auth()->attempt([
            'email' => $email,
            'password' => (string) $this->input('password'),
        ], $this->boolean('remember'))) {
            RateLimiter::hit(self::ipKey($email, $ip), $this->lockoutSeconds());
            RateLimiter::hit(self::accountKey($email), $this->lockoutSeconds());

            AuthLog::record(AuthLog::ACTION_LOGIN_FAILED, $email, null, 'kredensial salah');

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        self::clearLockout($email, $ip);
    }

    private function ensureIsNotLockedOut(string $email, string $ip): void
    {
        $ipKey = self::ipKey($email, $ip);
        $accountKey = self::accountKey($email);

        $lockedKey = RateLimiter::tooManyAttempts($ipKey, self::MAX_IP_ATTEMPTS)
            ? $ipKey
            : (RateLimiter::tooManyAttempts($accountKey, self::MAX_ACCOUNT_ATTEMPTS) ? $accountKey : null);

        if ($lockedKey === null) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($lockedKey);

        AuthLog::record(AuthLog::ACTION_LOGIN_FAILED, $this->input('email'), null, 'akun terkunci');

        throw ValidationException::withMessages([
            'email' => 'Terlalu banyak percobaan gagal. Akun terkunci selama '.(int) setting('login_lockout_minutes', 15).' menit ('.$seconds.' detik lagi).',
        ]);
    }

    /**
     * Hapus hitungan gagal. Tanpa $ip hanya counter akun yang dihapus — dipakai
     * reset password, sementara IP yang brute-force tetap terkunci.
     */
    public static function clearLockout(string $email, ?string $ip = null): void
    {
        $email = Str::lower($email);

        RateLimiter::clear(self::accountKey($email));

        if ($ip !== null && $ip !== '') {
            RateLimiter::clear(self::ipKey($email, $ip));
        }
    }

    /**
     * Baris spammers yang memblokir email ini, untuk penautan IP (P1 #17).
     */
    private function blockedSpammerId(string $email): ?int
    {
        return Spammer::query()
            ->where('status', Spammer::STATUS_BLOCKED)
            ->where('email', $email)
            ->value('id');
    }

    private static function ipKey(string $email, string $ip): string
    {
        return 'login-ip:'.$email.'|'.$ip;
    }

    private static function accountKey(string $email): string
    {
        return 'login-acct:'.$email;
    }

    private function clientIp(): string
    {
        return (string) (get_real_ip($this) ?? $this->ip());
    }

    private function lockoutSeconds(): int
    {
        return (int) setting('login_lockout_minutes', 15) * 60;
    }
}
