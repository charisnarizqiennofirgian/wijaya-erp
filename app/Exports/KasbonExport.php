<?php

namespace App\Exports;

use App\Models\Kasbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KasbonExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    public function collection()
    {
        return Kasbon::orderBy('nama')->get()->map(fn ($k, $i) => [
            'no'           => $i + 1,
            'nama'         => $k->nama,
            'keterangan'   => $k->keterangan,
            'total_kasbon' => $k->total_kasbon,
            'total_bayar'  => $k->total_bayar,
            'sisa'         => $k->sisa,
            'status'       => $k->sisa <= 0 ? 'LUNAS' : 'BELUM LUNAS',
        ]);
    }

    public function headings(): array
    {
        return ['No', 'Nama', 'Keterangan', 'Total Kasbon', 'Total Bayar', 'Sisa Hutang', 'Status'];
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
