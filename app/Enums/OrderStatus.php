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

    /** Bootstrap badge colour used on the storefront. */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid, self::Delivered => 'success',
            self::Shipped => 'info',
            self::Cancelled => 'danger',
        };
    }

    /** Filament badge colour used in the admin. */
    public function adminColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'primary',
            self::Shipped => 'info',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }
}
