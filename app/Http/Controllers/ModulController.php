<?php

namespace App\Http\Controllers;

use App\Support\Menu;
use Illuminate\View\View;

class ModulController extends Controller
{
    public function tunjuk(string $slug): View
    {
        $halaman = Menu::cari($slug);

        abort_if($halaman === null, 404);

        return view('modul.tunjuk', ['halaman' => $halaman]);
    }
}
