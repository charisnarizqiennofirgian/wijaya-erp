<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekapSuratJalan extends Model
{
    public const STATUS_KONTRAK_LIST = ['KONTRAK', 'NON KONTRAK', 'CTR', 'NON CTR'];

    protected $table = 'rekap_surat_jalans';

    protected $fillable = [
        // Rekap Kontrak WAP
        'fp',
        'nama_gudang',
        'status_kontrak',
        'batas_kontrak',
        'total_kontrak_kg',
        'wap_basis',
        'suplaayer_basis',
        'pemilik_kontrak',
        'kontrak_suplaayer_kg',
        'tgl_masuk',
        'truk',
        'kuantiti_awal',
        'kuantiti_akhir',
        'susut',
        'rend',
        'sisa_kontrak',
        // Rekap Dana
        'urutan_pengisian',
        'harga_jual',
        'total_penjualan',
        'pajak',
        'tambahan_harga',
        'jumlah_dana',
        'dana_masuk',
        'selisih_dana',
        // Rekap Surat Jalan
        'harga_suplaayer',
        'komisi_surjal',
        'laba_rugi_basis',
        'total_laba_rugi_basis',
        'laba_total',
    ];

    protected $casts = [
        'batas_kontrak'          => 'date:Y-m-d',
        'tgl_masuk'              => 'date:Y-m-d',
        'total_kontrak_kg'       => 'float',
        'wap_basis'              => 'float',
        'suplaayer_basis'        => 'float',
        'kontrak_suplaayer_kg'   => 'float',
        'kuantiti_awal'          => 'float',
        'kuantiti_akhir'         => 'float',
        'susut'                  => 'float',
        'rend'                   => 'float',
        'sisa_kontrak'           => 'float',
        'harga_jual'             => 'float',
        'total_penjualan'        => 'float',
        'pajak'                  => 'float',
        'tambahan_harga'         => 'float',
        'jumlah_dana'            => 'float',
        'dana_masuk'             => 'float',
        'selisih_dana'           => 'float',
        'harga_suplaayer'        => 'float',
        'komisi_surjal'          => 'float',
        'laba_rugi_basis'        => 'float',
        'total_laba_rugi_basis'  => 'float',
        'laba_total'             => 'float',
    ];

    /**
     * Hitung ulang semua kolom auto dari nilai input mentah di $data.
     * Dipakai bareng oleh Controller (store/update) dan Import supaya rumus konsisten
     * di satu tempat saja. Nilai kolom auto yang mungkin terbawa dari client diabaikan.
     */
    public static function hitungOtomatis(array $data): array
    {
        $awal = $data['kuantiti_awal'] ?? null;
        $akhir = $data['kuantiti_akhir'] ?? null;
        $hargaJual = $data['harga_jual'] ?? null;
        $hargaSuplaayer = $data['harga_suplaayer'] ?? null;
        $tambahanHarga = $data['tambahan_harga'] ?? 0;
        $danaMasuk = $data['dana_masuk'] ?? null;
        $komisiSurjal = $data['komisi_surjal'] ?? 0;

        $susut = ($awal !== null && $akhir !== null) ? round($awal - $akhir, 2) : null;

        $totalPenjualan = ($hargaJual !== null && $akhir !== null) ? round($hargaJual * $akhir, 2) : null;
        $pajak = $totalPenjualan !== null ? round($totalPenjualan * 0.0025, 2) : null;
        $jumlahDana = ($totalPenjualan !== null && $pajak !== null)
            ? round($totalPenjualan - $pajak + $tambahanHarga, 2)
            : null;
        $selisihDana = ($jumlahDana !== null && $danaMasuk !== null) ? round($jumlahDana - $danaMasuk, 2) : null;

        $labaRugiBasis = ($hargaJual !== null && $hargaSuplaayer !== null) ? round($hargaJual - $hargaSuplaayer, 2) : null;
        $totalLabaRugiBasis = ($labaRugiBasis !== null && $akhir !== null) ? round($labaRugiBasis * $akhir, 2) : null;
        $labaTotal = $totalLabaRugiBasis !== null ? round($totalLabaRugiBasis + $komisiSurjal, 2) : null;

        return array_merge($data, [
            'susut'                 => $susut,
            'total_penjualan'       => $totalPenjualan,
            'pajak'                 => $pajak,
            'jumlah_dana'           => $jumlahDana,
            'selisih_dana'          => $selisihDana,
            'laba_rugi_basis'       => $labaRugiBasis,
            'total_laba_rugi_basis' => $totalLabaRugiBasis,
            'laba_total'            => $labaTotal,
        ]);
    }
}
