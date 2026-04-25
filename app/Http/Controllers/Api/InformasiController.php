<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Informasi;
use Illuminate\Http\Request;

class InformasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Informasi::query()
            ->with(['admin:id,name'])
            ->orderByDesc('id');

        if ($request->filled('q')) {
            $keyword = (string) $request->input('q');
            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', '%' . $keyword . '%')
                    ->orWhere('isi', 'like', '%' . $keyword . '%');
            });
        }

        return response()->json([
            'data' => $query->paginate(20),
        ]);
    }

    public function show(Informasi $informasi)
    {
        $informasi->load(['admin:id,name,email']);

        return response()->json([
            'data' => $informasi,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
        ]);

        $informasi = Informasi::create([
            'admin_id' => $request->user()->id,
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
        ]);

        return response()->json([
            'data' => $informasi->load(['admin:id,name,email']),
        ], 201);
    }

    public function update(Request $request, Informasi $informasi)
    {
        $validated = $request->validate([
            'judul' => ['sometimes', 'required', 'string', 'max:255'],
            'isi' => ['sometimes', 'required', 'string'],
        ]);

        $informasi->fill($validated);
        $informasi->save();

        return response()->json([
            'data' => $informasi->load(['admin:id,name,email']),
        ]);
    }

    public function destroy(Informasi $informasi)
    {
        $informasi->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }
}
