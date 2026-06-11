<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penjualans') && !Schema::hasColumn('penjualans', 'dp_lunas')) {
            Schema::table('penjualans', function (Blueprint $table) {
                $table->boolean('dp_lunas')->default(false)->after('tujuan_kas');
            });
        }
        if (!Schema::hasColumn('pembelians', 'dp_lunas')) {
            Schema::table('pembelians', function (Blueprint $table) {
                $table->boolean('dp_lunas')->default(false)->after('tujuan_kas');
            });
        }
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->dropColumn('dp_lunas');
        });
        Schema::table('pembelians', function (Blueprint $table) {
            $table->dropColumn('dp_lunas');
        });
    }
};
