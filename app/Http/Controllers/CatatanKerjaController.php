<?php

namespace App\Http\Controllers;

use App\Exports\CatatanKerjaExport;
use App\Models\CatatanKerja;
use App\Models\Pengeluaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class CatatanKerjaController extends Controller
{
    public function index(Request $request)
    {
        $q = CatatanKerja::query()
            ->when($request->search, fn ($q, $s) => $q->where('nama_karyawan', 'like', "%{$s}%"))
            ->when($request->dari,   fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($request->sampai, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d));

        $totalNominal  = $q->clone()->sum('nominal');
        $catatanKerjas = $q->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('CatatanKerja/Index', [
            'catatanKerjas' => $catatanKerjas,
            'totalNominal'  => (float) $totalNominal,
            'filters'       => $request->only('search', 'dari', 'sampai'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_karyawan'   => 'required|string|max:255',
            'tanggal'         => 'required|date',
            'jenis_pekerjaan' => 'required|string|max:255',
            'nominal'         => 'required|numeric|min:0',
            'keterangan'      => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($data) {
            $catatan = CatatanKerja::create($data);
            Pengeluaran::create([
                'catatan_kerja_id' => $catatan->id,
                'tanggal'          => $catatan->tanggal,
                'kategori'         => 'Gaji Karyawan',
                'nominal'          => $catatan->nominal,
                'keterangan'       => $this->buildKeterangan($catatan),
            ]);
        });

        return back()->with('success', 'Catatan kerja berhasil ditambahkan dan masuk ke pengeluaran.');
    }

    public function update(Request $request, CatatanKerja $catatanKerja)
    {
        $data = $request->validate([
            'nama_karyawan'   => 'required|string|max:255',
            'tanggal'         => 'required|date',
            'jenis_pekerjaan' => 'required|string|max:255',
            'nominal'         => 'required|numeric|min:0',
            'keterangan'      => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($catatanKerja, $data) {
            $catatanKerja->update($data);
            Pengeluaran::where('catatan_kerja_id', $catatanKerja->id)->update([
                'tanggal'    => $catatanKerja->tanggal,
                'nominal'    => $catatanKerja->nominal,
                'keterangan' => $this->buildKeterangan($catatanKerja),
            ]);
        });

        return back()->with('success', 'Catatan kerja berhasil diperbarui.');
    }

    public function destroy(CatatanKerja $catatanKerja)
    {
        DB::transaction(function () use ($catatanKerja) {
            Pengeluaran::where('catatan_kerja_id', $catatanKerja->id)->delete();
            $catatanKerja->delete();
        });

        return back()->with('success', 'Catatan kerja dan pengeluaran terkait berhasil dihapus.');
    }

    public function export(Request $request)
    {
        return Excel::download(
            new CatatanKerjaExport($request->only('search', 'dari', 'sampai')),
            'catatan-kerja-' . now()->format('Ymd') . '.xlsx'
        );
    }

    private function buildKeterangan(CatatanKerja $c): string
    {
        $text = "{$c->nama_karyawan} — {$c->jenis_pekerjaan}";
        if ($c->keterangan) {
            $text .= " ({$c->keterangan})";
        }
        return $text;
    }
}
