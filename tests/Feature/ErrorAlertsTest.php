<?php

namespace Tests\Feature;

use App\Jobs\Heartbeat;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\Serializer\PayloadSerializer;
use Sentry\State\HubInterface;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;

/** What would be sent to Sentry, captured just before it leaves. Nothing goes over the network. */
class ErrorAlertsTest extends OrderTestCase
{
    /** @var array<int, Event> */
    private array $sent = [];

    protected function setUp(): void
    {
        $_SERVER['SENTRY_LARAVEL_DSN'] = $_ENV['SENTRY_LARAVEL_DSN'] = 'https://key@sentry.invalid/1';
        parent::setUp();

        $transport = new class($this->sent) implements TransportInterface
        {
            public function __construct(private array &$sent) {}

            public function send(Event $event): Result
            {
                $this->sent[] = $event;

                return new Result(ResultStatus::success(), $event);
            }

            public function close(?int $timeout = null): Result
            {
                return new Result(ResultStatus::success());
            }
        };
        $this->app->extend(ClientBuilder::class, fn (ClientBuilder $builder) => $builder->setTransport($transport));
        $this->app->forgetInstance(HubInterface::class);
        $this->app->make(HubInterface::class);
        config(['app.debug' => false]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $_SERVER['SENTRY_LARAVEL_DSN'] = $_ENV['SENTRY_LARAVEL_DSN'] = '';
    }

    /** Exactly the text that would be sent, minus the lines of code around each step (this test's own code names the customer). */
    private function payload(int $index = 0): string
    {
        foreach ($this->sent[$index]->getExceptions() as $exception) {
            foreach ($exception->getStacktrace()?->getFrames() ?? [] as $frame) {
                $frame->setPreContext([]);
                $frame->setContextLine(null);
                $frame->setPostContext([]);
            }
        }
        $options = $this->app->make(HubInterface::class)->getClient()->getOptions();

        return (new PayloadSerializer($options))->serialize($this->sent[$index]);
    }

    public function test_a_crash_at_checkout_is_sent_without_any_customer_details(): void
    {
        // The order fails to save: the database error quotes the customer's whole row.
        DB::statement('CREATE TRIGGER break_orders BEFORE INSERT ON orders BEGIN SELECT RAISE(ABORT, "broken"); END');
        try {
            $this->placeOrder('buyer@example.com');
        } catch (\Throwable) {
            // the helper expects an order
        }

        $this->assertCount(1, $this->sent);
        $payload = $this->payload();
        $this->assertStringContainsString('insert into', $payload);
        foreach (['Fatima', 'buyer', '55512345', 'Street 12', 'House 7', 'cart_token'] as $detail) {
            $this->assertStringNotContainsString($detail, $payload, 'Leaked: '.$detail);
        }
    }

    public function test_private_link_codes_query_strings_and_addresses_are_hidden(): void
    {
        $code = str_repeat('aB3x', 10);
        Route::get('/en/order-test/{token}', fn () => throw new RuntimeException("Mail to buyer@example.com (+965 5551 2345) failed for {$code}"));

        $this->withHeaders(['Referer' => 'https://shop.test/en/order/'.$code, 'X-Forwarded-For' => '203.0.113.9'])
            ->get("/en/order-test/{$code}?email=buyer@example.com")->assertStatus(500);

        $payload = $this->payload();
        $this->assertStringContainsString('failed for [hidden]', $payload);
        foreach ([$code, 'buyer', '5551', '203.0.113.9', '127.0.0.1'] as $detail) {
            $this->assertStringNotContainsString($detail, $payload, 'Leaked: '.$detail);
        }
    }

    public function test_ordinary_mistakes_send_nothing(): void
    {
        $this->get('/en/nothing-here')->assertNotFound();
        $this->post('/en/contact', [])->assertSessionHasErrors();
        $this->post('/en/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertSessionHasErrors();
        $this->get('/admin')->assertRedirect();

        $this->assertCount(0, $this->sent);
    }

    public function test_the_same_error_stops_after_twenty_an_hour(): void
    {
        Route::get('/en/broken', fn () => throw new RuntimeException('broken'));
        for ($i = 0; $i < 25; $i++) {
            $this->get('/en/broken');
        }

        $this->assertCount(20, $this->sent);
    }

    public function test_a_background_job_is_reported_only_when_it_gives_up(): void
    {
        config(['queue.default' => 'database']);
        dispatch(new AlwaysFails);

        $work = fn () => Artisan::call('queue:work', ['--once' => true, '--tries' => 3, '--backoff' => 0, '--sleep' => 0]);
        $work();
        $work();
        $this->assertCount(0, $this->sent);

        $work();
        $this->assertCount(1, $this->sent);
        $this->assertStringContainsString('mail server said no', $this->payload());
    }

    public function test_heartbeat_signals_that_background_work_is_running(): void
    {
        (new Heartbeat)->handle();

        $checkIn = $this->sent[0]->getCheckIn();
        $this->assertSame('background-work', $checkIn->getMonitorSlug());
        $this->assertSame('ok', (string) $checkIn->getStatus());
    }

    public function test_heartbeat_is_scheduled_only_while_alerts_are_on(): void
    {
        $task = collect($this->app->make(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->description, 'Heartbeat'));

        $this->assertSame('*/5 * * * *', $task->expression);
        $this->assertTrue($task->filtersPass($this->app));
        config(['sentry.dsn' => null]);
        $this->assertFalse($task->filtersPass($this->app));
    }
}

class AlwaysFails implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        throw new RuntimeException('mail server said no');
    }
}
