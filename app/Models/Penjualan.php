<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penjualan extends Model
{
    protected $fillable = ['nomor_faktur', 'tanggal', 'kontak_id', 'metode_bayar', 'keterangan', 'total', 'kasbon_potongan', 'dp_jumlah', 'tujuan_kas', 'dp_lunas'];

    protected $casts = [
        'tanggal'         => 'date:Y-m-d',
        'total'           => 'float',
        'kasbon_potongan' => 'float',
        'dp_jumlah'       => 'float',
        'dp_lunas'        => 'boolean',
    ];

    public function kontak(): BelongsTo
    {
        return $this->belongsTo(Kontak::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PenjualanDetail::class)->orderBy('id');
    }
}
