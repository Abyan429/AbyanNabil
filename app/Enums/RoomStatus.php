<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Occupied = 'occupied';
    case Maintenance = 'maintenance';
    case Cleaning = 'cleaning';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Reserved => 'Dipesan',
            self::Occupied => 'Terisi',
            self::Maintenance => 'Perawatan',
            self::Cleaning => 'Pembersihan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Available => 'badge-success',
            self::Reserved => 'badge-info',
            self::Occupied => 'badge-warning',
            self::Maintenance => 'badge-danger',
            self::Cleaning => 'badge-neutral',
        };
    }
}
