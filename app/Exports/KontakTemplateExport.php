<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KontakTemplateExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['PT Maju Bersama', '081234567890', 'Jl. Raya No. 1, Semarang', 'supplier', 'Supplier pupuk'],
            ['Toko Agro Jaya', '082345678901', 'Jl. Pasar No. 5, Demak', 'buyer', ''],
            ['CV Tani Makmur', '083456789012', 'Jl. Sawah No. 10, Kendal', 'keduanya', 'Supplier sekaligus buyer'],
        ];
    }

    public function headings(): array
    {
        return ['nama', 'nomor_hp', 'alamat', 'tipe', 'keterangan'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF2E7D32']],
            ],
        ];
    }
}
