<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Read-only customer list (Owner and Order Staff). Staff accounts are not listed. */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->whereNull('role')->withCount('orders')->latest('id');

        if ($request->filled('q')) {
            $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.trim($request->input('q')).'%';
            $query->where(fn ($q) => $q->where('email', $like, $term)
                ->orWhere('first_name', $like, $term)->orWhere('last_name', $like, $term)
                ->orWhere('phone', $like, $term));
        }

        return view('admin.customers.index', ['customers' => $query->paginate(20)->withQueryString()]);
    }

    public function show(User $customer): View
    {
        abort_if($customer->role !== null, 404);

        $orders = Order::where('user_id', $customer->id)->latest('id')->get();

        return view('admin.customers.show', compact('customer', 'orders'));
    }
}
