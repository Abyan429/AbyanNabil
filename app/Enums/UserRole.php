<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Receptionist = 'receptionist';
    case Security = 'security';
    case Visitor = 'visitor';
    case Guest = 'guest';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Receptionist => 'Resepsionis',
            self::Security => 'Security',
            self::Visitor => 'Pengunjung',
            self::Guest => 'Tamu Menginap',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $role): array => [$role->value => $role->label()])->all();
    }

    /** @return array<int, string> */
    public static function operationalValues(): array
    {
        return [self::SuperAdmin->value, self::Admin->value, self::Receptionist->value];
    }

    /** @return array<int, string> */
    public static function staffValues(): array
    {
        return [self::SuperAdmin->value, self::Admin->value, self::Receptionist->value, self::Security->value];
    }
}
