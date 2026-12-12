<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case ProductManager = 'product_manager';
    case OrderStaff = 'order_staff';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::ProductManager => 'Product Manager',
            self::OrderStaff => 'Order Staff',
        };
    }
}
