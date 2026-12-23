<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Dashboard\ActionCenter;
use App\Services\Dashboard\ActivityFeed;
use App\Services\Dashboard\CustomerReport;
use App\Services\Dashboard\InventoryReport;
use App\Services\Dashboard\SalesReport;
use App\Support\Dashboard\DateRange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Assembles the dashboard. The figures live in App\Services\Dashboard\*; this only decides who may see which block.
 *  - Money figures (revenue, average order, category sales, buyer spend): Owner (manage-settings).
 *  - Orders, action centre, activity: Owner and Order Staff (manage-orders).
 *  - Stock, best sellers, unsold products: Owner and Product Manager (manage-catalogue).
 *  - Customers: Owner and Order Staff (view-customers).
 */
class DashboardController extends Controller
{
    public function index(
        Request $request,
        SalesReport $sales,
        ActionCenter $actions,
        InventoryReport $inventory,
        CustomerReport $customers,
        ActivityFeed $activity,
    ): View {
        $period = DateRange::forPeriod((string) $request->query('period', '30d'));

        $canMoney = Gate::allows('manage-settings');
        $canOrders = Gate::allows('manage-orders');
        $canCatalogue = Gate::allows('manage-catalogue');
        $canCustomers = Gate::allows('view-customers');

        // A chart that fails to load must not take the whole dashboard down: log it and show an error in its place.
        $chartErrors = [];
        $guard = function (string $chart, callable $load, mixed $fallback) use (&$chartErrors) {
            try {
                return $load();
            } catch (\Throwable $e) {
                report($e);
                $chartErrors[$chart] = true;

                return $fallback;
            }
        };
        // Grouping (hourly/daily/weekly/monthly) only changes the trend's buckets, never the period or its totals.
        $trendRange = $period->grouped($request->query('group'));

        $data = [
            'period' => $period,
            'trendRange' => $trendRange,
            'periods' => DateRange::PERIODS,
            'canMoney' => $canMoney, 'canOrders' => $canOrders, 'canCatalogue' => $canCatalogue, 'canCustomers' => $canCustomers,
            'timezone' => DateRange::timezone(),
        ];

        if ($canMoney || $canOrders) {
            $data['toDate'] = [];
            foreach (['today', 'week', 'month'] as $kind) {
                $data['toDate'][$kind] = $sales->compare(DateRange::toDate($kind));
            }
        }
        if ($canMoney) {
            // "Revenue by category" card: main categories by default, or subcategories, or products (optionally of one category).
            $salesBy = array_key_exists($by = (string) $request->query('sales_by'), SalesReport::SALES_VIEWS) ? $by : 'main';
            $salesCategory = $salesBy === 'product' && $request->filled('sales_cat')
                ? Category::find($request->integer('sales_cat')) : null;
            $data['salesBy'] = $salesBy;
            $data['salesCategory'] = $salesCategory;
            $data['categorySales'] = $guard('category', fn () => $sales->categorySales($period, $salesBy, $salesCategory?->id), []);
        }
        if ($canOrders) {
            $data['queues'] = $actions->orderQueues();
            $data['reviews'] = $actions->pendingReviews();
            $data['enquiries'] = $actions->enquiries();
            $data['exceptions'] = $actions->exceptions();
            $data['statusMix'] = $guard('status', fn () => $sales->statusMix($period), []);
            $data['activity'] = $activity->recent();
        }
        if ($canMoney || $canOrders) {
            $data['trend'] = $guard('trend', fn () => $sales->trend($trendRange), []);
            // The previous-period overlay lines up bucket by bucket, so it is only drawn for hourly and daily views.
            $data['trendPrev'] = [];
            if (in_array($trendRange->bucket, ['hour', 'day'], true)) {
                try {
                    $data['trendPrev'] = $sales->trend($trendRange->previous());
                } catch (\Throwable $e) {
                    report($e);   // the overlay is optional: the main chart still draws without it
                }
            }
            $data['periodTotals'] = $sales->compare($period);
        }
        if ($canCatalogue) {
            $data['stock'] = $inventory->stockAlerts();
            $data['bestSellers'] = $guard('best', fn () => $inventory->bestSellers($period), collect());
            $data['unsold'] = $inventory->unsold($period);
        }
        if ($canCustomers) {
            $data['customerSummary'] = $customers->summary($period);
            $data['topBuyers'] = $canMoney ? $customers->topBuyers($period) : collect();
        }

        $data['chartErrors'] = $chartErrors;

        return view('admin.dashboard', $data);
    }
}
