<?php

namespace App\Exports;

use App\Models\Pengeluaran;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PengeluaranExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithEvents
{
    private Collection $rows;
    private Collection $rekap;

    private const NAMA_BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function __construct(array $filters = [])
    {
        $build = fn () => Pengeluaran::query()
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('kategori',   'like', "%{$s}%")
                ->orWhere('keterangan', 'like', "%{$s}%")
            ))
            ->when($filters['dari']   ?? null, fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($filters['sampai'] ?? null, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d));

        $this->rows = $build()->orderByDesc('tanggal')->orderByDesc('id')->get();

        $this->rekap = $build()
            ->selectRaw('YEAR(tanggal) as tahun, MONTH(tanggal) as bulan, COUNT(*) as jumlah, SUM(nominal) as total')
            ->groupByRaw('YEAR(tanggal), MONTH(tanggal)')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn ($r, $i) => [
            'no'         => $i + 1,
            'tanggal'    => $r->tanggal->format('d/m/Y'),
            'kategori'   => $r->kategori,
            'keterangan' => $r->keterangan,
            'nominal'    => $r->nominal,
        ]);
    }

    public function headings(): array
    {
        return ['No', 'Tanggal', 'Kategori', 'Keterangan', 'Nominal (Rp)'];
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

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $row   = $sheet->getHighestRow();

                // Baris total detail
                $row++;
                $sheet->setCellValue("D{$row}", 'TOTAL');
                $sheet->setCellValue("E{$row}", $this->rows->sum('nominal'));
                $sheet->getStyle("D{$row}:E{$row}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FFE8F5E9']],
                ]);

                // Pemisah + judul rekap
                $row += 2;
                $sheet->setCellValue("A{$row}", 'REKAP PER BULAN');
                $sheet->getStyle("A{$row}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FF1B5E20']],
                ]);

                // Header rekap
                $row++;
                foreach (['A' => 'Bulan', 'B' => 'Tahun', 'C' => 'Jml Transaksi', 'D' => 'Total (Rp)'] as $col => $label) {
                    $sheet->setCellValue("{$col}{$row}", $label);
                }
                $sheet->getStyle("A{$row}:D{$row}")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF2E7D32']],
                    'alignment' => ['horizontal' => 'center'],
                ]);

                // Baris rekap bulanan
                foreach ($this->rekap as $r) {
                    $row++;
                    $sheet->setCellValue("A{$row}", self::NAMA_BULAN[(int) $r->bulan] ?? $r->bulan);
                    $sheet->setCellValue("B{$row}", $r->tahun);
                    $sheet->setCellValue("C{$row}", $r->jumlah);
                    $sheet->setCellValue("D{$row}", $r->total);
                }

                // Baris grand total rekap
                $row++;
                $sheet->setCellValue("C{$row}", $this->rekap->sum('jumlah'));
                $sheet->setCellValue("D{$row}", $this->rekap->sum('total'));
                $sheet->getStyle("A{$row}:D{$row}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FFE8F5E9']],
                ]);
            },
        ];
    }
}
