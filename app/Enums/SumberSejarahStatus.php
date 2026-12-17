<?php

namespace App\Enums;

enum SumberSejarahStatus: string
{
    case Manual = 'manual';
    case Jpn = 'jpn';
    case Pengambilan = 'pengambilan';
}
