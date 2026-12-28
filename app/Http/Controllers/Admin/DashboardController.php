<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Dashboard\ActionCenter;
use App\Services\Dashboard\InventoryReport;
use App\Services\Dashboard\SalesReport;
use App\Support\Dashboard\DateRange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Assembles the dashboard. The figures live in App\Services\Dashboard\*; this only decides who may see which block.
 *  - Money figures (revenue, average order, category sales): Owner (manage-settings).
 *  - Order counts, order to-dos, latest orders: Owner and Order Staff (manage-orders).
 *  - Stock to-dos, best sellers: Owner and Product Manager (manage-catalogue).
 */
class DashboardController extends Controller
{
    public function index(
        Request $request,
        SalesReport $sales,
        ActionCenter $actions,
        InventoryReport $inventory,
    ): View {
        $period = DateRange::forPeriod((string) $request->query('period', '30d'));

        $canMoney = Gate::allows('manage-settings');
        $canOrders = Gate::allows('manage-orders');
        $canCatalogue = Gate::allows('manage-catalogue');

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

        $data = [
            'period' => $period,
            'periods' => DateRange::PERIODS,
            'canMoney' => $canMoney, 'canOrders' => $canOrders, 'canCatalogue' => $canCatalogue,
            'timezone' => DateRange::timezone(),
        ];

        if ($canMoney) {
            // "Sales by category" card: main categories by default, or subcategories, or products (optionally of one category).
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
            $data['latestOrders'] = $actions->latestOrders();
        }
        if ($canMoney || $canOrders) {
            $data['trend'] = $guard('trend', fn () => $sales->trend($period), []);
            $data['totals'] = $sales->compare($period);
        }
        if ($canCatalogue) {
            $data['stock'] = $inventory->stockAlerts();
            $data['bestSellers'] = $guard('best', fn () => $inventory->bestSellers($period), collect());
        }

        $data['chartErrors'] = $chartErrors;

        return view('admin.dashboard', $data);
    }
}
