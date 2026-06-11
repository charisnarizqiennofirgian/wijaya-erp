<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kontak extends Model
{
    protected $fillable = ['nama', 'nomor_hp', 'alamat', 'tipe', 'keterangan'];
}
