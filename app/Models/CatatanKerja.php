<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanKerja extends Model
{
    protected $fillable = ['nama_karyawan', 'tanggal', 'jenis_pekerjaan', 'nominal', 'keterangan'];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'nominal' => 'float',
    ];
}
