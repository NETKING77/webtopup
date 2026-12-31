<?php

namespace App\Enums;

enum PaymentStatusEnum: int
{
    case PENDING = 0;
    case CAPTURED = 1;
    case SETTLEMENT = 2;
    case DENY = -1;
    case EXPIRED = -2;
    case CANCEL = -3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu',
            self::CAPTURED => 'Diterima',
            self::SETTLEMENT => 'Lunas',
            self::DENY => 'Ditolak',
            self::EXPIRED => 'Kedaluwarsa',
            self::CANCEL => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'badge bg-warning text-white',
            self::CAPTURED => 'badge bg-success text-white',
            self::SETTLEMENT => 'badge bg-success text-white',
            self::DENY => 'badge bg-danger text-white',
            self::EXPIRED => 'badge bg-danger text-white',
            self::CANCEL => 'badge bg-danger text-white',
        };
    }

    public static function toArray(): array
    {
        return array_map(fn ($case) => $case->value, self::cases());
    }
}
