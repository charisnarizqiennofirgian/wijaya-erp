<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_faktur', 30)->unique();
            $table->date('tanggal')->index();
            $table->foreignId('kontak_id')->constrained('kontaks')->restrictOnDelete();
            $table->enum('metode_bayar', ['cash', 'transfer', 'qris']);
            $table->text('keterangan')->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualans');
    }
};
