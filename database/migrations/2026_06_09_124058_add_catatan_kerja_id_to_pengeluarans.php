<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengeluarans', function (Blueprint $table) {
            $table->foreignId('catatan_kerja_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('catatan_kerjas')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengeluarans', function (Blueprint $table) {
            $table->dropForeign(['catatan_kerja_id']);
            $table->dropColumn('catatan_kerja_id');
        });
    }
};
