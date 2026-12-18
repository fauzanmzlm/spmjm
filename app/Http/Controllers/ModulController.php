<?php

namespace App\Http\Controllers;

use App\Support\LaporanStatistik;
use App\Support\Menu;
use Illuminate\View\View;

class ModulController extends Controller
{
    public function tunjuk(string $slug): View
    {
        $halaman = Menu::cari($slug);

        abort_if($halaman === null, 404);

        return view('modul.tunjuk', [
            'halaman' => $halaman,
            'laporan' => $slug === 'statistik' ? LaporanStatistik::semua() : [],
        ]);
    }

    public function statistik(string $kod): View
    {
        $laporan = LaporanStatistik::cari($kod);

        abort_if($laporan === null, 404);

        return view('modul.statistik-perincian', ['laporan' => $laporan]);
    }
}
