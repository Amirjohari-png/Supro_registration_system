<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AcaraSukan;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PendaftaranController extends Controller
{
    // Load the page with open sports and current registrations
    public function index()
    {
        $acaraList = AcaraSukan::where('status', 'Buka')->get();
        $senaraiDaftar = Pendaftaran::with(['user', 'sukan'])->get();
        $users = User::all();

        return view('main', compact('acaraList', 'senaraiDaftar', 'users'));
    }

    // Save a new registration into MySQL
    public function store(Request $request)
    {
        $request->validate([
            'sukan_id' => 'required|exists:acara_sukan,id',
        ]);

        Pendaftaran::create([
            'user_id'           => Auth::id() ?? $request->user_id, // Uses logged-in user, or selected user if testing without login
            'sukan_id'          => $request->sukan_id,
            'tarikh_daftar'     => now(),
            'status_pengesahan' => 'Pending',
        ]);

        return redirect()->back()->with('success', 'Pendaftaran berjaya dihantar!');
    }
}