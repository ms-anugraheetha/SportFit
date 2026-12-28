<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\Dashboard\ActionCenter;
use App\Services\Dashboard\CustomerReport;
use App\Services\Dashboard\InventoryReport;
use App\Services\Dashboard\SalesReport;
use App\Support\Dashboard\DateRange;
use Carbon\CarbonImmutable;

class DashboardTest extends AdminTestCase
{
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sportfit.display_timezone' => 'Asia/Kuwait', 'sportfit.week_starts_on' => 0, 'sportfit.stale_order_hours' => 24]);
        // Tuesday 15 Dec 2026, 12:00 in Kuwait (09:00 UTC). The week starts on Sunday 13 Dec.
        $this->travelTo(CarbonImmutable::parse('2026-12-15 12:00', 'Asia/Kuwait'));
    }

    /** Create an order directly. $when is a Kuwait local time string. */
    private function order(string $status, int $total, string $when = '2026-12-15 10:00', array $items = [], string $email = 'a@example.com'): Order
    {
        $this->seq++;
        $order = new Order([
            'order_number' => 'SF-T'.$this->seq, 'email' => $email, 'access_token' => str_pad((string) $this->seq, 40, 'x'),
            'subtotal_minor' => $total, 'total_minor' => $total, 'shipping_full_name' => 'Buyer '.$this->seq,
        ]);
        $order->order_status = \App\Enums\OrderStatus::from($status);
        $order->created_at = CarbonImmutable::parse($when, 'Asia/Kuwait')->utc();
        $order->updated_at = $order->created_at;
        $order->save();

        foreach ($items as [$product, $qty, $line]) {
            $order->items()->create([
                'product_id' => $product->id, 'product_variant_id' => $this->variant($product, ['sku' => 'V'.$this->seq.$product->id])->id,
                'product_name' => $product->name, 'unit_price_minor' => intdiv($line, $qty), 'quantity' => $qty, 'total_price_minor' => $line,
            ]);
        }

        return $order;
    }

    private function sales(): SalesReport { return app(SalesReport::class); }

    public function test_revenue_counts_only_sales_statuses_and_includes_delivery(): void
    {
        $this->order('confirmed', 10000);
        $this->order('processing', 5000);
        $this->order('shipped', 2500);
        $this->order('delivered', 1000);
        $this->order('cancelled', 99999);
        $this->order('pending_payment', 88888);

        $totals = $this->sales()->totals(DateRange::toDate('today'));

        $this->assertSame(18500, $totals['revenue']);
        $this->assertSame(4, $totals['orders']);
        $this->assertSame(4625, $totals['aov']);
    }

    public function test_day_boundaries_follow_the_shop_timezone_not_utc(): void
    {
        // "Now" is 12:00 on 15 Dec in Kuwait.
        // 00:30 on 15 Dec in Kuwait is 21:30 UTC on 14 Dec: still "today" for the shop.
        $this->order('confirmed', 1000, '2026-12-15 00:30');
        // 00:10 on 14 Dec in Kuwait is 21:10 UTC on 13 Dec: yesterday, inside the same elapsed hours.
        $this->order('confirmed', 4000, '2026-12-14 00:10');
        // 23:30 on 14 Dec in Kuwait: yesterday, but later than the elapsed time of the day so far.
        $this->order('confirmed', 7000, '2026-12-14 23:30');

        $range = DateRange::toDate('today');
        $this->assertSame(1000, $this->sales()->totals($range)['revenue']);
        $this->assertSame(4000, $this->sales()->totals($range, true)['revenue']);
    }

    public function test_week_starts_on_sunday_and_month_starts_on_the_first(): void
    {
        $this->order('confirmed', 100, '2026-12-12 10:00'); // Saturday: last week
        $this->order('confirmed', 200, '2026-12-13 08:00'); // Sunday: this week
        $this->order('confirmed', 400, '2026-11-30 10:00'); // last month

        $this->assertSame(200, $this->sales()->totals(DateRange::toDate('week'))['revenue']);
        $this->assertSame(300, $this->sales()->totals(DateRange::toDate('month'))['revenue']);
    }

    public function test_comparison_uses_the_same_elapsed_time_of_the_previous_period(): void
    {
        $this->order('confirmed', 3000, '2026-12-15 09:00');
        $this->order('confirmed', 1000, '2026-12-14 09:00');   // yesterday, before 12:00: counts
        $this->order('confirmed', 9000, '2026-12-14 18:00');   // yesterday afternoon: not yet "elapsed"

        $c = $this->sales()->compare(DateRange::toDate('today'));

        $this->assertSame(3000, $c['now']['revenue']);
        $this->assertSame(1000, $c['before']['revenue']);
        $this->assertSame(200.0, $c['revenue_change']);
    }

    public function test_change_is_null_without_an_earlier_figure_and_aov_is_null_without_orders(): void
    {
        $this->assertNull(SalesReport::change(500, 0));

        $totals = $this->sales()->totals(DateRange::toDate('today'));
        $this->assertSame(['revenue' => 0, 'orders' => 0, 'aov' => null], $totals);
    }

    public function test_trend_is_zero_filled_and_grouped_by_local_day(): void
    {
        $this->order('confirmed', 1000, '2026-12-15 00:30');
        $this->order('confirmed', 500, '2026-12-15 10:00');
        $this->order('confirmed', 700, '2026-12-10 10:00');
        $this->order('cancelled', 5000, '2026-12-10 11:00');

        $trend = $this->sales()->trend(DateRange::forPeriod('7d'));

        $this->assertCount(7, $trend);
        $this->assertSame(1500, $trend['2026-12-15']['revenue']);
        $this->assertSame(2, $trend['2026-12-15']['orders']);
        $this->assertSame(700, $trend['2026-12-10']['revenue']);
        $this->assertSame(0, $trend['2026-12-12']['revenue']);
    }

    public function test_hourly_and_monthly_buckets(): void
    {
        $this->order('confirmed', 100, '2026-12-15 10:15');
        $this->order('confirmed', 300, '2026-10-05 10:00');

        $hourly = $this->sales()->trend(DateRange::forPeriod('today'));
        $this->assertSame(100, $hourly['2026-12-15 10']['revenue']);
        $this->assertCount(13, $hourly);   // 00:00 to 12:00

        $monthly = $this->sales()->trend(DateRange::forPeriod('12m'));
        $this->assertCount(12, $monthly);
        $this->assertSame(300, $monthly['2026-10']['revenue']);
        $this->assertArrayHasKey('2026-12', $monthly);
    }

    public function test_status_mix_includes_every_status_even_cancelled_and_unpaid(): void
    {
        $this->order('confirmed', 100);
        $this->order('cancelled', 100);
        $this->order('pending_payment', 100);

        $mix = $this->sales()->statusMix(DateRange::forPeriod('7d'));

        $this->assertSame(1, $mix['confirmed']);
        $this->assertSame(1, $mix['cancelled']);
        $this->assertSame(1, $mix['pending_payment']);
        $this->assertSame(0, $mix['delivered']);
        $this->assertCount(6, $mix);
    }

    public function test_category_sales_best_sellers_and_unsold_products(): void
    {
        $cardio = $this->category('Cardio');
        $strength = $this->category('Strength');
        $bike = $this->product('Bike', $cardio);
        $bench = $this->product('Bench', $strength);
        $idle = $this->product('Idle', $strength);
        Product::query()->update(['created_at' => '2026-01-01 00:00:00']);

        $this->order('confirmed', 11500, items: [[$bike, 1, 10000]]);          // 1500 delivery
        $this->order('delivered', 6000, items: [[$bench, 3, 6000]]);
        $this->order('cancelled', 9999, items: [[$idle, 1, 9999]]);            // cancelled: not a sale

        $range = DateRange::forPeriod('7d');
        $cats = $this->sales()->categorySales($range);
        $this->assertSame(['Cardio', 10000, 1], [$cats[0]['name'], $cats[0]['revenue'], $cats[0]['units']]);
        $this->assertSame('Strength', $cats[1]['name']);

        $best = app(InventoryReport::class)->bestSellers($range);
        $this->assertSame('Bench', $best[0]->name);
        $this->assertSame(3, $best[0]->units);

        $unsold = app(InventoryReport::class)->unsold($range);
        $this->assertSame(1, $unsold['count']);
        $this->assertSame('Idle', $unsold['products'][0]->name);
    }

    public function test_category_sales_roll_subcategories_up_and_can_show_subcategories_or_products(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = \App\Models\Category::create(['parent_id' => $cardio->id, 'name' => 'Treadmills', 'slug' => 'treadmills', 'status' => true]);
        $bikes = \App\Models\Category::create(['parent_id' => $cardio->id, 'name' => 'Bikes', 'slug' => 'bikes', 'status' => true]);
        $strength = $this->category('Strength');
        $pad = $this->product('Pad', $treadmills);
        $spin = $this->product('Spin', $bikes);
        $rope = $this->product('Rope', $cardio);
        $bench = $this->product('Bench', $strength);

        $this->order('confirmed', 0, items: [[$pad, 1, 5000]]);
        $this->order('confirmed', 0, items: [[$spin, 2, 3000]]);
        $this->order('confirmed', 0, items: [[$rope, 1, 1000]]);
        $this->order('confirmed', 0, items: [[$bench, 1, 4000]]);

        $range = DateRange::forPeriod('7d');

        $main = $this->sales()->categorySales($range);
        $this->assertSame([['Cardio', 9000, 4], ['Strength', 4000, 1]], array_map(fn ($r) => [$r['name'], $r['revenue'], $r['units']], $main));
        $this->assertSame($cardio->id, $main[0]['category_id']);

        $sub = collect($this->sales()->categorySales($range, 'sub'))->pluck('revenue', 'name')->all();
        $this->assertSame(['Cardio > Treadmills' => 5000, 'Strength' => 4000, 'Cardio > Bikes' => 3000, 'Cardio' => 1000], $sub);

        $products = collect($this->sales()->categorySales($range, 'product', $cardio->id))->pluck('revenue', 'name')->all();
        $this->assertSame(['Pad' => 5000, 'Spin' => 3000, 'Rope' => 1000], $products);
        $this->assertSame(['Spin'], collect($this->sales()->categorySales($range, 'product', $bikes->id))->pluck('name')->all());
        $this->assertCount(4, $this->sales()->categorySales($range, 'product'));

        $owner = $this->staff(\App\Enums\Role::Owner);
        $this->actingAs($owner)->get('/admin?period=7d')->assertOk()
            ->assertSee('Main categories')->assertSee('Subcategories')->assertSee('sales_by=product', false);
        $this->actingAs($owner)->get("/admin?period=7d&sales_by=product&sales_cat={$cardio->id}")->assertOk()
            ->assertSee('Products in Cardio')->assertSee('Pad')->assertSee('Show all products');
        $this->actingAs($owner)->get('/admin?period=7d&sales_by=nonsense')->assertOk()->assertSee('Sales by category')->assertDontSee('Show all products');
    }

    public function test_new_and_returning_buyers(): void
    {
        $this->order('delivered', 100, '2026-11-01 10:00', email: 'old@example.com');
        $this->order('confirmed', 100, '2026-12-14 10:00', email: 'OLD@example.com');   // returning, case-insensitive
        $this->order('confirmed', 100, '2026-12-14 11:00', email: 'fresh@example.com'); // new
        $this->order('cancelled', 100, '2026-12-14 12:00', email: 'ghost@example.com'); // not a buyer

        $s = app(CustomerReport::class)->summary(DateRange::forPeriod('7d'));

        $this->assertSame(2, $s['buyers']);
        $this->assertSame(1, $s['new']);
        $this->assertSame(1, $s['returning']);
        $this->assertSame(50.0, $s['repeat_rate']);
    }

    public function test_order_exceptions_are_found(): void
    {
        $paidCancelled = $this->order('cancelled', 100);
        Payment::create(['order_id' => $paidCancelled->id, 'payment_method' => 'online', 'amount_minor' => 100, 'status' => 'paid', 'paid_at' => now()]);

        $cash = $this->order('delivered', 100);
        Payment::create(['order_id' => $cash->id, 'payment_method' => 'cod', 'amount_minor' => 100, 'status' => 'pending']);

        $cashDone = $this->order('delivered', 100);
        Payment::create(['order_id' => $cashDone->id, 'payment_method' => 'cod', 'amount_minor' => 100, 'status' => 'paid', 'paid_at' => now()]);

        $this->order('confirmed', 100, '2026-12-13 10:00');   // stale: over 24h
        $this->order('confirmed', 100, '2026-12-15 10:00');   // fresh

        $ex = app(ActionCenter::class)->exceptions();

        $this->assertSame(1, $ex['paid_cancelled']['count']);
        $this->assertSame(1, $ex['cash_unrecorded']['count']);
        $this->assertSame(1, $ex['stale']['count']);

        $q = app(ActionCenter::class)->orderQueues();
        $this->assertSame(2, $q['to_process']);
    }

    public function test_collected_excludes_cancelled_orders_and_unpaid_payments(): void
    {
        $paid = $this->order('delivered', 500);
        Payment::create(['order_id' => $paid->id, 'payment_method' => 'cod', 'amount_minor' => 500, 'status' => 'paid', 'paid_at' => now()->subMinute()]);
        $cancelled = $this->order('cancelled', 900);
        Payment::create(['order_id' => $cancelled->id, 'payment_method' => 'online', 'amount_minor' => 900, 'status' => 'paid', 'paid_at' => now()->subMinute()]);
        $pending = $this->order('confirmed', 700);
        Payment::create(['order_id' => $pending->id, 'payment_method' => 'cod', 'amount_minor' => 700, 'status' => 'pending']);

        $this->assertSame(500, $this->sales()->collected(DateRange::toDate('month')));
    }

    public function test_invalid_period_falls_back_to_thirty_days(): void
    {
        $this->assertSame('30d', DateRange::forPeriod('nonsense')->key);
    }

    public function test_owner_dashboard_renders_with_no_data_in_every_period(): void
    {
        $owner = $this->staff(Role::Owner);

        foreach (['today', '7d', '30d', '12m', 'bad'] as $period) {
            $this->actingAs($owner)->get('/admin?period='.$period)
                ->assertOk()
                ->assertSee('Nothing to do right now.')
                ->assertSee('No orders in this period.')
                ->assertSee('No sales in this period.')
                ->assertSee('No orders yet.')
                ->assertDontSee('No earlier figure to compare');
        }
    }

    public function test_dashboard_shows_real_figures_and_links(): void
    {
        $this->order('confirmed', 12500);
        $this->order('processing', 2500);

        $this->actingAs($this->staff(Role::Owner))->get('/admin')
            ->assertOk()
            ->assertSee('KWD 15.000', false)
            ->assertSee(route('admin.orders.index', ['status' => 'confirmed']), false)
            ->assertSee('SF-T1')
            ->assertSee('Buyer 1');
    }

    public function test_money_blocks_are_owner_only(): void
    {
        $this->order('confirmed', 12500);

        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin')
            ->assertOk()
            ->assertSee('Orders received')
            ->assertSee('Latest orders')
            ->assertDontSee('Revenue')
            ->assertDontSee('Average order')
            ->assertDontSee('Sales by category')
            ->assertDontSee('Best sellers');

        $this->actingAs($this->staff(Role::ProductManager))->get('/admin')
            ->assertOk()
            ->assertSee('To do')
            ->assertSee('Best sellers')
            ->assertDontSee('Revenue')
            ->assertDontSee('New orders to process')
            ->assertDontSee('Sales by category')
            ->assertDontSee('Latest orders');
    }

    public function test_guests_and_customers_cannot_open_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_activity_feed_lists_recent_events_newest_first(): void
    {
        $order = $this->order('confirmed', 100, '2026-12-15 09:00');
        OrderStatusHistory::create(['order_id' => $order->id, 'status' => 'processing', 'created_at' => now()]);

        $feed = app(\App\Services\Dashboard\ActivityFeed::class)->recent();

        $this->assertStringContainsString('set to Processing', $feed[0]['text']);
        $this->assertStringContainsString('placed by', $feed[1]['text']);
    }

    public function test_dashboard_runs_a_bounded_number_of_queries(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->order('confirmed', 100 + $i, email: "b{$i}@example.com");
        }
        $owner = $this->staff(Role::Owner);

        \DB::enableQueryLog();
        $this->actingAs($owner)->get('/admin')->assertOk();
        $count = count(\DB::getQueryLog());

        $this->assertLessThan(80, $count, "Dashboard ran {$count} queries");
    }

    // ---- Chart data: grouping, donut, category, error state -----------------------------------------------------

    public function test_groupings_are_only_offered_where_they_make_sense(): void
    {
        $this->assertSame(['hour'], DateRange::forPeriod('today')->allowedGroups());
        $this->assertSame(['day'], DateRange::forPeriod('7d')->allowedGroups());
        $this->assertSame(['day', 'week', 'month'], DateRange::forPeriod('30d')->allowedGroups());

        $this->assertSame('hour', DateRange::forPeriod('today')->grouped('week')->bucket);
        $this->assertSame('day', DateRange::forPeriod('7d')->grouped('month')->bucket);
        $this->assertSame('day', DateRange::forPeriod('30d')->grouped('nonsense')->bucket);

        $weekly = DateRange::forPeriod('30d')->grouped('week');
        $this->assertSame('week', $weekly->bucket);
        $this->assertEquals(DateRange::forPeriod('30d')->from, $weekly->from, 'grouping must not move the window');
    }

    public function test_weekly_trend_buckets_start_on_the_configured_day_and_add_up_to_the_totals(): void
    {
        $this->order('confirmed', 1000, '2026-12-15 10:00'); // Tuesday
        $this->order('delivered', 2000, '2026-12-13 09:00'); // Sunday
        $this->order('shipped', 500, '2026-12-12 23:30');    // Saturday, late: still Saturday in Kuwait
        $this->order('processing', 4000, '2026-11-20 12:00'); // Friday
        $this->order('cancelled', 9999, '2026-12-14 12:00');  // never counted

        $range = DateRange::forPeriod('30d')->grouped('week');
        $weeks = $this->sales()->trend($range);

        $this->assertSame(['2026-11-15', '2026-11-22', '2026-11-29', '2026-12-06', '2026-12-13'], array_keys($weeks));
        $this->assertSame(4000, $weeks['2026-11-15']['revenue']);
        $this->assertSame(500, $weeks['2026-12-06']['revenue']);
        $this->assertSame(3000, $weeks['2026-12-13']['revenue']);
        $this->assertSame(2, $weeks['2026-12-13']['orders']);
        $this->assertSame(0, $weeks['2026-11-29']['revenue'], 'empty weeks are zero filled');
        $this->assertSame($this->sales()->totals($range)['revenue'], array_sum(array_column($weeks, 'revenue')));

        // Weeks starting on Monday: Sunday 13 Dec belongs to the week of Monday 7 Dec.
        config(['sportfit.week_starts_on' => 1]);
        $monday = $this->sales()->trend(DateRange::forPeriod('30d')->grouped('week'));
        $this->assertSame(1000, $monday['2026-12-14']['revenue']);
        $this->assertSame(2500, $monday['2026-12-07']['revenue']);
        $this->assertSame(4000, $monday['2026-11-16']['revenue']);
        $this->assertSame(7500, array_sum(array_column($monday, 'revenue')));
    }

    public function test_every_grouping_sums_to_the_same_revenue(): void
    {
        $this->order('confirmed', 1000, '2026-12-15 10:00');
        $this->order('delivered', 2000, '2026-12-01 09:00');
        $this->order('shipped', 4000, '2026-11-20 12:00');
        $this->order('pending_payment', 7777, '2026-12-02 12:00');

        foreach (['30d', '12m'] as $key) {
            $base = DateRange::forPeriod($key);
            $expected = $this->sales()->totals($base)['revenue'];
            $this->assertSame(7000, $expected);

            foreach ($base->allowedGroups() as $group) {
                $trend = $this->sales()->trend($base->grouped($group));
                $this->assertSame($expected, array_sum(array_column($trend, 'revenue')), "$key grouped by $group");
            }
        }

        $months = $this->sales()->trend(DateRange::forPeriod('30d')->grouped('month'));
        $this->assertSame(['2026-11' => 4000, '2026-12' => 3000], array_map(fn ($m) => $m['revenue'], $months));
    }

    public function test_dashboard_draws_every_block_from_real_data(): void
    {
        $category = $this->category('Cardio');
        $bike = $this->product('Spin bike', $category);
        $this->order('confirmed', 10000, '2026-12-15 10:00', [[$bike, 2, 9000]]);
        $this->order('delivered', 5000, '2026-12-14 10:00', [[$bike, 1, 4500]]);
        $this->order('cancelled', 3000, '2026-12-14 11:00');

        $this->actingAs($this->staff(Role::Owner))->get('/admin?period=30d')->assertOk()
            ->assertSee('KWD 15.000')      // revenue, the cancelled order left out
            ->assertSee('KWD 7.500')       // average order
            ->assertSee('Revenue in KWD, per day')
            ->assertSee('Spin bike')
            ->assertSee('Cardio')
            ->assertSee('KWD 13.500')      // best seller revenue
            ->assertSee('Cancelled');      // status in the latest orders
    }

    public function test_to_do_lists_only_what_is_waiting(): void
    {
        $this->order('confirmed', 100, '2026-12-13 10:00');   // over 24 hours old
        $this->order('confirmed', 100, '2026-12-15 10:00');
        $cancelled = $this->order('cancelled', 100);
        Payment::create(['order_id' => $cancelled->id, 'payment_method' => 'online', 'amount_minor' => 100, 'status' => 'paid', 'paid_at' => now()]);

        $this->actingAs($this->staff(Role::Owner))->get('/admin')->assertOk()
            ->assertSeeInOrder(['New orders to process', '1 waiting over 24 hours', 'Cancelled orders to refund', $cancelled->order_number])
            ->assertSee(route('admin.orders.show', $cancelled->id), false)
            ->assertDontSee('Orders ready to ship')
            ->assertDontSee('Delivered, cash not recorded')
            ->assertDontSee('Enquiries to answer')
            ->assertDontSee('Reviews to approve')
            ->assertDontSee('Products out of stock')
            ->assertDontSee('Nothing to do right now.');
    }

    public function test_latest_orders_shows_the_five_newest(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->order('delivered', 100);
        }

        $this->assertSame(['SF-T6', 'SF-T5', 'SF-T4', 'SF-T3', 'SF-T2'], app(ActionCenter::class)->latestOrders()->pluck('order_number')->all());
    }

    public function test_a_failing_chart_query_shows_an_error_but_the_rest_of_the_dashboard_still_loads(): void
    {
        $this->partialMock(SalesReport::class, fn ($mock) => $mock->shouldReceive('trend')->andThrow(new \RuntimeException('boom')));

        $this->order('confirmed', 1000);

        $this->actingAs($this->staff(Role::Owner))->get('/admin')
            ->assertOk()
            ->assertSee('The chart could not be loaded')
            ->assertSee('Try again')
            ->assertSee('KWD 1.000')
            ->assertSee('Latest orders');
    }

    public function test_order_staff_get_an_orders_chart_without_money(): void
    {
        $this->order('confirmed', 1000);

        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin')->assertOk()
            ->assertSee('Orders, per day')
            ->assertDontSee('Revenue in KWD');
    }

    // ---- Premium layout: previous-period overlay, thumbnails, section order -------------------------------------

    public function test_previous_window_is_a_range_of_its_own_and_adds_up_to_the_previous_totals(): void
    {
        $this->order('confirmed', 1000, '2026-12-15 10:00');
        $this->order('delivered', 2500, '2026-11-20 10:00');   // 25 days ago: inside the current 30 days
        $this->order('shipped', 4000, '2026-11-10 10:00');     // 35 days ago: inside the previous 30 days
        $this->order('cancelled', 9000, '2026-11-12 10:00');   // never counted

        foreach (['today', '7d', '30d'] as $key) {
            $range = DateRange::forPeriod($key);
            $prev = $range->previous();

            $this->assertEquals($range->prevFrom, $prev->from);
            $this->assertEquals($range->prevTo, $prev->to);
            $this->assertCount(count($range->bucketKeys()), $prev->bucketKeys(), "$key overlay lines up bucket for bucket");
            $this->assertSame(
                $this->sales()->totals($range, true)['revenue'],
                array_sum(array_column($this->sales()->trend($prev), 'revenue')),
                "$key previous trend equals previous totals"
            );
        }

        $this->assertSame(4000, $this->sales()->totals(DateRange::forPeriod('30d'), true)['revenue']);
    }

    public function test_change_is_shown_only_when_there_is_an_earlier_figure(): void
    {
        $owner = $this->staff(Role::Owner);
        $this->order('confirmed', 3000, '2026-12-15 10:00');
        $this->actingAs($owner)->get('/admin?period=7d')->assertOk()->assertDontSee('vs previous 7 days');

        $this->order('confirmed', 1000, '2026-12-05 10:00');
        $this->actingAs($owner)->get('/admin?period=7d')->assertOk()->assertSee('+200% vs previous 7 days');
    }

    public function test_top_sellers_show_the_primary_thumbnail_without_extra_queries_per_product(): void
    {
        $category = $this->category('Cardio');
        $bike = $this->product('Spin bike', $category);
        $rower = $this->product('Rower', $category);
        $this->order('confirmed', 9000, '2026-12-15 10:00', [[$bike, 2, 9000]]);
        $this->order('confirmed', 4000, '2026-12-15 11:00', [[$rower, 1, 4000]]);

        ProductImage::create(['product_id' => $bike->id, 'image' => 'products/second.jpg', 'is_primary' => false, 'sort_order' => 0]);
        ProductImage::create(['product_id' => $bike->id, 'image' => 'products/bike-main.jpg', 'is_primary' => true, 'sort_order' => 5]);

        $best = app(InventoryReport::class)->bestSellers(DateRange::forPeriod('30d'));
        $this->assertStringContainsString('products/bike-main.jpg', (string) $best[0]->image);
        $this->assertNull($best[1]->image, 'no image: the page shows a placeholder');

        $this->actingAs($this->staff(Role::Owner))->get('/admin')->assertOk()
            ->assertSee('products/bike-main.jpg', false)
            ->assertSee('Spin bike')
            ->assertSee('KWD 9.000');
    }

    public function test_only_deleted_best_sellers_are_marked_as_removed(): void
    {
        $category = $this->category('Cardio');
        $bike = $this->product('Spin bike', $category);
        $rower = $this->product('Rower', $category);
        $this->order('confirmed', 9000, items: [[$bike, 2, 9000]]);
        $this->order('confirmed', 4000, items: [[$rower, 1, 4000]]);
        $rower->delete();

        $this->actingAs($this->staff(Role::Owner))->get('/admin')->assertOk()
            ->assertDontSee('Spin bike (removed)')
            ->assertSee(route('admin.products.edit', $bike->id), false)
            ->assertSee('Rower (removed)');
    }

    public function test_sections_follow_the_agreed_hierarchy(): void
    {
        $this->order('confirmed', 1000);

        $this->actingAs($this->staff(Role::Owner))->get('/admin')->assertOk()
            ->assertSeeInOrder(['To do', 'Revenue', 'Average order', 'Best sellers', 'Sales by category', 'Latest orders']);
    }
}
