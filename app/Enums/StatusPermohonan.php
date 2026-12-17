<?php

namespace App\Enums;

enum StatusPermohonan: string
{
    case Dihantar = 'dihantar';
    case SemakanSistem = 'semakan_sistem';
    case SemakanUnit = 'semakan_unit';
    case MenungguPengarah = 'menunggu_pengarah';
    case Diluluskan = 'diluluskan';
    case Dikembalikan = 'dikembalikan';
    case TidakBerjaya = 'tidak_berjaya';
}
