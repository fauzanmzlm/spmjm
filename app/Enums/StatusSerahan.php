<?php

namespace App\Enums;

enum StatusSerahan: string
{
    case Draf = 'draf';
    case Dihantar = 'dihantar';
    case Disahkan = 'disahkan';
}
