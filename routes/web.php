<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RazorpayWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// "/" sends visitors to their last-used language, or English.
Route::get('/', function (Request $request) {
    $locale = $request->session()->get('locale', config('sportfit.default_locale'));

    return redirect('/'.$locale);
});

// Storefront: every page lives under /en/... or /ar/...
Route::prefix('{locale}')
    ->where(['locale' => implode('|', config('sportfit.locales'))])
    ->group(function () {
        Route::get('/', fn () => view('welcome'))->name('home');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

        Route::get('/dashboard', function () {
            return view('dashboard');
        })->middleware(['auth', 'verified'])->name('dashboard');

        Route::middleware('auth')->group(function () {
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

            Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
            Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
            Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
            Route::delete('/cart/{cartItem}', [CartController::class, 'remove'])->name('cart.remove');
        });

        require __DIR__.'/auth.php';
    });

// Admin panel: English only, no language prefix. Screens are built in a later step.
Route::middleware(['auth', 'role:owner,product_manager,order_staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');
    });

// Payment gateway webhook (not language specific).
Route::post('/webhooks/razorpay', [RazorpayWebhookController::class, 'handle']);
