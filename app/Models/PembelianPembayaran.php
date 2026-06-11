<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembelianPembayaran extends Model
{
    protected $fillable = ['pembelian_id', 'metode', 'jumlah'];

    protected $casts = ['jumlah' => 'float'];

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class);
    }
}
