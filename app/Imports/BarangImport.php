<?php

namespace App\Imports;

use App\Models\Barang;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class BarangImport implements ToModel, WithHeadingRow, WithValidation, WithChunkReading, SkipsEmptyRows
{
    public function model(array $row): Barang
    {
        return new Barang([
            'nama_barang' => $row['nama_barang'],
            'stok'        => $row['stok'] ?? 0,
            'satuan'      => $row['satuan'],
            'keterangan'  => $row['keterangan'] ?? null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_barang' => 'required|string|max:255',
            'stok'        => 'required|numeric|min:0',
            'satuan'      => 'required|string|max:50',
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'nama_barang.required' => 'Kolom nama_barang wajib diisi.',
            'stok.required'        => 'Kolom stok wajib diisi.',
            'stok.numeric'         => 'Kolom stok harus berupa angka.',
            'satuan.required'      => 'Kolom satuan wajib diisi.',
        ];
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
