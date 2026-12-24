<?php

namespace App\Enums;

enum UpdateStatus: string
{
    case Investigating = 'Investigating';
    case Identified = 'Identified';
    case Monitoring = 'Monitoring';
    case Resolved = 'Resolved';
}
