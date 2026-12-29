<?php

namespace App\Support;

use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the browser what a page of this site may load and run. If someone ever manages to put their own code into a
 * page, the browser refuses it: scripts run only from our own files, never from inside a page or from another site.
 *
 * When something new is connected (a payment form inside our page, analytics, a chat or map), its address must be
 * added here, or the browser blocks it and says so in its console.
 */
class ContentSecurityPolicy
{
    private const FONTS = 'https://fonts.bunny.net';

    public static function applies(Response $response): bool
    {
        // `npm run dev` serves scripts from another port, and Laravel's error details page has scripts inside it.
        // Both exist only on a developer's computer.
        return config('sportfit.csp.enabled')
            && ! Vite::isRunningHot()
            && ! (config('app.debug') && $response->isServerError());
    }

    public static function header(): string
    {
        $self = self::sources("'self'", self::origin((string) config('app.url')));
        // Read from the settings, not from Storage: this runs on every response and must never fail.
        $disk = (array) config('filesystems.disks.'.config('sportfit.images.disk'));
        $photos = self::origin((string) (($disk['url'] ?? null) ?: ($disk['endpoint'] ?? null)));

        $rules = [
            'default-src' => $self,
            'script-src' => $self,
            // Styles inside the page are allowed: widths of bars, colours of charts. They cannot run code.
            'style-src' => self::sources($self, "'unsafe-inline'", self::FONTS),
            'font-src' => self::sources($self, self::FONTS),
            // data: small built-in images. blob: previews of photos that staff are about to upload.
            'img-src' => self::sources($self, $photos, 'data:', 'blob:'),
            'media-src' => self::sources($self, $photos),
            'object-src' => "'none'",
            'base-uri' => "'self'",
            'frame-ancestors' => "'self'",
            'form-action' => self::sources($self, self::paymentPages()),
        ];

        return implode('; ', array_map(fn ($name, $value) => "{$name} {$value}", array_keys($rules), $rules));
    }

    /**
     * Checkout is a form that ends on the payment provider's page, and browsers apply `form-action` to that redirect
     * too. Until the provider's addresses are listed, any https page is allowed, so connecting one cannot break checkout.
     */
    private static function paymentPages(): ?string
    {
        return config('sportfit.payments.gateway') ? (config('sportfit.payments.page_hosts') ?: 'https:') : null;
    }

    private static function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    private static function sources(?string ...$sources): string
    {
        return implode(' ', array_unique(array_filter($sources)));
    }
}
