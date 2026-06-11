<?php

namespace App\Http\Controllers;

use App\Exports\PembelianExport;
use App\Models\Barang;
use App\Models\Kasbon;
use App\Models\Kontak;
use App\Models\Pembelian;
use App\Models\PembelianPembayaran;
use App\Models\PembayaranKasbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class PembelianController extends Controller
{
    public function index(Request $request)
    {
        $pembelians = Pembelian::with(['kontak', 'details', 'pembayarans'])
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('nomor_faktur', 'like', "%{$s}%")
                ->orWhereHas('kontak', fn ($q) => $q->where('nama', 'like', "%{$s}%"))
            ))
            ->when($request->metode, fn ($q, $m) => $q->whereHas('pembayarans', fn ($q) => $q->where('metode', $m)))
            ->when($request->dari,   fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($request->sampai, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $suppliers = Kontak::whereIn('tipe', ['supplier', 'keduanya'])
            ->orderBy('nama')
            ->get(['id', 'nama'])
            ->map(fn ($s) => [
                'id'          => $s->id,
                'nama'        => $s->nama,
                'kasbon_sisa' => (float) Kasbon::where(function ($q) use ($s) {
                    $q->where('kontak_id', $s->id)
                      ->orWhere(function ($q2) use ($s) {
                          $q2->whereNull('kontak_id')
                             ->whereRaw('LOWER(nama) = LOWER(?)', [$s->nama]);
                      });
                })
                ->whereRaw('total_kasbon > total_bayar')
                ->sum(DB::raw('total_kasbon - total_bayar')),
            ])
            ->values();

        $barangs = Barang::orderBy('nama_barang')
            ->get(['id', 'nama_barang', 'satuan', 'stok']);

        return Inertia::render('Pembelian/Index', [
            'pembelians' => $pembelians,
            'suppliers'  => $suppliers,
            'barangs'    => $barangs,
            'filters'    => $request->only('search', 'metode', 'dari', 'sampai'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal'              => 'required|date',
            'kontak_id'            => 'required|exists:kontaks,id',
            'keterangan'           => 'nullable|string|max:1000',
            'items'                => 'required|array|min:1',
            'items.*.barang_id'    => 'required|exists:barangs,id',
            'items.*.nama_barang'  => 'required|string|max:255',
            'items.*.jumlah'       => 'required|numeric|min:0.01',
            'items.*.satuan'       => 'required|string|max:50',
            'items.*.harga_satuan' => 'required|numeric|min:0',
            'payments'             => 'nullable|array',
            'payments.*.metode'    => 'required_with:payments|in:cash,transfer,qris,kasbon,kasir,brankas',
            'payments.*.jumlah'    => 'required_with:payments|numeric|min:0.01',
        ]);

        DB::transaction(function () use ($validated) {
            $date   = now()->format('Ymd');
            $prefix = "PBL-{$date}-";
            $last   = Pembelian::where('nomor_faktur', 'like', $prefix . '%')
                ->orderByDesc('nomor_faktur')
                ->lockForUpdate()
                ->first();
            $seq   = $last ? ((int) substr($last->nomor_faktur, -4) + 1) : 1;
            $nomor = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);

            $total = collect($validated['items'])
                ->sum(fn ($i) => $i['jumlah'] * $i['harga_satuan']);

            $pembelian = Pembelian::create([
                'nomor_faktur' => $nomor,
                'tanggal'      => $validated['tanggal'],
                'kontak_id'    => $validated['kontak_id'],
                'keterangan'   => $validated['keterangan'] ?? null,
                'total'        => $total,
            ]);

            foreach ($validated['items'] as $item) {
                $pembelian->details()->create([
                    'barang_id'    => $item['barang_id'],
                    'nama_barang'  => $item['nama_barang'],
                    'jumlah'       => $item['jumlah'],
                    'satuan'       => $item['satuan'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal'     => $item['jumlah'] * $item['harga_satuan'],
                ]);
                Barang::where('id', $item['barang_id'])->increment('stok', $item['jumlah']);
            }

            $supplierNama = Kontak::find($validated['kontak_id'])?->nama ?? '';

            foreach ($validated['payments'] ?? [] as $payment) {
                $pembelian->pembayarans()->create([
                    'metode' => $payment['metode'],
                    'jumlah' => $payment['jumlah'],
                ]);

                // Kasbon: kurangi kasbon supplier yang ada
                if ($payment['metode'] === 'kasbon') {
                    $activeKasbons = Kasbon::where(function ($q) use ($validated, $supplierNama) {
                        $q->where('kontak_id', $validated['kontak_id'])
                          ->orWhere(function ($q2) use ($supplierNama) {
                              $q2->whereNull('kontak_id')
                                 ->whereRaw('LOWER(nama) = LOWER(?)', [$supplierNama]);
                          });
                    })
                        ->whereRaw('total_kasbon > total_bayar')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $remaining = (float) $payment['jumlah'];
                    foreach ($activeKasbons as $kasbon) {
                        if ($remaining <= 0) break;
                        $bayar = min($kasbon->sisa, $remaining);
                        PembayaranKasbon::create([
                            'kasbon_id'     => $kasbon->id,
                            'pembelian_id'  => $pembelian->id,
                            'jumlah_bayar'  => $bayar,
                            'keterangan'    => 'Kasbon dari pembelian ' . $nomor,
                            'tanggal_bayar' => $validated['tanggal'],
                        ]);
                        $kasbon->update(['total_bayar' => $kasbon->pembayarans()->sum('jumlah_bayar')]);
                        $remaining -= $bayar;
                    }
                }
            }
        });

        return back()->with('success', 'Pembelian berhasil disimpan.');
    }

    public function destroy(Pembelian $pembelian)
    {
        DB::transaction(function () use ($pembelian) {
            // Reverse kasbon payments
            PembayaranKasbon::where('pembelian_id', $pembelian->id)
                ->with('kasbon')
                ->get()
                ->each(function ($pb) {
                    $kasbon = $pb->kasbon;
                    $pb->delete();
                    if ($kasbon) {
                        $kasbon->update(['total_bayar' => $kasbon->pembayarans()->sum('jumlah_bayar')]);
                    }
                });

            // Kembalikan stok (cascade delete juga hapus details & pembayarans)
            foreach ($pembelian->details as $detail) {
                Barang::where('id', $detail->barang_id)->decrement('stok', $detail->jumlah);
            }

            $pembelian->delete();
        });

        return back()->with('success', 'Pembelian dihapus dan stok telah disesuaikan.');
    }

    public function export(Request $request)
    {
        return Excel::download(
            new PembelianExport($request->only('search', 'metode', 'dari', 'sampai')),
            'data-pembelian-' . now()->format('Ymd') . '.xlsx'
        );
    }
}
