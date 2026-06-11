<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kasbon extends Model
{
    protected $fillable = ['kontak_id', 'nama', 'keterangan', 'total_kasbon', 'total_bayar'];

    protected $casts = [
        'total_kasbon' => 'float',
        'total_bayar'  => 'float',
    ];

    protected $appends = ['sisa'];

    public function getSisaAttribute(): float
    {
        return round($this->total_kasbon - $this->total_bayar, 2);
    }

    public function kontak(): BelongsTo
    {
        return $this->belongsTo(Kontak::class);
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(PembayaranKasbon::class)->orderByDesc('tanggal_bayar')->orderByDesc('id');
    }
}
