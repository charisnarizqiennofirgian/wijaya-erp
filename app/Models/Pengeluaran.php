<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengeluaran extends Model
{
    protected $fillable = ['catatan_kerja_id', 'tanggal', 'kategori', 'keterangan', 'nominal'];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'nominal' => 'float',
    ];
}
