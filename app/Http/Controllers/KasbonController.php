<?php

namespace App\Http\Controllers;

use App\Exports\KasbonExport;
use App\Imports\KasbonImport;
use App\Models\Kasbon;
use App\Models\Kontak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KasbonController extends Controller
{
    public function index(Request $request)
    {
        $kasbons = Kasbon::query()
            ->with(['pembayarans.pembelian.details', 'kontak'])
            ->when($request->search, fn ($q) => $q->where('nama', 'like', "%{$request->search}%"))
            ->when($request->status === 'aktif', fn ($q) => $q->whereRaw('total_kasbon > total_bayar'))
            ->when($request->status === 'lunas', fn ($q) => $q->whereRaw('total_kasbon <= total_bayar'))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        // Load penjualan sumber (transactions that added to kasbon) grouped by kontak_id.
        // Handled separately to avoid null kontak_id contamination in eager loading.
        $kontakIds = $kasbons->pluck('kontak_id')->filter()->unique()->values();
        $penjualanByKontak = [];
        if ($kontakIds->isNotEmpty()) {
            \App\Models\Penjualan::with('details')
                ->whereIn('kontak_id', $kontakIds)
                ->whereIn('metode_bayar', ['kasbon', 'hutang', 'dp'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
                ->each(function ($p) use (&$penjualanByKontak) {
                    $penjualanByKontak[$p->kontak_id][] = $p;
                });
        }
        $kasbons->each(function ($k) use ($penjualanByKontak) {
            $k->setAttribute('penjualan_sumber', collect($penjualanByKontak[$k->kontak_id] ?? [])->values()->toArray());
        });

        $kontaks = Kontak::orderBy('nama')->get(['id', 'nama', 'tipe']);

        return Inertia::render('Kasbon/Index', [
            'kasbons' => $kasbons,
            'kontaks' => $kontaks,
            'filters' => $request->only('search', 'status'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kontak_id'    => 'nullable|exists:kontaks,id',
            'nama'         => 'required|string|max:255',
            'total_kasbon' => 'required|numeric|min:0.01',
            'keterangan'   => 'nullable|string|max:1000',
        ]);

        DB::transaction(fn () => Kasbon::create(array_merge($data, ['total_bayar' => 0])));

        return back()->with('success', 'Kasbon berhasil ditambahkan.');
    }

    public function update(Request $request, Kasbon $kasbon)
    {
        $data = $request->validate([
            'kontak_id'    => 'nullable|exists:kontaks,id',
            'nama'         => 'required|string|max:255',
            'total_kasbon' => 'required|numeric|min:0.01',
            'keterangan'   => 'nullable|string|max:1000',
        ]);

        DB::transaction(fn () => $kasbon->update($data));

        return back()->with('success', 'Data kasbon berhasil diperbarui.');
    }

    public function bayar(Request $request, Kasbon $kasbon)
    {
        $data = $request->validate([
            'jumlah_bayar'  => 'required|numeric|min:0.01',
            'keterangan'    => 'nullable|string|max:1000',
            'tanggal_bayar' => 'required|date',
        ]);

        DB::transaction(function () use ($kasbon, $data) {
            $kasbon->pembayarans()->create($data);

            $kasbon->update([
                'total_bayar' => $kasbon->pembayarans()->sum('jumlah_bayar'),
            ]);
        });

        return back()->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function destroy(Kasbon $kasbon)
    {
        DB::transaction(fn () => $kasbon->delete());

        return back()->with('success', 'Data kasbon berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:2048']);

        $import = new KasbonImport;
        Excel::import($import, $request->file('file'));

        $msg = "Berhasil import {$import->imported} data kasbon.";
        if ($import->skipped > 0) {
            $msg .= " {$import->skipped} baris dilewati (data tidak lengkap).";
        }

        return back()->with('success', $msg);
    }

    public function template()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Kasbon');

        $headers = ['nama', 'total_kasbon', 'keterangan'];
        foreach ($headers as $col => $header) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF1B5E20']],
            ]);
            $sheet->getColumnDimensionByColumn($col + 1)->setWidth(22);
        }

        $examples = [
            ['Budi Santoso', 500000, 'Kasbon bulan Juni'],
            ['Siti Rahayu',  250000, ''],
        ];
        foreach ($examples as $r => $row) {
            foreach ($row as $c => $val) {
                $sheet->setCellValue(chr(65 + $c) . ($r + 2), $val);
            }
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'template-import-kasbon.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function export()
    {
        return Excel::download(new KasbonExport, 'data-kasbon-' . now()->format('Ymd') . '.xlsx');
    }
}
