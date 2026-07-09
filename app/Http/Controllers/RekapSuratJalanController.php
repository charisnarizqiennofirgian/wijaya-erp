<?php

namespace App\Http\Controllers;

use App\Exports\RekapSuratJalanExport;
use App\Imports\RekapSuratJalanImport;
use App\Models\RekapSuratJalan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RekapSuratJalanController extends Controller
{
    public function index(Request $request)
    {
        $rekaps = RekapSuratJalan::query()
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($q2) use ($request) {
                    $q2->where('nama_gudang', 'like', "%{$request->search}%")
                        ->orWhere('pemilik_kontrak', 'like', "%{$request->search}%")
                        ->orWhere('truk', 'like', "%{$request->search}%");
                });
            })
            ->when($request->status_kontrak, fn ($q) => $q->where('status_kontrak', $request->status_kontrak))
            ->when($request->nama_gudang, fn ($q) => $q->where('nama_gudang', $request->nama_gudang))
            ->when($request->bulan, fn ($q) => $q->whereMonth('tgl_masuk', $request->bulan))
            ->when($request->tahun, fn ($q) => $q->whereYear('tgl_masuk', $request->tahun))
            ->orderByDesc('tgl_masuk')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('RekapSuratJalan/Index', [
            'rekaps'         => $rekaps,
            'filters'        => $request->only('search', 'status_kontrak', 'nama_gudang', 'bulan', 'tahun'),
            'statusList'     => RekapSuratJalan::STATUS_KONTRAK_LIST,
            'namaGudangList' => RekapSuratJalan::query()->select('nama_gudang')->distinct()->orderBy('nama_gudang')->pluck('nama_gudang'),
        ]);
    }

    public function create()
    {
        return Inertia::render('RekapSuratJalan/Form', [
            'mode'       => 'create',
            'rekap'      => null,
            'statusList' => RekapSuratJalan::STATUS_KONTRAK_LIST,
        ]);
    }

    public function edit(RekapSuratJalan $rekapSuratJalan)
    {
        return Inertia::render('RekapSuratJalan/Form', [
            'mode'       => 'edit',
            'rekap'      => $rekapSuratJalan,
            'statusList' => RekapSuratJalan::STATUS_KONTRAK_LIST,
        ]);
    }

    public function store(Request $request)
    {
        $data = RekapSuratJalan::hitungOtomatis($this->validateData($request));

        DB::transaction(fn () => RekapSuratJalan::create($data));

        return redirect()->route('rekap-surat-jalan.index')->with('success', 'Rekap surat jalan berhasil ditambahkan.');
    }

    public function update(Request $request, RekapSuratJalan $rekapSuratJalan)
    {
        $data = RekapSuratJalan::hitungOtomatis($this->validateData($request));

        DB::transaction(fn () => $rekapSuratJalan->update($data));

        return redirect()->route('rekap-surat-jalan.index')->with('success', 'Rekap surat jalan berhasil diperbarui.');
    }

    public function destroy(RekapSuratJalan $rekapSuratJalan)
    {
        DB::transaction(fn () => $rekapSuratJalan->delete());

        return back()->with('success', 'Rekap surat jalan berhasil dihapus.');
    }

    public function export()
    {
        return Excel::download(new RekapSuratJalanExport, 'rekap-surat-jalan-' . now()->format('Ymd') . '.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120']);

        $import = new RekapSuratJalanImport;
        Excel::import($import, $request->file('file'));

        $msg = "Berhasil import {$import->imported} data rekap surat jalan.";
        if ($import->skipped > 0) {
            $msg .= " {$import->skipped} baris dilewati (nama_gudang/status_kontrak kosong).";
        }

        return back()->with('success', $msg);
    }

    public function template()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Rekap Surat Jalan');

        $headers = [
            'fp', 'nama_gudang', 'status_kontrak', 'batas_kontrak', 'total_kontrak_kg',
            'wap_basis', 'suplaayer_basis', 'pemilik_kontrak', 'kontrak_suplaayer_kg', 'tgl_masuk',
            'truk', 'kuantiti_awal', 'kuantiti_akhir', 'rend', 'sisa_kontrak',
            'urutan_pengisian', 'harga_jual', 'tambahan_harga', 'dana_masuk',
            'harga_suplaayer', 'komisi_surjal',
        ];

        foreach ($headers as $col => $header) {
            $cell = $this->columnLetter($col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF1B5E20']],
            ]);
            $sheet->getColumnDimensionByColumn($col + 1)->setWidth(20);
        }

        $example = [
            'FP-001', 'LDC', 'KONTRAK', '2026-12-31', 100000,
            15000, 14500, 'Budi Santoso', 95000, '2026-07-01',
            'B 1234 XYZ', 1000, 950, 0.869, 5000,
            '1', 15200, 50000, 14000000,
            14800, 100000,
        ];
        foreach ($example as $c => $val) {
            $sheet->setCellValue($this->columnLetter($c) . '2', $val);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'template-import-rekap-surat-jalan.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $index += 1;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - $mod, 26);
        }

        return $letter;
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            // Rekap Kontrak WAP
            'fp'                   => 'nullable|string|max:255',
            'nama_gudang'          => 'required|string|max:255',
            'status_kontrak'       => 'required|string|in:' . implode(',', RekapSuratJalan::STATUS_KONTRAK_LIST),
            'batas_kontrak'        => 'nullable|date',
            'total_kontrak_kg'     => 'nullable|numeric|min:0',
            'wap_basis'            => 'nullable|numeric|min:0',
            'suplaayer_basis'      => 'nullable|numeric|min:0',
            'pemilik_kontrak'      => 'nullable|string|max:255',
            'kontrak_suplaayer_kg' => 'nullable|numeric|min:0',
            'tgl_masuk'            => 'nullable|date',
            'truk'                 => 'nullable|string|max:255',
            'kuantiti_awal'        => 'nullable|numeric|min:0',
            'kuantiti_akhir'       => 'nullable|numeric|min:0',
            'rend'                 => 'nullable|numeric|min:0',
            'sisa_kontrak'         => 'nullable|numeric|min:0',
            // Rekap Dana
            'urutan_pengisian'     => 'nullable|string|max:255',
            'harga_jual'           => 'nullable|numeric|min:0',
            'tambahan_harga'       => 'nullable|numeric',
            'dana_masuk'           => 'nullable|numeric|min:0',
            // Rekap Surat Jalan
            'harga_suplaayer'      => 'nullable|numeric|min:0',
            'komisi_surjal'        => 'nullable|numeric',
        ]);
    }
}
