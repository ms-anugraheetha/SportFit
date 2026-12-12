<?php

namespace App\Enums;

/** Order lifecycle (approved): Pending Payment -> Confirmed -> Processing -> Shipped -> Delivered. */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending Payment',
            self::Confirmed => 'Confirmed',
            self::Processing => 'Processing',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Position in the normal flow. Cancelled sits outside it. */
    public function rank(): int
    {
        return match ($this) {
            self::PendingPayment => 1,
            self::Confirmed => 2,
            self::Processing => 3,
            self::Shipped => 4,
            self::Delivered => 5,
            self::Cancelled => 99,
        };
    }

    public function isFinal(): bool
    {
        return $this === self::Delivered || $this === self::Cancelled;
    }

    /** Can an order currently in this status move to $next? Forward only; cancel only before shipping. */
    public function canMoveTo(self $next): bool
    {
        if ($this->isFinal() || $next === $this) {
            return false;
        }

        if ($next === self::Cancelled) {
            return $this->rank() < self::Shipped->rank();
        }

        return $next->rank() > $this->rank();
    }
}
