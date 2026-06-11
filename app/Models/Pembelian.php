<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembelian extends Model
{
    protected $fillable = ['nomor_faktur', 'tanggal', 'kontak_id', 'keterangan', 'total'];

    protected $casts = ['tanggal' => 'date:Y-m-d', 'total' => 'float'];

    public function kontak(): BelongsTo
    {
        return $this->belongsTo(Kontak::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PembelianDetail::class)->orderBy('id');
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(PembelianPembayaran::class)->orderBy('id');
    }
}
