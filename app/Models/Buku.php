<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Buku extends Model
{
    protected $fillable = [
        'judul',
        'pengarang',
        'penerbit',
        'tahun_terbit',
        'stok',
        'lokasi_rak',
        'foto',
        'kategori_id',
    ];

    public function kategori()
{
    return $this->belongsTo(Kategori::class);
}
}