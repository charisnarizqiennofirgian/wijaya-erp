<?php

namespace App\Exports;

use App\Models\RekapSuratJalan;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\FromCollection;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapSuratJalanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnFormatting, WithEvents, ShouldAutoSize
{
    // Batas kolom per grup (huruf kolom Excel), dipakai untuk merge + warna header level 1.
    private const GROUP_KONTRAK = 'A1:Q1';
    private const GROUP_DANA = 'R1:Y1';
    private const GROUP_SURJAL = 'Z1:AD1';

    public function collection()
    {
        return RekapSuratJalan::orderByDesc('tgl_masuk')->get();
    }

    public function map($r): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $r->fp,
            $r->nama_gudang,
            $r->status_kontrak,
            $r->batas_kontrak,
            $r->total_kontrak_kg,
            $r->wap_basis,
            $r->suplaayer_basis,
            $r->pemilik_kontrak,
            $r->kontrak_suplaayer_kg,
            $r->tgl_masuk,
            $r->truk,
            $r->kuantiti_awal,
            $r->kuantiti_akhir,
            $r->susut,
            $r->rend,
            $r->sisa_kontrak,
            $r->urutan_pengisian,
            $r->harga_jual,
            $r->total_penjualan,
            $r->pajak,
            $r->tambahan_harga,
            $r->jumlah_dana,
            $r->dana_masuk,
            $r->selisih_dana,
            $r->harga_suplaayer,
            $r->komisi_surjal,
            $r->laba_rugi_basis,
            $r->total_laba_rugi_basis,
            $r->laba_total,
        ];
    }

    public function headings(): array
    {
        $kontrak = 'REKAP KONTRAK WAP';
        $dana = 'REKAP DANA';
        $surjal = 'REKAP SURAT JALAN';

        return [
            // Level 1: group header (nanti di-merge per grup lewat AfterSheet)
            [
                $kontrak, $kontrak, $kontrak, $kontrak, $kontrak, $kontrak, $kontrak, $kontrak, $kontrak,
                $kontrak, $kontrak, $kontrak, $kontrak, $kontrak, $kontrak, $kontrak, $kontrak,
                $dana, $dana, $dana, $dana, $dana, $dana, $dana, $dana,
                $surjal, $surjal, $surjal, $surjal, $surjal,
            ],
            // Level 2: nama kolom
            [
                'No', 'FP', 'Nama Gudang', 'Status Kontrak', 'Batas Kontrak', 'Total Kontrak',
                'WAP Basis', 'Suplaayer Basis', 'Pemilik Kontrak', 'Kontrak Suplaayer', 'Tgl Masuk',
                'Truk', 'Kuantiti Awal', 'Kuantiti Akhir', 'Susut', 'Rend', 'Sisa Kontrak',
                'Urutan Pengisian', 'Harga Jual', 'Total Penjualan', 'Pajak', 'Tambahan Harga',
                'Jumlah Dana', 'Dana Masuk', 'Selisih Dana',
                'Harga Suplaayer', 'Komisi Surjal', 'Laba Rugi Basis', 'Total Laba Rugi Basis', 'Laba Total',
            ],
            // Level 3: satuan
            [
                '', '', '', '', '', 'Kg', 'Rp', 'Rp', '', 'Kg', '',
                '', 'Kg', 'Kg', 'Kg', '%', 'Kg',
                '', 'Rp', 'Rp', 'Rp', 'Rp', 'Rp', 'Rp', 'Rp',
                'Rp', 'Rp', 'Rp', 'Rp', 'Rp',
            ],
        ];
    }

    public function columnFormats(): array
    {
        $rp = '"Rp" #,##0';
        $kg = '#,##0.00';

        return [
            'F' => $kg, 'J' => $kg, 'M' => $kg, 'N' => $kg, 'O' => $kg, 'Q' => $kg,
            'P' => '0.0000"%"',
            'G' => $rp, 'H' => $rp,
            'S' => $rp, 'T' => $rp, 'U' => $rp, 'V' => $rp, 'W' => $rp, 'X' => $rp, 'Y' => $rp,
            'Z' => $rp, 'AA' => $rp, 'AB' => $rp, 'AC' => $rp, 'AD' => $rp,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            2 => [
                'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF1B5E20']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            ],
            3 => [
                'font'      => ['italic' => true, 'color' => ['argb' => 'FF1B2E1C']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FFE8F5E9']],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->mergeCells(self::GROUP_KONTRAK);
                $sheet->mergeCells(self::GROUP_DANA);
                $sheet->mergeCells(self::GROUP_SURJAL);

                $groupStyle = [
                    'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 12],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ];

                $sheet->getStyle(self::GROUP_KONTRAK)->applyFromArray($groupStyle + [
                    'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF1B5E20']],
                ]);
                $sheet->getStyle(self::GROUP_DANA)->applyFromArray($groupStyle + [
                    'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF43A047']],
                ]);
                $sheet->getStyle(self::GROUP_SURJAL)->applyFromArray($groupStyle + [
                    'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF2E7D32']],
                ]);

                $sheet->getRowDimension(1)->setRowHeight(22);
                $sheet->freezePane('E4');
            },
        ];
    }
}
