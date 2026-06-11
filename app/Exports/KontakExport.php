<?php

namespace App\Exports;

use App\Models\Kontak;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KontakExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    public function collection()
    {
        return Kontak::orderBy('nama')->get()->map(fn ($k, $i) => [
            'no'         => $i + 1,
            'nama'       => $k->nama,
            'nomor_hp'   => $k->nomor_hp,
            'alamat'     => $k->alamat,
            'tipe'       => $k->tipe,
            'keterangan' => $k->keterangan,
        ]);
    }

    public function headings(): array
    {
        return ['No', 'Nama', 'Nomor HP', 'Alamat', 'Tipe', 'Keterangan'];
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
