<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case AwaitingDelivery = 'menunggu_kirim';
    case Sent = 'terkirim';
    case Cancelled = 'dibatalkan';
}
