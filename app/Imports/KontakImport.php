<?php

namespace App\Imports;

use App\Models\Kontak;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class KontakImport implements ToModel, WithHeadingRow, WithValidation, WithChunkReading, SkipsEmptyRows
{
    public function model(array $row): Kontak
    {
        return new Kontak([
            'nama'       => $row['nama'],
            'nomor_hp'   => $row['nomor_hp'] ?? null,
            'alamat'     => $row['alamat'] ?? null,
            'tipe'       => strtolower($row['tipe'] ?? 'buyer'),
            'keterangan' => $row['keterangan'] ?? null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|max:255',
            'tipe' => 'required|in:supplier,buyer,keduanya',
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'nama.required' => 'Kolom nama wajib diisi.',
            'tipe.required' => 'Kolom tipe wajib diisi.',
            'tipe.in'       => 'Kolom tipe harus berisi: supplier, buyer, atau keduanya.',
        ];
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
