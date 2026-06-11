<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BarangTemplateExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['Pupuk NPK', 100, 'kg', 'Pupuk untuk tanaman padi'],
            ['Pestisida Roundup', 50, 'liter', ''],
            ['Benih Padi IR64', 200, 'kg', 'Benih unggul varietas IR64'],
        ];
    }

    public function headings(): array
    {
        return ['nama_barang', 'stok', 'satuan', 'keterangan'];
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
