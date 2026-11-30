<?php

namespace App\Enums;

enum VisitorStatus: string
{
    case Pending = 'pending';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Check-in',
            self::CheckedIn => 'Berada di Hotel',
            self::CheckedOut => 'Sudah Check-out',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge-warning',
            self::CheckedIn => 'badge-success',
            self::CheckedOut => 'badge-neutral',
            self::Cancelled => 'badge-danger',
        };
    }
}
