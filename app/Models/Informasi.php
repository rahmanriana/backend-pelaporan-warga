<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Informasi extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'judul',
        'isi',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
