<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE penjualans MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris','kasbon','hutang','dp') NOT NULL");

        Schema::table('penjualans', function (Blueprint $table) {
            $table->decimal('dp_jumlah', 15, 2)->nullable()->after('kasbon_potongan');
        });
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->dropColumn('dp_jumlah');
        });
        DB::statement("ALTER TABLE penjualans MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris','kasbon','hutang') NOT NULL");
    }
};
