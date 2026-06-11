<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pembelian_pembayarans')) {
            Schema::create('pembelian_pembayarans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pembelian_id')->constrained()->cascadeOnDelete();
                $table->enum('metode', ['cash', 'transfer', 'qris', 'kasbon', 'kasir', 'brankas']);
                $table->decimal('jumlah', 15, 2);
                $table->timestamps();
            });
        }

        Schema::table('pembelians', function (Blueprint $table) {
            $toDrop = collect(['metode_bayar', 'tujuan_kas', 'kasbon_potongan', 'dp_jumlah', 'dp_lunas'])
                ->filter(fn($col) => Schema::hasColumn('pembelians', $col))
                ->values()->all();
            if ($toDrop) {
                $table->dropColumn($toDrop);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembelian_pembayarans');

        Schema::table('pembelians', function (Blueprint $table) {
            $table->string('metode_bayar')->default('cash')->after('kontak_id');
            $table->enum('tujuan_kas', ['kasir', 'brankas'])->nullable()->after('metode_bayar');
            $table->decimal('kasbon_potongan', 15, 2)->default(0)->after('total');
            $table->decimal('dp_jumlah', 15, 2)->nullable()->after('kasbon_potongan');
            $table->boolean('dp_lunas')->default(false)->after('dp_jumlah');
        });
    }
};
