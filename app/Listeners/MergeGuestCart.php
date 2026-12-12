<?php

namespace App\Listeners;

use App\Services\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Cookie;

class MergeGuestCart
{
    public function __construct(private CartService $carts)
    {
    }

    public function handle(Login $event): void
    {
        $token = request()->cookie(CartService::COOKIE);

        if (is_string($token) && $token !== '') {
            $this->carts->mergeGuestCart($token, $event->user);
            Cookie::queue(Cookie::forget(CartService::COOKIE));
        }
    }
}
