<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

/**
 * Second login step for staff: a 6-digit code from an authenticator app, after the password.
 *
 * Backup codes (10 digits, each works once) replace the app when a phone is lost. Without those either, an Owner
 * resets it in Admin > Staff, or `php artisan sportfit:reset-two-factor` does it on the server.
 */
class TwoFactorService
{
    public const BACKUP_CODES = 8;

    private const PASSED = 'two_factor.passed';

    private const PENDING = 'two_factor.pending';

    private const MAX_WRONG = 5;

    private const WAIT_MINUTES = 15;

    /** Codes from the previous and next 30 seconds also work, for phones whose clock is a little off. */
    private const WINDOW = 1;

    public function __construct(private Google2FA $totp) {}

    /** Every staff account, always, on staging and live. A developer can switch it off on their own computer. */
    public function required(User $user): bool
    {
        return $user->role !== null && (app()->isProduction() || config('sportfit.staff_two_factor'));
    }

    /** Whether this browser session has done the step. A reset makes every earlier session ask again. */
    public function passed(User $user): bool
    {
        return $user->hasTwoFactor() && hash_equals($this->marker($user), (string) session(self::PASSED));
    }

    /** The key for an app that is not connected yet. It stays in this session: nobody else can have seen it. */
    public function pendingSecret(): string
    {
        if (! session()->has(self::PENDING)) {
            session([self::PENDING => Crypt::encryptString($this->totp->generateSecretKey(32))]);
        }

        return Crypt::decryptString(session(self::PENDING));
    }

    public function appLink(User $user, #[\SensitiveParameter] string $secret): string
    {
        // The address tells the staging and live entries apart in the app.
        $name = config('app.name').' '.parse_url((string) config('app.url'), PHP_URL_HOST);

        return $this->totp->getQRCodeUrl($name, $user->email, $secret);
    }

    /** The QR code as an <svg> element. */
    public function qrCode(#[\SensitiveParameter] string $link): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(216, 1), new SvgImageBackEnd)))->writeString($link);

        return trim(substr($svg, strpos($svg, '<svg')));
    }

    /**
     * Connects the app once it shows the right code.
     *
     * @return list<string> the backup codes, readable only now
     *
     * @throws ValidationException
     */
    public function enable(User $user, #[\SensitiveParameter] string $code): array
    {
        $secret = $this->pendingSecret();
        $step = $this->totp->verifyKeyNewer($secret, $this->digits($code), 0, self::WINDOW);
        if ($step === false) {
            $this->refuse('That code is not right. Check that you scanned this QR code, and type the newest code.');
        }

        $codes = $this->newCodes();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_backup_codes' => array_map($this->hash(...), $codes),
            'two_factor_enabled_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();

        session()->forget(self::PENDING);
        $this->markPassed($user);

        return $codes;
    }

    /**
     * The step at login.
     *
     * @throws ValidationException
     */
    public function pass(User $user, #[\SensitiveParameter] string $code): void
    {
        $this->check($user, $code);
        $this->markPassed($user);
    }

    /**
     * Accepts an app code or a backup code, each only once.
     *
     * @throws ValidationException
     */
    public function check(User $user, #[\SensitiveParameter] string $code): void
    {
        // Counted per person, not per connection, and before the check, so many guesses at once cannot slip past.
        // Only someone who knows the password gets here, so strangers cannot use the tries up.
        $key = 'two-factor:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_WRONG)
            || RateLimiter::hit($key, self::WAIT_MINUTES * 60) > self::MAX_WRONG) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            $this->refuse("Too many wrong codes. Please try again in {$minutes} ".($minutes === 1 ? 'minute.' : 'minutes.'));
        }

        if (! $this->useCode($user, $this->digits($code))) {
            $this->refuse('That code is not right or was already used. Wait for a new one and try again.');
        }

        RateLimiter::clear($key);
    }

    /** @return list<string> the new backup codes. The old ones stop working. */
    public function replaceBackupCodes(User $user): array
    {
        $codes = $this->newCodes();
        $user->forceFill(['two_factor_backup_codes' => array_map($this->hash(...), $codes)])->save();

        return $codes;
    }

    /** They connect an app again at their next page. Works even if the saved key can no longer be read. */
    public function reset(User $user): void
    {
        User::whereKey($user->id)->toBase()->update([
            'two_factor_secret' => null,
            'two_factor_backup_codes' => null,
            'two_factor_enabled_at' => null,
            'two_factor_last_step' => null,
        ]);
        $user->refresh();
        RateLimiter::clear('two-factor:'.$user->id);
    }

    private function useCode(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code) {
            // Locked: the same code sent twice at the same moment works once.
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $locked?->hasTwoFactor()) {
                return false;
            }

            if (strlen($code) === 6) {
                $step = $this->totp->verifyKeyNewer($locked->two_factor_secret, $code, (int) $locked->two_factor_last_step, self::WINDOW);

                return $step !== false && $locked->forceFill(['two_factor_last_step' => $step])->save();
            }

            $left = array_values(array_diff($locked->two_factor_backup_codes ?? [], [$this->hash($code)]));

            return count($left) < count($locked->two_factor_backup_codes ?? [])
                && $locked->forceFill(['two_factor_backup_codes' => $left])->save();
        });
    }

    private function markPassed(User $user): void
    {
        session()->regenerate();
        session([self::PASSED => $this->marker($user)]);
    }

    private function marker(User $user): string
    {
        return $this->hash($user->id.'|'.$user->two_factor_secret);
    }

    /** @return list<string> */
    private function newCodes(): array
    {
        return array_map(
            fn () => sprintf('%05d %05d', random_int(0, 99999), random_int(0, 99999)),
            range(1, self::BACKUP_CODES),
        );
    }

    private function digits(string $code): string
    {
        return (string) preg_replace('/\D/', '', $code);
    }

    /** Keyed, so a copy of the database alone is not enough to work out the codes. */
    private function hash(string $value): string
    {
        return hash_hmac('sha256', str_replace(' ', '', $value), (string) config('app.key'));
    }

    /** @throws ValidationException */
    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['code' => $message]);
    }
}
