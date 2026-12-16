<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(self::cases(), 'name', 'value');
    }

    /**
     * Statuses that count as a sale.
     *
     * @return list<string>
     */
    public static function sales(): array
    {
        return [self::Paid->value, self::Shipped->value, self::Delivered->value];
    }

    /**
     * Statuses that still need work from the shop.
     *
     * @return list<string>
     */
    public static function toHandle(): array
    {
        return [self::Pending->value, self::Paid->value];
    }

    /** Text colour used on the storefront. */
    public function textColor(): string
    {
        return match ($this) {
            self::Pending => 'text-amber-700',
            self::Paid, self::Shipped => 'text-ink',
            self::Delivered => 'text-green-700',
            self::Cancelled => 'text-red-text',
        };
    }

    /** Filament badge colour used in the admin. */
    public function adminColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'info',
            self::Shipped => 'gray',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }
}
