<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembelianDetail extends Model
{
    protected $fillable = [
        'pembelian_id', 'barang_id', 'nama_barang',
        'jumlah', 'satuan', 'harga_satuan', 'subtotal',
    ];

    protected $casts = [
        'jumlah'       => 'float',
        'harga_satuan' => 'float',
        'subtotal'     => 'float',
    ];

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }
}
