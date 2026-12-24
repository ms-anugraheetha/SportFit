<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Faked request headers must not change email links or get past the login limit. */
class RequestSpoofingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        URL::forceRootUrl(null);
        URL::forceScheme(null);

        parent::tearDown();
    }

    public function test_reset_link_uses_the_shop_address_when_the_host_is_faked(): void
    {
        $this->bootAsProduction();

        $this->assertSame('https://shop.example', $this->resetLinkOrigin('https://evil.example/en/forgot-password'));
    }

    public function test_reset_link_uses_the_shop_address_when_the_forwarded_host_is_faked(): void
    {
        $this->bootAsProduction();

        $this->assertSame('https://shop.example',
            $this->resetLinkOrigin('https://shop.example/en/forgot-password', ['X-Forwarded-Host' => 'evil.example']));
    }

    public function test_changing_the_forwarded_ip_does_not_get_past_the_login_limit(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 6; $i++) {
            $response = $this->withHeaders(['X-Forwarded-For' => "203.0.113.{$i}"])
                ->post('/en/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));

        // Even the right password is refused while the limit is on.
        $this->withHeaders(['X-Forwarded-For' => '203.0.113.99'])
            ->post('/en/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();
    }

    private function bootAsProduction(): void
    {
        config(['app.url' => 'https://shop.example']);
        $this->app->detectEnvironment(fn () => 'production');
        (new AppServiceProvider($this->app))->boot();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
    }

    private function resetLinkOrigin(string $url, array $headers = []): ?string
    {
        $user = User::factory()->create();
        $this->withHeaders($headers)->post($url, ['email' => $user->email])->assertSessionHasNoErrors();

        $html = $this->app['mailer']->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getHtmlBody();
        preg_match('#(https?://[^/"\s]+)/en/reset-password/#', $html, $match);

        return $match[1] ?? null;
    }
}
