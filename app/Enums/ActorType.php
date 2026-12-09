<?php

namespace App\Enums;

enum ActorType: string
{
    case User = 'user';
    case ApiKey = 'api_key';
    case Carrier = 'carrier';
    case System = 'system';
}
