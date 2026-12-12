<?php

use App\Http\Controllers\Admin\AttributeController as AdminAttributeController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ImageController as AdminImageController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\VariantController as AdminVariantController;
use App\Http\Controllers\Admin\HeroBannerController as AdminHeroBannerController;
use App\Http\Controllers\Admin\AreaController as AdminAreaController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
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
        Route::get('/', [HomeController::class, 'index'])->name('home');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

        // Cart works for guests and logged-in users.
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
        Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart/{cartItem}', [CartController::class, 'remove'])->name('cart.remove');

        // Checkout: guests and users
        Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
        Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

        // Order pages: reached through the private link, or the lookup form
        Route::get('/order/{token}', [OrderController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('orders.show');
        Route::get('/track-order', [OrderController::class, 'track'])->name('orders.track');
        Route::post('/track-order', [OrderController::class, 'lookup'])->middleware('throttle:10,1')->name('orders.lookup');
        Route::get('/account/orders', [OrderController::class, 'index'])->middleware('auth')->name('orders.index');

        Route::get('/dashboard', function () {
            return view('dashboard');
        })->middleware(['auth', 'verified'])->name('dashboard');

        Route::middleware('auth')->group(function () {
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        });

        require __DIR__.'/auth.php';
    });

// Admin panel: English only, no language prefix.
Route::middleware(['auth', 'role:owner,product_manager,order_staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Catalogue: Owner and Product Manager
        Route::middleware('can:manage-catalogue')->group(function () {
            Route::resource('categories', AdminCategoryController::class)->except('show');
            Route::resource('attributes', AdminAttributeController::class)->except('show');
            Route::resource('products', AdminProductController::class)->except('show');

            Route::post('products/{product}/variants', [AdminVariantController::class, 'store'])->name('products.variants.store');
            Route::put('products/{product}/variants/{variant}', [AdminVariantController::class, 'update'])->name('products.variants.update');
            Route::delete('products/{product}/variants/{variant}', [AdminVariantController::class, 'destroy'])->name('products.variants.destroy');

            Route::post('products/{product}/images', [AdminImageController::class, 'store'])->name('products.images.store');
            Route::delete('products/{product}/images/{image}', [AdminImageController::class, 'destroy'])->name('products.images.destroy');
            Route::patch('products/{product}/images/{image}/primary', [AdminImageController::class, 'primary'])->name('products.images.primary');
            Route::patch('products/{product}/images/{image}/move', [AdminImageController::class, 'move'])->name('products.images.move');
        });

        // Homepage banners: Owner only
        Route::middleware('can:manage-settings')->group(function () {
            Route::resource('banners', AdminHeroBannerController::class)->except('show');

            Route::get('areas', [AdminAreaController::class, 'index'])->name('areas.index');
            Route::post('areas', [AdminAreaController::class, 'store'])->name('areas.store');
            Route::post('areas/bulk', [AdminAreaController::class, 'bulk'])->name('areas.bulk');
            Route::put('areas/{area}', [AdminAreaController::class, 'update'])->name('areas.update');
            Route::delete('areas/{area}', [AdminAreaController::class, 'destroy'])->name('areas.destroy');

            Route::get('settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [AdminSettingsController::class, 'update'])->name('settings.update');
        });
    });

