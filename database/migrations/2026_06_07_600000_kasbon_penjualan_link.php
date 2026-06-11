<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. kasbons: link ke kontak (buyer)
        Schema::table('kasbons', function (Blueprint $table) {
            $table->foreignId('kontak_id')->nullable()->after('id')
                  ->constrained('kontaks')->nullOnDelete();
        });

        // 2. penjualans: simpan berapa yang dipotong dari kasbon
        Schema::table('penjualans', function (Blueprint $table) {
            $table->decimal('kasbon_potongan', 15, 2)->default(0)->after('total');
        });

        // 3. extend enum metode_bayar penjualan supaya bisa 'kasbon'
        DB::statement("ALTER TABLE penjualans MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris','kasbon') NOT NULL");

        // 4. pembayaran_kasbons: link ke penjualan yang memicunya
        Schema::table('pembayaran_kasbons', function (Blueprint $table) {
            $table->foreignId('penjualan_id')->nullable()->after('kasbon_id')
                  ->constrained('penjualans')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_kasbons', function (Blueprint $table) {
            $table->dropForeign(['penjualan_id']);
            $table->dropColumn('penjualan_id');
        });

        DB::statement("ALTER TABLE penjualans MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris') NOT NULL");

        Schema::table('penjualans', function (Blueprint $table) {
            $table->dropColumn('kasbon_potongan');
        });

        Schema::table('kasbons', function (Blueprint $table) {
            $table->dropForeign(['kontak_id']);
            $table->dropColumn('kontak_id');
        });
    }
};
