<?php

namespace Database\Seeders;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Create a few small dummy images for demo (so feed can show photos).
        // Stored under storage/app/public/laporans and served via /storage/... link.
        $dummyPngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7WbqkAAAAASUVORK5CYII=';
        $dummyPngBytes = base64_decode($dummyPngBase64);

        $dummyFotoPaths = [
            'laporans/demo-1.png',
            'laporans/demo-2.png',
            'laporans/demo-3.png',
        ];

        foreach ($dummyFotoPaths as $path) {
            Storage::disk('public')->put($path, $dummyPngBytes);
        }

        // Reset data so the result is exactly 1 admin + 3 warga + 10 laporan.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('tanggapans')->truncate();
        DB::table('laporans')->truncate();
        DB::table('personal_access_tokens')->truncate();
        DB::table('password_resets')->truncate();
        DB::table('users')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        User::create([
            'name' => 'Admin Pelayanan',
            'email' => 'admin@mail.com',
            'no_hp' => '081200000001',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $namaWarga = [
            'Rizky Pratama',
            'Siti Aisyah',
            'Budi Santoso',
        ];

        $wargas = collect([1, 2, 3])->map(function (int $i) use ($namaWarga) {
            return User::create([
                'name' => $namaWarga[$i - 1],
                'email' => "warga{$i}@mail.com",
                'no_hp' => '08120000000' . $i,
                'password' => Hash::make('password123'),
                'role' => 'warga',
            ]);
        });

        $kategoris = ['Jalan Rusak', 'Sampah', 'Penerangan', 'Drainase', 'Polusi'];

        $lokasis = [
            'Kel. Sukamaju, RT 03/RW 01',
            'Jl. Merpati, dekat pos ronda',
            'Perumahan Melati, blok C',
            'Pasar Baru, area belakang',
            'Gang Mawar, samping mushola',
        ];

        $templateJudul = [
            'Tumpukan sampah menumpuk dan bau',
            'Drainase tersumbat, air meluap',
            'Lampu jalan mati sudah beberapa hari',
            'Jalan berlubang membahayakan pengendara',
            'Asap pembakaran sampah mengganggu warga',
        ];

        $templateDeskripsi = [
            'Mohon ditindaklanjuti karena mengganggu kenyamanan dan berpotensi menimbulkan penyakit.',
            'Saat hujan, air cepat naik dan masuk ke rumah warga sekitar.',
            'Area jadi gelap pada malam hari dan rawan kecelakaan/keamanan.',
            'Lubang cukup dalam, beberapa motor hampir jatuh saat lewat.',
            'Bau menyengat dan asap tebal, mohon penertiban atau solusi.',
        ];

        $statuses = ['menunggu', 'diproses', 'selesai', 'ditolak'];

        for ($i = 1; $i <= 10; $i++) {
            $warga = $wargas->random();

            $judul = $templateJudul[array_rand($templateJudul)];
            $deskripsi = $templateDeskripsi[array_rand($templateDeskripsi)];
            $kategori = $kategoris[array_rand($kategoris)];
            $lokasi = $lokasis[array_rand($lokasis)];

            // Photo is required (UI + backend). Always attach a dummy photo for demo data.
            $fotoPath = $dummyFotoPaths[array_rand($dummyFotoPaths)];

            Laporan::create([
                'user_id' => $warga->id,
                'judul' => $judul,
                'deskripsi' => $deskripsi,
                'kategori' => $kategori,
                'lokasi' => $lokasi,
                'no_hp' => '08' . str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT),
                'foto' => $fotoPath,
                'status' => $statuses[array_rand($statuses)],
                'kode_token' => (string) Str::uuid(),
            ]);
        }
    }
}
