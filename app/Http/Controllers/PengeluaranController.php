<?php

namespace App\Http\Controllers;

use App\Exports\PengeluaranExport;
use App\Models\Pengeluaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class PengeluaranController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only('search', 'dari', 'sampai');

        $build = fn () => Pengeluaran::query()
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('kategori',   'like', "%{$s}%")
                ->orWhere('keterangan', 'like', "%{$s}%")
            ))
            ->when($filters['dari']   ?? null, fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($filters['sampai'] ?? null, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d));

        $totalNominal = $build()->sum('nominal');

        $rekap = $build()
            ->selectRaw('YEAR(tanggal) as tahun, MONTH(tanggal) as bulan, COUNT(*) as jumlah, SUM(nominal) as total')
            ->groupByRaw('YEAR(tanggal), MONTH(tanggal)')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        $pengeluarans = $build()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Pengeluaran/Index', [
            'pengeluarans' => $pengeluarans,
            'rekap'        => $rekap,
            'totalNominal' => (float) $totalNominal,
            'filters'      => $filters,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal'    => 'required|date',
            'kategori'   => 'required|in:Gaji Karyawan,Operasional,Lain-lain',
            'keterangan' => 'nullable|string|max:2000',
            'nominal'    => 'required|numeric|min:0',
        ]);

        DB::transaction(fn () => Pengeluaran::create($data));

        return back()->with('success', 'Pengeluaran berhasil ditambahkan.');
    }

    public function update(Request $request, Pengeluaran $pengeluaran)
    {
        $data = $request->validate([
            'tanggal'    => 'required|date',
            'kategori'   => 'required|in:Gaji Karyawan,Operasional,Lain-lain',
            'keterangan' => 'nullable|string|max:2000',
            'nominal'    => 'required|numeric|min:0',
        ]);

        DB::transaction(fn () => $pengeluaran->update($data));

        return back()->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Pengeluaran $pengeluaran)
    {
        DB::transaction(fn () => $pengeluaran->delete());

        return back()->with('success', 'Pengeluaran berhasil dihapus.');
    }

    public function export(Request $request)
    {
        return Excel::download(
            new PengeluaranExport($request->only('search', 'dari', 'sampai')),
            'pengeluaran-' . now()->format('Ymd') . '.xlsx'
        );
    }
}
