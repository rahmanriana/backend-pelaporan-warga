<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Laporan extends Model
{
    use HasFactory;

    protected $appends = [
        'foto_url',
    ];

    protected $fillable = [
        'user_id',
        'judul',
        'deskripsi',
        'kategori',
        'lokasi',
        'no_hp',
        'foto',
        'status',
        'kode_token',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tanggapans()
    {
        return $this->hasMany(Tanggapan::class);
    }

    public function getFotoUrlAttribute(): ?string
    {
        if (!$this->foto) {
            return null;
        }

        // Jika yang tersimpan memang sudah URL penuh.
        if (Str::startsWith($this->foto, ['http://', 'https://'])) {
            return $this->foto;
        }

        // Jika file tidak ada lagi di storage, jangan kembalikan URL yang akan 404.
        // (mis. file terhapus manual / storage tidak sinkron dengan DB)
        $path = ltrim($this->foto, '/');
        $diskPath = Str::startsWith($path, 'storage/') ? Str::after($path, 'storage/') : $path;
        if (!Storage::disk('public')->exists($diskPath)) {
            return null;
        }

        // Prefer origin dari request aktif (mis. http://192.168.x.x:8000)
        // supaya foto bisa dibuka dari HP, tanpa harus mengandalkan APP_URL.
        try {
            $origin = request()->getSchemeAndHttpHost();
        } catch (\Throwable $e) {
            $origin = rtrim((string) config('app.url'), '/');
        }

        $relativePath = Str::startsWith($path, 'storage/') ? '/' . $path : '/storage/' . $path;

        return rtrim((string) $origin, '/') . $relativePath;
    }
}
