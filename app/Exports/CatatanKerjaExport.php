<?php

namespace App\Exports;

use App\Models\CatatanKerja;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CatatanKerjaExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    public function __construct(private array $filters = []) {}

    public function collection()
    {
        $rows = CatatanKerja::query()
            ->when($this->filters['search'] ?? null, fn ($q, $s) => $q->where('nama_karyawan', 'like', "%{$s}%"))
            ->when($this->filters['dari']   ?? null, fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($this->filters['sampai'] ?? null, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get();

        $mapped = $rows->map(fn ($r, $i) => [
            'no'              => $i + 1,
            'nama_karyawan'   => $r->nama_karyawan,
            'tanggal'         => $r->tanggal->format('d/m/Y'),
            'jenis_pekerjaan' => $r->jenis_pekerjaan,
            'nominal'         => $r->nominal,
            'keterangan'      => $r->keterangan,
        ]);

        // Baris total di akhir
        $mapped->push([
            'no'              => '',
            'nama_karyawan'   => '',
            'tanggal'         => '',
            'jenis_pekerjaan' => 'TOTAL',
            'nominal'         => $rows->sum('nominal'),
            'keterangan'      => '',
        ]);

        return $mapped;
    }

    public function headings(): array
    {
        return ['No', 'Nama Karyawan', 'Tanggal', 'Jenis Pekerjaan', 'Nominal (Rp)', 'Keterangan'];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestRow();
        return [
            1        => [
                'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF1B5E20']],
                'alignment' => ['horizontal' => 'center'],
            ],
            $lastRow => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FFE8F5E9']],
            ],
        ];
    }
}
