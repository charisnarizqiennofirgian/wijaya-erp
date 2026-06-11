<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE penjualans MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris','kasbon','hutang') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE penjualans MODIFY COLUMN metode_bayar ENUM('cash','transfer','qris','kasbon') NOT NULL");
    }
};
