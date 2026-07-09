<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_surat_jalans', function (Blueprint $table) {
            $table->id();

            // -- Rekap Kontrak WAP --
            $table->string('fp')->nullable();
            $table->string('nama_gudang');
            $table->string('status_kontrak');
            $table->date('batas_kontrak')->nullable();
            $table->decimal('total_kontrak_kg', 15, 2)->nullable();
            $table->decimal('wap_basis', 15, 2)->nullable();
            $table->decimal('suplaayer_basis', 15, 2)->nullable();
            $table->string('pemilik_kontrak')->nullable();
            $table->decimal('kontrak_suplaayer_kg', 15, 2)->nullable();
            $table->date('tgl_masuk')->nullable();
            $table->string('truk')->nullable();
            $table->decimal('kuantiti_awal', 15, 2)->nullable();
            $table->decimal('kuantiti_akhir', 15, 2)->nullable();
            $table->decimal('susut', 15, 2)->nullable();
            $table->decimal('rend', 8, 4)->nullable();
            $table->decimal('sisa_kontrak', 15, 2)->nullable();

            // -- Rekap Dana --
            $table->string('urutan_pengisian')->nullable();
            $table->decimal('harga_jual', 15, 2)->nullable();
            $table->decimal('total_penjualan', 15, 2)->nullable();
            $table->decimal('pajak', 15, 2)->nullable();
            $table->decimal('tambahan_harga', 15, 2)->nullable();
            $table->decimal('jumlah_dana', 15, 2)->nullable();
            $table->decimal('dana_masuk', 15, 2)->nullable();
            $table->decimal('selisih_dana', 15, 2)->nullable();

            // -- Rekap Surat Jalan --
            $table->decimal('harga_suplaayer', 15, 2)->nullable();
            $table->decimal('komisi_surjal', 15, 2)->nullable();
            $table->decimal('laba_rugi_basis', 15, 2)->nullable();
            $table->decimal('total_laba_rugi_basis', 15, 2)->nullable();
            $table->decimal('laba_total', 15, 2)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_surat_jalans');
    }
};
