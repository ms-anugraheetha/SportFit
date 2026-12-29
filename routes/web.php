<?php

use App\Http\Controllers\Admin\AttributeController as AdminAttributeController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ImageController as AdminImageController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImportController as AdminProductImportController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Admin\TwoFactorController as AdminTwoFactorController;
use App\Http\Controllers\Admin\VariantController as AdminVariantController;
use App\Http\Controllers\Admin\HeroBannerController as AdminHeroBannerController;
use App\Http\Controllers\Admin\AreaController as AdminAreaController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\EnquiryController as AdminEnquiryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// "/" sends visitors to their last-used language, or English.
Route::get('/', function (Request $request) {
    $locale = $request->session()->get('locale', config('sportfit.default_locale'));

    return redirect('/'.$locale);
});

// For search engines. No session or cookies needed.
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->withoutMiddleware('web')->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->withoutMiddleware('web')->name('robots');

// Storefront: every page lives under /en/... or /ar/...
Route::prefix('{locale}')
    ->where(['locale' => implode('|', config('sportfit.locales'))])
    ->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

        Route::post('/products/{slug}/reviews', [ReviewController::class, 'store'])->middleware('throttle:reviews')->name('reviews.store');

        // Contact and callback requests
        Route::get('/contact', [EnquiryController::class, 'create'])->name('enquiries.create');
        Route::post('/contact', [EnquiryController::class, 'store'])->middleware('throttle:contact')->name('enquiries.store');

        // Cart works for guests and logged-in users.
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart', [CartController::class, 'add'])->middleware('throttle:add-to-cart')->name('cart.add');
        Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart/{cartItem}', [CartController::class, 'remove'])->name('cart.remove');

        // Checkout: guests and users. `start` lets guests choose guest, log in or register first.
        Route::get('/checkout/start', [CheckoutController::class, 'start'])->name('checkout.start');
        Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
        Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');

        // Order pages: reached through the private link, or the lookup form
        Route::get('/order/{token}', [OrderController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('orders.show');
        Route::post('/order/{token}/pay', [OrderController::class, 'pay'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:pay')->name('orders.pay');
        Route::get('/order/{token}/invoice', [OrderController::class, 'invoice'])->where('token', '[A-Za-z0-9]{40}')->name('orders.invoice');
        Route::get('/track-order', [OrderController::class, 'track'])->name('orders.track');
        Route::post('/track-order', [OrderController::class, 'lookup'])->middleware('throttle:track-order')->name('orders.lookup');
        Route::get('/account/orders', [OrderController::class, 'index'])->middleware('auth')->name('orders.index');

        // Support pages (Delivery, Warranty...) written by the Owner
        Route::get('/pages/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('pages.show');

        // Wishlist: logged-in customers only. `save` is a GET so guests can be sent to log in and back.
        Route::middleware('auth')->group(function () {
            Route::get('/account/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
            Route::post('/wishlist/{slug}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
            Route::get('/wishlist/{slug}/save', [WishlistController::class, 'save'])->name('wishlist.save');
        });

        // Saved delivery addresses
        Route::middleware('auth')->prefix('account/addresses')->name('addresses.')->group(function () {
            Route::get('/', [AddressController::class, 'index'])->name('index');
            Route::get('/new', [AddressController::class, 'create'])->name('create');
            Route::post('/', [AddressController::class, 'store'])->middleware('throttle:20,1')->name('store');
            Route::get('/{address}/edit', [AddressController::class, 'edit'])->whereNumber('address')->name('edit');
            Route::put('/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('update');
            Route::patch('/{address}/default', [AddressController::class, 'makeDefault'])->whereNumber('address')->name('default');
            Route::delete('/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('destroy');
        });

        Route::get('/dashboard', function () {
            return view('dashboard');
        })->middleware('auth')->name('dashboard');   // unverified customers get a reminder, never a block

        Route::middleware('auth')->group(function () {
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:password-check')->name('profile.update');
            Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:password-check')->name('profile.destroy');
        });

        require __DIR__.'/auth.php';
    });

// Payment gateway notifications (no language prefix, no CSRF: see bootstrap/app.php).
Route::post('/webhooks/payments', PaymentWebhookController::class)->middleware('throttle:120,1')->name('webhooks.payments');

// Staff with a temporary password choose their own here. The form posts to the normal `password.update`.
Route::get('/admin/password', fn (Request $request) => $request->user()->must_change_password
    ? view('admin.password')
    : redirect()->route('admin.dashboard')
)->middleware(['auth', 'role:owner,product_manager,order_staff'])->name('admin.password.edit');

// Second login step for staff. The first three are the only pages open to staff who only gave their password.
Route::middleware(['auth', 'role:owner,product_manager,order_staff'])->prefix('admin/two-factor')->name('admin.two-factor.')->group(function () {
    Route::get('/', [AdminTwoFactorController::class, 'show'])->name('show');
    Route::post('/enable', [AdminTwoFactorController::class, 'enable'])->middleware('throttle:20,1')->name('enable');
    Route::post('/verify', [AdminTwoFactorController::class, 'verify'])->name('verify');
    Route::get('/codes', [AdminTwoFactorController::class, 'codes'])->name('codes');
    Route::get('/manage', [AdminTwoFactorController::class, 'edit'])->name('edit');
    Route::put('/manage', [AdminTwoFactorController::class, 'update'])->name('update');
});

// Admin panel: English only, no language prefix.
Route::middleware(['auth', 'role:owner,product_manager,order_staff', \App\Http\Middleware\RequireOwnPassword::class, \App\Http\Middleware\FlushStorefrontCache::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Catalogue: Owner and Product Manager
        Route::middleware('can:manage-catalogue')->group(function () {
            Route::resource('categories', AdminCategoryController::class)->except('show');
            Route::resource('brands', AdminBrandController::class)->except('show');
            Route::resource('attributes', AdminAttributeController::class)->except('show');
            // Fixed paths first, so they are not read as a product id.
            Route::get('products/export.{format}', [AdminProductImportController::class, 'export'])->whereIn('format', ['csv', 'xlsx'])->name('products.export');
            Route::post('products/bulk', [AdminProductController::class, 'bulk'])->name('products.bulk');
            Route::patch('products/{product}/restore', [AdminProductController::class, 'restore'])->whereNumber('product')->name('products.restore');
            Route::patch('products/{product}/visibility', [AdminProductController::class, 'visibility'])->name('products.visibility');
            Route::resource('products', AdminProductController::class);

            // Bulk import (CSV / Excel)
            Route::get('product-imports', [AdminProductImportController::class, 'index'])->name('product-imports.index');
            Route::post('product-imports', [AdminProductImportController::class, 'store'])->middleware('throttle:10,1')->name('product-imports.store');
            Route::get('product-imports/template.{format}', [AdminProductImportController::class, 'template'])->whereIn('format', ['csv', 'xlsx'])->name('product-imports.template');
            Route::get('product-imports/{import}', [AdminProductImportController::class, 'show'])->name('product-imports.show');
            Route::post('product-imports/{import}/preview', [AdminProductImportController::class, 'preview'])->middleware('throttle:20,1')->name('product-imports.preview');
            Route::post('product-imports/{import}/remap', [AdminProductImportController::class, 'remap'])->name('product-imports.remap');
            Route::post('product-imports/{import}/run', [AdminProductImportController::class, 'run'])->name('product-imports.run');
            Route::get('product-imports/{import}/report.{format}', [AdminProductImportController::class, 'report'])->whereIn('format', ['csv', 'xlsx'])->name('product-imports.report');
            Route::delete('product-imports/{import}', [AdminProductImportController::class, 'destroy'])->name('product-imports.destroy');

            Route::post('products/{product}/variants', [AdminVariantController::class, 'store'])->name('products.variants.store');
            Route::put('products/{product}/variants/{variant}', [AdminVariantController::class, 'update'])->name('products.variants.update');
            Route::delete('products/{product}/variants/{variant}', [AdminVariantController::class, 'destroy'])->name('products.variants.destroy');

            Route::post('products/{product}/images', [AdminImageController::class, 'store'])->name('products.images.store');
            Route::delete('products/{product}/images/{image}', [AdminImageController::class, 'destroy'])->name('products.images.destroy');
            Route::patch('products/{product}/images/{image}/primary', [AdminImageController::class, 'primary'])->name('products.images.primary');
            Route::patch('products/{product}/images/{image}/move', [AdminImageController::class, 'move'])->name('products.images.move');
            Route::patch('products/{product}/images-order', [AdminImageController::class, 'order'])->name('products.images.order');
            Route::post('products/{product}/images/{image}/replace', [AdminImageController::class, 'replace'])->name('products.images.replace');
            Route::patch('products/{product}/images/{image}', [AdminImageController::class, 'update'])->name('products.images.update');
        });

        // Orders, customers, reviews and enquiries: Owner and Order Staff
        Route::middleware('can:manage-orders')->group(function () {
            Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');
            Route::post('orders/{order}/status', [AdminOrderController::class, 'status'])->name('orders.status');
            Route::post('orders/{order}/cash', [AdminOrderController::class, 'cashReceived'])->name('orders.cash');

            Route::get('reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
            Route::post('reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
            Route::post('reviews/{review}/reject', [AdminReviewController::class, 'reject'])->name('reviews.reject');
            Route::delete('reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

            Route::get('enquiries', [AdminEnquiryController::class, 'index'])->name('enquiries.index');
            Route::get('enquiries/{enquiry}', [AdminEnquiryController::class, 'show'])->name('enquiries.show');
            Route::put('enquiries/{enquiry}', [AdminEnquiryController::class, 'update'])->name('enquiries.update');
        });

        Route::middleware('can:view-customers')->group(function () {
            Route::get('customers', [AdminCustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        });

        // Homepage banners, support pages, delivery areas, staff and settings: Owner only
        Route::middleware('can:manage-settings')->group(function () {
            Route::resource('staff', AdminStaffController::class)->except('show', 'destroy')->parameters(['staff' => 'staff']);
            Route::patch('staff/{staff}/access', [AdminStaffController::class, 'access'])->name('staff.access');
            Route::post('staff/{staff}/link', [AdminStaffController::class, 'sendLink'])->middleware('throttle:20,1')->name('staff.link');
            Route::put('staff/{staff}/password', [AdminStaffController::class, 'password'])->name('staff.password');
            Route::delete('staff/{staff}/two-factor', [AdminStaffController::class, 'resetTwoFactor'])->name('staff.two-factor');

            Route::resource('banners', AdminHeroBannerController::class)->except('show');

            Route::get('pages', [AdminPageController::class, 'index'])->name('pages.index');
            Route::get('pages/{page}/edit', [AdminPageController::class, 'edit'])->name('pages.edit');
            Route::put('pages/{page}', [AdminPageController::class, 'update'])->name('pages.update');

            Route::get('areas', [AdminAreaController::class, 'index'])->name('areas.index');
            Route::post('areas', [AdminAreaController::class, 'store'])->name('areas.store');
            Route::post('areas/bulk', [AdminAreaController::class, 'bulk'])->name('areas.bulk');
            Route::put('areas/{area}', [AdminAreaController::class, 'update'])->name('areas.update');
            Route::delete('areas/{area}', [AdminAreaController::class, 'destroy'])->name('areas.destroy');

            Route::get('settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [AdminSettingsController::class, 'update'])->name('settings.update');
        });
    });

// Wrong addresses. Without this route they skip the session, so the "not found" page would show an empty cart
// and a logged-in customer as a guest.
Route::fallback(fn () => abort(404));
