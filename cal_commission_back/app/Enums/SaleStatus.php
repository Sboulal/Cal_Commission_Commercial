<?php

namespace App\Enums;

enum SaleStatus: string
{
    case RECORDED = 'recorded';
    case CANCELLED = 'cancelled';
}