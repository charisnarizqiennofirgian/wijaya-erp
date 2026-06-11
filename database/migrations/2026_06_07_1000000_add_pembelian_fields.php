<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend enum pembelians.metode_bayar → tambah 'hutang','dp'
        DB::statement("ALTER TABLE pembelians MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris','kasbon','hutang','dp') NOT NULL");

        // 2. Kolom baru di pembelians
        Schema::table('pembelians', function (Blueprint $table) {
            $table->decimal('kasbon_potongan', 15, 2)->nullable()->after('total');
            $table->decimal('dp_jumlah', 15, 2)->nullable()->after('kasbon_potongan');
            $table->enum('tujuan_kas', ['kasir', 'brankas'])->nullable()->after('dp_jumlah');
        });

        // 3. Tambah pembelian_id di pembayaran_kasbons
        Schema::table('pembayaran_kasbons', function (Blueprint $table) {
            $table->unsignedBigInteger('pembelian_id')->nullable()->after('penjualan_id');
            $table->foreign('pembelian_id')->references('id')->on('pembelians')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_kasbons', function (Blueprint $table) {
            $table->dropForeign(['pembelian_id']);
            $table->dropColumn('pembelian_id');
        });

        Schema::table('pembelians', function (Blueprint $table) {
            $table->dropColumn(['kasbon_potongan', 'dp_jumlah', 'tujuan_kas']);
        });

        DB::statement("ALTER TABLE pembelians MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris','kasbon') NOT NULL");
    }
};
