<?php

namespace App\Http\Controllers;

use App\Exports\BarangExport;
use App\Exports\BarangTemplateExport;
use App\Imports\BarangImport;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $barangs = Barang::query()
            ->when($request->search, fn ($q) => $q->where('nama_barang', 'like', "%{$request->search}%"))
            ->orderBy('nama_barang')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Barang/Index', [
            'barangs' => $barangs,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_barang' => 'required|string|max:255',
            'stok'        => 'required|numeric|min:0',
            'satuan'      => 'required|string|max:50',
            'keterangan'  => 'nullable|string|max:1000',
        ]);

        DB::transaction(fn () => Barang::create($data));

        return back()->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Barang $barang)
    {
        $data = $request->validate([
            'nama_barang' => 'required|string|max:255',
            'stok'        => 'required|numeric|min:0',
            'satuan'      => 'required|string|max:50',
            'keterangan'  => 'nullable|string|max:1000',
        ]);

        DB::transaction(fn () => $barang->update($data));

        return back()->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Barang $barang)
    {
        DB::transaction(fn () => $barang->delete());

        return back()->with('success', 'Barang berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:5120',
        ]);

        try {
            DB::transaction(fn () => Excel::import(new BarangImport, $request->file('file')));

            return back()->with('success', 'Data barang berhasil diimport.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    public function export()
    {
        return Excel::download(new BarangExport, 'stok-barang-' . now()->format('Ymd') . '.xlsx');
    }

    public function template()
    {
        return Excel::download(new BarangTemplateExport, 'template-import-barang.xlsx');
    }
}
