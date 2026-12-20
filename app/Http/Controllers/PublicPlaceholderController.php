<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PublicPlaceholderController extends Controller
{
    public function videoPengenalan(): View
    {
        return view('public.belum-dibina', [
            'title' => 'Video Pengenalan',
        ]);
    }

    public function manualPengguna(): View
    {
        return view('public.belum-dibina', [
            'title' => 'Manual Pengguna',
        ]);
    }
}
