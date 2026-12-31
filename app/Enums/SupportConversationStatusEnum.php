<?php

namespace App\Enums;

enum SupportConversationStatusEnum: string
{
    case AI = 'ai';
    case WAITING_CS = 'waiting_cs';
    case CS_ACTIVE = 'cs_active';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::AI => 'Ditangani AI',
            self::WAITING_CS => 'Menunggu CS',
            self::CS_ACTIVE => 'CS Aktif',
            self::CLOSED => 'Selesai',
        };
    }

    public function isHumanHandled(): bool
    {
        return $this === self::WAITING_CS || $this === self::CS_ACTIVE;
    }
}
