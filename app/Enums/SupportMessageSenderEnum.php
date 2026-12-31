<?php

namespace App\Enums;

enum SupportMessageSenderEnum: string
{
    case CUSTOMER = 'customer';
    case TEMPLATE = 'template';
    case AI = 'ai';
    case ADMIN = 'admin';
    case SYSTEM = 'system';
}
