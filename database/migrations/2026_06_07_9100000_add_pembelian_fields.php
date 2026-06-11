<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('pembelians', 'metode_bayar')) {
            DB::statement("ALTER TABLE pembelians MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris','kasbon','hutang','dp') NOT NULL");
        }

        if (!Schema::hasColumn('pembelians', 'kasbon_potongan')) {
            Schema::table('pembelians', function (Blueprint $table) {
                $table->decimal('kasbon_potongan', 15, 2)->nullable()->after('total');
            });
        }
        if (!Schema::hasColumn('pembelians', 'dp_jumlah')) {
            Schema::table('pembelians', function (Blueprint $table) {
                $table->decimal('dp_jumlah', 15, 2)->nullable()->after('kasbon_potongan');
            });
        }
        if (!Schema::hasColumn('pembelians', 'tujuan_kas')) {
            Schema::table('pembelians', function (Blueprint $table) {
                $table->enum('tujuan_kas', ['kasir', 'brankas'])->nullable()->after('dp_jumlah');
            });
        }

        if (!Schema::hasColumn('pembayaran_kasbons', 'pembelian_id')) {
            Schema::table('pembayaran_kasbons', function (Blueprint $table) {
                $table->unsignedBigInteger('pembelian_id')->nullable()->after('kasbon_id');
                $table->foreign('pembelian_id')->references('id')->on('pembelians')->nullOnDelete();
            });
        }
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
