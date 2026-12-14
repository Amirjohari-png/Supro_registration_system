<?php

namespace App\Http\Controllers;

use App\Models\AcaraSukan;
use App\Models\JadualPerlawanan;
use App\Models\Pengumuman;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'pengumuman' => Pengumuman::latest('tarikh_siar')->take(5)->get(),
            'perlawanan' => JadualPerlawanan::with('acara')
                ->whereDate('tarikh', '>=', today())
                ->orderBy('tarikh')->orderBy('masa')
                ->take(6)->get(),
            'acara' => AcaraSukan::all(),
        ]);
    }
}