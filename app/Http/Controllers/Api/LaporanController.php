<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Tanggapan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanController extends Controller
{
    public function statsMonthly(Request $request)
    {
        // Query params:
        // - start=YYYY-MM-DD
        // - end=YYYY-MM-DD
        // - months=N (default 6) -> last N months including current

        $timezone = config('app.timezone', 'UTC');
        $now = Carbon::now($timezone);

        $startParam = $request->input('start');
        $endParam = $request->input('end');
        $months = (int) $request->input('months', 6);

        if ($months <= 0) {
            $months = 6;
        }
        if ($months > 36) {
            $months = 36;
        }

        if ($startParam && $endParam) {
            try {
                $start = Carbon::parse((string) $startParam, $timezone)->startOfDay();
                $end = Carbon::parse((string) $endParam, $timezone)->endOfDay();
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format tanggal tidak valid. Gunakan start/end: YYYY-MM-DD',
                    'data' => null,
                ], 422);
            }
        } else {
            $end = $now->copy()->endOfMonth()->endOfDay();
            $start = $now->copy()->subMonths($months - 1)->startOfMonth()->startOfDay();
        }

        if ($start->greaterThan($end)) {
            return response()->json([
                'success' => false,
                'message' => 'start tidak boleh lebih besar dari end',
                'data' => null,
            ], 422);
        }

        // Aggregate per month (YYYY-MM)
        $rows = Laporan::query()
            ->whereBetween('created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym")
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $byMonth = $rows->keyBy('ym');

        $period = CarbonPeriod::create($start->copy()->startOfMonth(), '1 month', $end->copy()->startOfMonth());
        $points = [];
        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            $row = $byMonth->get($ym);
            $points[] = [
                'month' => $ym,
                'total' => (int) ($row->total ?? 0),
                'selesai' => (int) ($row->selesai ?? 0),
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil',
            'data' => [
                'range' => [
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'timezone' => $timezone,
                ],
                'points' => $points,
            ],
        ]);
    }

    public function feed(Request $request)
    {
        $query = Laporan::query()
            ->with(['user:id,name'])
            ->withCount('tanggapans')
            ->orderByDesc('id');

        // Menu "Semua Laporan" hanya menampilkan laporan yang sudah disetujui/diproses
        // dan yang sudah selesai.
        $allowedStatuses = ['diproses', 'selesai'];

        if ($request->filled('status')) {
            $status = (string) $request->input('status');
            if (in_array($status, $allowedStatuses, true)) {
                $query->where('status', $status);
            } else {
                // Jika status di luar yang diizinkan, tetap kunci ke allowed statuses
                $query->whereIn('status', $allowedStatuses);
            }
        } else {
            $query->whereIn('status', $allowedStatuses);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', (string) $request->input('kategori'));
        }

        return response()->json([
            'data' => $query->paginate(20),
        ]);
    }

    public function feedShow(Request $request, Laporan $laporan)
    {
        // Konsisten dengan feed: hanya boleh lihat laporan yang sudah diproses/disetujui atau selesai.
        if (!in_array($laporan->status, ['diproses', 'selesai'], true)) {
            return response()->json(['message' => 'Not Found.'], 404);
        }

        $laporan->load([
            'user:id,name',
            'tanggapans.admin:id,name',
        ])->loadCount('tanggapans');

        return response()->json([
            'data' => $laporan,
        ]);
    }

    public function index(Request $request)
    {
        $query = Laporan::query()
            ->with(['user:id,name,email'])
            ->withCount('tanggapans')
            ->orderByDesc('id');

        $user = $request->user();
        if (($user->role ?? 'warga') === 'warga') {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', (string) $request->input('kategori'));
        }

        return response()->json([
            'data' => $query->paginate(20),
        ]);
    }

    public function show(Request $request, Laporan $laporan)
    {
        $user = $request->user();
        if (($user->role ?? 'warga') === 'warga' && $laporan->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $laporan->load([
            'user:id,name,email',
            'tanggapans.admin:id,name,email',
        ]);

        return response()->json([
            'data' => $laporan,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string'],
            'kategori' => ['required', 'string', 'max:100'],
            'lokasi' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'max:30'],
            'foto' => ['required', 'file', 'image', 'max:4096'],
        ]);

        $fotoPath = $request->file('foto')->store('laporans', 'public');
        if (!Storage::disk('public')->exists($fotoPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan foto. Silakan coba lagi.',
                'data' => null,
            ], 500);
        }

        $laporan = Laporan::create([
            'user_id' => $request->user()->id,
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'],
            'kategori' => $validated['kategori'],
            'lokasi' => $validated['lokasi'],
            'no_hp' => $validated['no_hp'],
            'foto' => $fotoPath,
            'status' => 'menunggu',
            'kode_token' => Str::uuid()->toString(),
        ]);

        return response()->json([
            'data' => $laporan,
        ], 201);
    }

    public function update(Request $request, Laporan $laporan)
    {
        $user = $request->user();
        if (($user->role ?? 'warga') !== 'warga' || $laporan->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($laporan->status !== 'menunggu') {
            return response()->json([
                'message' => 'Laporan tidak bisa diubah setelah diproses.',
            ], 422);
        }

        $validated = $request->validate([
            'judul' => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi' => ['sometimes', 'required', 'string'],
            'kategori' => ['sometimes', 'required', 'string', 'max:100'],
            'lokasi' => ['sometimes', 'required', 'string', 'max:255'],
            'no_hp' => ['sometimes', 'required', 'string', 'max:30'],
        ]);

        if ($request->hasFile('foto')) {
            $request->validate([
                'foto' => ['file', 'image', 'max:4096'],
            ]);

            $newPath = $request->file('foto')->store('laporans', 'public');
            if (!Storage::disk('public')->exists($newPath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan foto baru. Silakan coba lagi.',
                    'data' => null,
                ], 500);
            }

            if ($laporan->foto) {
                Storage::disk('public')->delete($laporan->foto);
            }

            $laporan->foto = $newPath;
        } elseif ($request->filled('foto')) {
            $request->validate([
                'foto' => ['string', 'max:255'],
            ]);
            $laporan->foto = (string) $request->input('foto');
        }

        $laporan->fill($validated);
        $laporan->save();

        return response()->json([
            'data' => $laporan,
        ]);
    }

    public function destroy(Request $request, Laporan $laporan)
    {
        $user = $request->user();
        if (($user->role ?? 'warga') !== 'warga' || $laporan->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($laporan->status !== 'menunggu') {
            return response()->json(['message' => 'Laporan tidak bisa dihapus setelah diproses.'], 422);
        }

        $laporan->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }

    public function updateStatus(Request $request, Laporan $laporan)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu,diproses,selesai,ditolak'],
            // Admin wajib menulis tanggapan saat mengubah status selain "menunggu".
            'isi_tanggapan' => ['required_unless:status,menunggu', 'string'],
        ]);

        DB::transaction(function () use ($request, $laporan, $validated) {
            $laporan->status = $validated['status'];
            $laporan->save();

            if ($validated['status'] !== 'menunggu') {
                Tanggapan::create([
                    'laporan_id' => $laporan->id,
                    'admin_id' => $request->user()->id,
                    'isi_tanggapan' => (string) $validated['isi_tanggapan'],
                ]);
            }
        });

        $laporan->load([
            'user:id,name,email',
            'tanggapans.admin:id,name,email',
        ])->loadCount('tanggapans');

        return response()->json([
            'data' => $laporan,
        ]);
    }
}
