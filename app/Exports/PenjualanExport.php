<?php

namespace App\Exports;

use App\Models\Penjualan;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PenjualanExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    public function __construct(private array $filters = []) {}

    public function collection()
    {
        return Penjualan::with('kontak')
            ->when($this->filters['search']       ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('nomor_faktur', 'like', "%{$s}%")->orWhereHas('kontak', fn ($q) => $q->where('nama', 'like', "%{$s}%"))))
            ->when($this->filters['metode_bayar'] ?? null, fn ($q, $m) => $q->where('metode_bayar', $m))
            ->when($this->filters['dari']         ?? null, fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($this->filters['sampai']       ?? null, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get()
            ->map(fn ($p, $i) => [
                'no'           => $i + 1,
                'nomor_faktur' => $p->nomor_faktur,
                'tanggal'      => $p->tanggal->format('d/m/Y'),
                'buyer'        => $p->kontak->nama,
                'metode_bayar' => strtoupper($p->metode_bayar),
                'total'        => $p->total,
                'keterangan'   => $p->keterangan,
            ]);
    }

    public function headings(): array
    {
        return ['No', 'Nomor Faktur', 'Tanggal', 'Buyer', 'Metode Bayar', 'Total (Rp)', 'Keterangan'];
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
