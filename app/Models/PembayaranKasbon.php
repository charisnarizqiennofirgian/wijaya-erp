<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranKasbon extends Model
{
    protected $fillable = ['kasbon_id', 'penjualan_id', 'pembelian_id', 'jumlah_bayar', 'keterangan', 'tanggal_bayar'];

    protected $casts = [
        'jumlah_bayar'  => 'float',
        'tanggal_bayar' => 'date:Y-m-d',
    ];

    public function kasbon(): BelongsTo
    {
        return $this->belongsTo(Kasbon::class);
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class);
    }
}
