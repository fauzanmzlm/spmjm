<?php

namespace App\Http\Controllers;

use App\Support\LaporanStatistik;
use App\Support\Menu;
use App\Support\RekodJururawat;
use App\Support\RekodStatusKesihatan;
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
            'rekodStatus' => match ($slug) {
                'senarai-cuti-sakit' => RekodStatusKesihatan::cuti(),
                'senarai-meninggal-dunia' => RekodStatusKesihatan::meninggal(),
                default => [],
            },
            'jururawat' => $slug === 'maklumat-jururawat' ? RekodJururawat::semua() : [],
        ]);
    }

    public function jururawat(string $id): View
    {
        $rekod = RekodJururawat::cari($id);

        abort_if($rekod === null, 404);

        return view('modul.jururawat-perincian', ['rekod' => $rekod]);
    }

    public function jururawatBaharu(): View
    {
        return view('modul.jururawat-borang', ['rekod' => null]);
    }

    public function jururawatKemaskini(string $id): View
    {
        $rekod = RekodJururawat::cari($id);

        abort_if($rekod === null, 404);

        return view('modul.jururawat-borang', ['rekod' => $rekod]);
    }

    public function jururawatApc(string $id, string $apc): View
    {
        $padanan = RekodJururawat::apc($id, $apc);

        abort_if($padanan === null, 404);

        return view('modul.jururawat-apc', $padanan);
    }

    public function cuti(string $id): View
    {
        $rekod = RekodStatusKesihatan::cutiSatu($id);

        abort_if($rekod === null, 404);

        return view('modul.status-perincian', [
            'jenis' => 'cuti',
            'rekod' => $rekod,
            'senaraiRekod' => RekodStatusKesihatan::cuti(),
        ]);
    }

    public function meninggal(string $id): View
    {
        $rekod = RekodStatusKesihatan::meninggalSatu($id);

        abort_if($rekod === null, 404);

        return view('modul.status-perincian', [
            'jenis' => 'meninggal',
            'rekod' => $rekod,
            'senaraiRekod' => RekodStatusKesihatan::meninggal(),
        ]);
    }

    public function statistik(string $kod): View
    {
        $laporan = LaporanStatistik::cari($kod);

        abort_if($laporan === null, 404);

        return view('modul.statistik-perincian', ['laporan' => $laporan]);
    }
}
