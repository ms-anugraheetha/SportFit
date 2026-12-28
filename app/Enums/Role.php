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

    /** What the role can do, shown where the Owner picks one. */
    public function description(): string
    {
        return match ($this) {
            self::Owner => 'Everything, including settings, sales figures and staff.',
            self::ProductManager => 'Products, categories, brands, prices and stock.',
            self::OrderStaff => 'Orders, customers, reviews and enquiries.',
        };
    }
}
