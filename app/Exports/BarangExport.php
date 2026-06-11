<?php

namespace App\Exports;

use App\Models\Barang;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BarangExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    public function collection()
    {
        return Barang::orderBy('nama_barang')->get()->map(fn ($b, $i) => [
            'no'          => $i + 1,
            'nama_barang' => $b->nama_barang,
            'stok'        => $b->stok,
            'satuan'      => $b->satuan,
            'keterangan'  => $b->keterangan,
        ]);
    }

    public function headings(): array
    {
        return ['No', 'Nama Barang', 'Stok', 'Satuan', 'Keterangan'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF1B5E20']],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }
}
