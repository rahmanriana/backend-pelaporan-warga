<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Tanggapan;
use Illuminate\Http\Request;

class TanggapanController extends Controller
{
    public function store(Request $request, Laporan $laporan)
    {
        $validated = $request->validate([
            'isi_tanggapan' => ['required', 'string'],
        ]);

        $tanggapan = Tanggapan::create([
            'laporan_id' => $laporan->id,
            'admin_id' => $request->user()->id,
            'isi_tanggapan' => $validated['isi_tanggapan'],
        ]);

        return response()->json([
            'data' => $tanggapan->load('admin:id,name,email'),
        ], 201);
    }
}
