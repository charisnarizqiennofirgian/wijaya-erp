<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_kasbons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasbon_id')->constrained()->cascadeOnDelete();
            $table->decimal('jumlah_bayar', 15, 2);
            $table->text('keterangan')->nullable();
            $table->date('tanggal_bayar');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_kasbons');
    }
};
