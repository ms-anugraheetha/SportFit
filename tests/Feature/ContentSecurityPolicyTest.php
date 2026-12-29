<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Admin\AdminTestCase;

class ContentSecurityPolicyTest extends AdminTestCase
{
    /** @return array<string, string> rule name => sources */
    private function policy(string $path = '/en'): array
    {
        $header = (string) $this->get($path)->headers->get('Content-Security-Policy');

        return collect(explode('; ', $header))->mapWithKeys(fn ($rule) => [strtok($rule, ' ') => strtok('')])->all();
    }

    public function test_only_our_own_script_files_may_run(): void
    {
        config(['app.url' => 'https://shop.example']);
        foreach (['/en', '/ar/login', '/admin', '/en/no-such-page'] as $path) {
            $rules = $this->policy($path);
            $this->assertSame("'self' https://shop.example", $rules['script-src'], $path);
            $this->assertSame("'none'", $rules['object-src']);
            $this->assertSame("'self'", $rules['base-uri']);
            $this->assertSame("'self'", $rules['frame-ancestors']);
        }
    }

    public function test_photos_and_videos_may_come_from_the_image_storage(): void
    {
        config(['filesystems.disks.photos' => ['driver' => 'local', 'root' => storage_path('x'), 'url' => 'https://images.example/files'], 'sportfit.images.disk' => 'photos']);

        $rules = $this->policy();
        $this->assertStringContainsString(' https://images.example ', $rules['img-src'].' ');
        $this->assertStringContainsString(' https://images.example ', $rules['media-src'].' ');
        $this->assertStringNotContainsString('images.example', $rules['script-src']);
    }

    public function test_checkout_may_continue_to_the_payment_page_only_when_a_provider_is_connected(): void
    {
        $this->assertStringNotContainsString('https:', str_replace((string) config('app.url'), '', $this->policy()['form-action']));

        config(['sportfit.payments.gateway' => 'fake']);
        $this->assertStringEndsWith(' https:', $this->policy()['form-action']);

        config(['sportfit.payments.page_hosts' => 'https://pay.example']);
        $this->assertStringEndsWith(' https://pay.example', $this->policy()['form-action']);
    }

    public function test_it_steps_aside_for_error_details_on_a_developers_computer(): void
    {
        Route::get('/boom', fn () => throw new \RuntimeException('boom'));

        config(['app.debug' => true]);
        $this->get('/boom')->assertStatus(500)->assertHeaderMissing('Content-Security-Policy');
        config(['app.debug' => false]);
        $this->get('/boom')->assertStatus(500)->assertHeader('Content-Security-Policy');
    }

    /** The browser would refuse these without any visible error, so a button would simply do nothing. */
    public function test_no_page_has_code_inside_it(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $name = $file->getRelativePathname();
            // Leftovers of the Breeze starter kit that no page uses.
            if (in_array($name, ['layouts/navigation.blade.php'], true)) {
                continue;
            }
            $view = preg_replace('/\{\{--.*?--\}\}/s', '', $file->getContents());

            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=\s*["\']/i', $view, "{$name}: use a listener in app.js, or data-confirm");
            $this->assertDoesNotMatchRegularExpression('/javascript:/i', $view, $name);
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*application\/ld\+json)/i', $view, "{$name}: put scripts in resources/js");
            $this->assertStringNotContainsString('@js(', $view, "{$name}: pass data in a data- attribute, see the top of app.js");
            preg_match_all('/\s(?:x-(?:data|init|show|text|bind|on|model|effect|if)[\w:.-]*|@[a-z][\w:.-]*|:[a-z][\w-]*)="([^"]*)"/', $view, $found);
            foreach ($found[1] as $expression) {
                $expression = preg_replace('/\{\{.*?\}\}/s', '', $expression);
                $this->assertDoesNotMatchRegularExpression('/\b(window|document|Math|JSON|setTimeout)\b\s*[.(]|\)\s*=>\s*\{|`/', $expression, "{$name}: move this to a component in app.js");
            }
        }
    }
}
