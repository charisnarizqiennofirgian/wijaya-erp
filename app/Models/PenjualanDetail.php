<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenjualanDetail extends Model
{
    protected $fillable = [
        'penjualan_id', 'barang_id', 'nama_barang',
        'jumlah', 'satuan', 'harga_satuan', 'subtotal',
    ];

    protected $casts = [
        'jumlah'       => 'float',
        'harga_satuan' => 'float',
        'subtotal'     => 'float',
    ];

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }
}
