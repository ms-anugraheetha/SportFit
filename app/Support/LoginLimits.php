<?php

namespace App\Support;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Limits on wrong passwords at login (numbers in config/sportfit.php, `login_limits`). Three counts:
 *
 * - pair: one email from one connection. The everyday limit.
 * - connection: one connection trying many accounts. High, because Kuwaiti mobile networks put many customers
 *   behind one shared IP address.
 * - account: one email tried from many connections. Anyone can use this count up for someone else's email, so a
 *   browser that logged in to the account before (a cookie) has its own count and is never locked out by a stranger.
 *
 * Emails without an account are counted the same way, so the answer never reveals who has one.
 */
class LoginLimits
{
    private const COOKIE = 'known_browser';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    /** Accounts remembered per browser, newest first. */
    private const COOKIE_ACCOUNTS = 5;

    private function __construct(private Request $request, private string $account) {}

    public static function for(Request $request): self
    {
        return new self($request, self::accountKey((string) $request->input('email')));
    }

    /**
     * Counts the attempt before the password is checked, so many requests at the same moment cannot slip past.
     *
     * @throws ValidationException
     */
    public function startAttempt(): void
    {
        $keys = $this->keys();

        foreach ($keys as $name => $key) {
            if (RateLimiter::tooManyAttempts($key, $this->max($name))) {
                $this->refuse($key);
            }
        }

        foreach ($keys as $name => $key) {
            if (RateLimiter::hit($key, config("sportfit.login_limits.{$name}.minutes") * 60) > $this->max($name)) {
                $this->refuse($key);
            }
        }
    }

    /** Only wrong passwords count: take this attempt back, and remember the browser. */
    public function succeeded(): void
    {
        $keys = $this->keys();

        RateLimiter::clear($keys['pair']);
        RateLimiter::decrement($keys['connection']);
        RateLimiter::decrement($keys['account']);

        $known = [$this->account => $this->browserId() ?? Str::random(40)] + $this->knownAccounts();
        Cookie::queue(self::COOKIE, json_encode(array_slice($known, 0, self::COOKIE_ACCOUNTS, true)), self::COOKIE_MINUTES);
    }

    /** A reset link proves who they are, so the new password works at once, even during an attack on the account. */
    public static function clearAccount(string $email): void
    {
        RateLimiter::clear('login:account:'.self::accountKey($email));
    }

    /** @return array{pair: string, connection: string, account: string} */
    private function keys(): array
    {
        $browser = $this->browserId();

        return [
            'pair' => 'login:pair:'.$this->account.'|'.$this->request->ip(),
            'connection' => 'login:connection:'.$this->request->ip(),
            'account' => $browser ? 'login:browser:'.$browser : 'login:account:'.$this->account,
        ];
    }

    private function max(string $name): int
    {
        return config("sportfit.login_limits.{$name}.attempts");
    }

    /** This browser's own id for the account, when it has logged in to it before. The cookie is encrypted. */
    private function browserId(): ?string
    {
        return $this->knownAccounts()[$this->account] ?? null;
    }

    /** @return array<string, string> account key => browser id */
    private function knownAccounts(): array
    {
        $value = $this->request->cookie(self::COOKIE);
        $known = is_string($value) ? json_decode($value, true) : null;

        return is_array($known) ? array_filter($known, is_string(...)) : [];
    }

    private static function accountKey(string $email): string
    {
        return hash('sha256', Str::transliterate(Str::lower(trim($email))));
    }

    /** @throws ValidationException */
    private function refuse(string $key): never
    {
        event(new Lockout($this->request));

        $seconds = max(1, RateLimiter::availableIn($key));

        throw ValidationException::withMessages([
            'email' => $seconds > 60
                ? __('Too many login attempts. Please try again in :minutes minutes.', ['minutes' => (int) ceil($seconds / 60)])
                : trans('auth.throttle', ['seconds' => $seconds, 'minutes' => 1]),
        ]);
    }
}
