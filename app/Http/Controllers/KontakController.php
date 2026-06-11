<?php

namespace App\Http\Controllers;

use App\Exports\KontakExport;
use App\Exports\KontakTemplateExport;
use App\Imports\KontakImport;
use App\Models\Kontak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class KontakController extends Controller
{
    public function index(Request $request)
    {
        $kontaks = Kontak::query()
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($inner) use ($request) {
                    $inner->where('nama', 'like', "%{$request->search}%")
                          ->orWhere('nomor_hp', 'like', "%{$request->search}%");
                });
            })
            ->when($request->tipe, fn ($q) => $q->where('tipe', $request->tipe))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Kontak/Index', [
            'kontaks' => $kontaks,
            'filters' => $request->only('search', 'tipe'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'       => 'required|string|max:255',
            'nomor_hp'   => 'nullable|string|max:20',
            'alamat'     => 'nullable|string|max:500',
            'tipe'       => 'required|in:supplier,buyer,keduanya',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        DB::transaction(fn () => Kontak::create($data));

        return back()->with('success', 'Kontak berhasil ditambahkan.');
    }

    public function update(Request $request, Kontak $kontak)
    {
        $data = $request->validate([
            'nama'       => 'required|string|max:255',
            'nomor_hp'   => 'nullable|string|max:20',
            'alamat'     => 'nullable|string|max:500',
            'tipe'       => 'required|in:supplier,buyer,keduanya',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        DB::transaction(fn () => $kontak->update($data));

        return back()->with('success', 'Kontak berhasil diperbarui.');
    }

    public function destroy(Kontak $kontak)
    {
        DB::transaction(fn () => $kontak->delete());

        return back()->with('success', 'Kontak berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:5120',
        ]);

        try {
            DB::transaction(fn () => Excel::import(new KontakImport, $request->file('file')));

            return back()->with('success', 'Data kontak berhasil diimport.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    public function export()
    {
        return Excel::download(new KontakExport, 'data-kontak-' . now()->format('Ymd') . '.xlsx');
    }

    public function template()
    {
        return Excel::download(new KontakTemplateExport, 'template-import-kontak.xlsx');
    }
}
