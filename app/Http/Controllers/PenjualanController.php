<?php

namespace App\Http\Controllers;

use App\Exports\PenjualanExport;
use App\Models\Barang;
use App\Models\Kasbon;
use App\Models\Kontak;
use App\Models\PembayaranKasbon;
use App\Models\Penjualan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class PenjualanController extends Controller
{
    public function index(Request $request)
    {
        $penjualans = Penjualan::with(['kontak', 'details'])
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('nomor_faktur', 'like', "%{$s}%")
                ->orWhereHas('kontak', fn ($q) => $q->where('nama', 'like', "%{$s}%"))
            ))
            ->when($request->metode_bayar, fn ($q, $m) => $q->where('metode_bayar', $m))
            ->when($request->dari,         fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($request->sampai,       fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $buyers = Kontak::whereIn('tipe', ['buyer', 'keduanya'])
            ->orderBy('nama')
            ->get(['id', 'nama'])
            ->map(fn ($b) => [
                'id'          => $b->id,
                'nama'        => $b->nama,
                'kasbon_sisa' => (float) Kasbon::where(function ($q) use ($b) {
                    // Kasbon yang sudah di-link via kontak_id ATAU nama cocok (case-insensitive)
                    $q->where('kontak_id', $b->id)
                      ->orWhere(function ($q2) use ($b) {
                          $q2->whereNull('kontak_id')
                             ->whereRaw('LOWER(nama) = LOWER(?)', [$b->nama]);
                      });
                })
                ->whereRaw('total_kasbon > total_bayar')
                ->sum(DB::raw('total_kasbon - total_bayar')),
            ])
            ->values();

        $barangs = Barang::orderBy('nama_barang')
            ->get(['id', 'nama_barang', 'satuan', 'stok']);

        return Inertia::render('Penjualan/Index', [
            'penjualans' => $penjualans,
            'buyers'     => $buyers,
            'barangs'    => $barangs,
            'filters'    => $request->only('search', 'metode_bayar', 'dari', 'sampai'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal'              => 'required|date',
            'kontak_id'            => 'required|exists:kontaks,id',
            'metode_bayar'         => 'required|in:cash,transfer,qris,kasbon,hutang,dp',
            'dp_jumlah'            => 'required_if:metode_bayar,dp|nullable|numeric|min:0.01',
            'tujuan_kas'           => 'required_if:metode_bayar,cash|nullable|in:kasir,brankas',
            'keterangan'           => 'nullable|string|max:1000',
            'items'                => 'required|array|min:1',
            'items.*.barang_id'    => 'required|exists:barangs,id',
            'items.*.nama_barang'  => 'required|string|max:255',
            'items.*.jumlah'       => 'required|numeric|min:0.01',
            'items.*.satuan'       => 'required|string|max:50',
            'items.*.harga_satuan' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated) {
            // Generate nomor faktur
            $date   = now()->format('Ymd');
            $prefix = "PJL-{$date}-";
            $last   = Penjualan::where('nomor_faktur', 'like', $prefix . '%')
                ->orderByDesc('nomor_faktur')
                ->lockForUpdate()
                ->first();
            $seq   = $last ? ((int) substr($last->nomor_faktur, -4) + 1) : 1;
            $nomor = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);

            // Validasi stok — lock tiap barang, cek total permintaan per barang
            $grouped    = collect($validated['items'])->groupBy('barang_id');
            $stockErrors = [];

            foreach ($grouped as $barangId => $items) {
                $totalDiminta = $items->sum('jumlah');
                $barang       = Barang::lockForUpdate()->findOrFail($barangId);

                if ($barang->stok < $totalDiminta) {
                    $stockErrors[] = "Stok \"{$barang->nama_barang}\" tidak cukup — tersedia: {$barang->stok} {$barang->satuan}, diminta: {$totalDiminta}.";
                }
            }

            if (!empty($stockErrors)) {
                throw ValidationException::withMessages([
                    'items' => implode(' | ', $stockErrors),
                ]);
            }

            $total = collect($validated['items'])
                ->sum(fn ($i) => $i['jumlah'] * $i['harga_satuan']);

            $penjualan = Penjualan::create([
                'nomor_faktur' => $nomor,
                'tanggal'      => $validated['tanggal'],
                'kontak_id'    => $validated['kontak_id'],
                'metode_bayar' => $validated['metode_bayar'],
                'keterangan'   => $validated['keterangan'] ?? null,
                'total'        => $total,
                'dp_jumlah'    => $validated['metode_bayar'] === 'dp'   ? ($validated['dp_jumlah']  ?? null) : null,
                'tujuan_kas'   => $validated['metode_bayar'] === 'cash' ? ($validated['tujuan_kas'] ?? null) : null,
            ]);

            foreach ($validated['items'] as $item) {
                $penjualan->details()->create([
                    'barang_id'    => $item['barang_id'],
                    'nama_barang'  => $item['nama_barang'],
                    'jumlah'       => $item['jumlah'],
                    'satuan'       => $item['satuan'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal'     => $item['jumlah'] * $item['harga_satuan'],
                ]);
                Barang::where('id', $item['barang_id'])->decrement('stok', $item['jumlah']);
            }

            // Tambah/increment kasbon jika metode bayar = hutang
            if ($validated['metode_bayar'] === 'hutang') {
                $this->upsertKasbon($validated['kontak_id'], $total);
            }

            // Tambah/increment kasbon untuk sisa DP
            if ($validated['metode_bayar'] === 'dp') {
                $dpJumlah = (float) ($validated['dp_jumlah'] ?? 0);
                $dpSisa   = $total - $dpJumlah;
                if ($dpSisa > 0) {
                    $this->upsertKasbon($validated['kontak_id'], $dpSisa);
                }
            }

            // Kasbon: penjualan kasbon = buyer ambil barang on credit → tambah ke kasbon buyer
            if ($validated['metode_bayar'] === 'kasbon') {
                $this->upsertKasbon($validated['kontak_id'], $total);
            }
        });

        return back()->with('success', 'Penjualan berhasil disimpan.');
    }

    public function destroy(Penjualan $penjualan)
    {
        $hadKasbon  = $penjualan->metode_bayar === 'kasbon';
        $hadHutang  = $penjualan->metode_bayar === 'hutang';
        $hadDp      = $penjualan->metode_bayar === 'dp' && ($penjualan->dp_jumlah ?? 0) < $penjualan->total;

        DB::transaction(function () use ($penjualan) {
            // 1a. Kurangi/hapus kasbon yang ditambah dari penjualan hutang / dp / kasbon
            if ($penjualan->metode_bayar === 'hutang') {
                $legacyDeleted = Kasbon::where('keterangan', 'Hutang dari penjualan ' . $penjualan->nomor_faktur)->delete();
                if (! $legacyDeleted && $penjualan->kontak_id) {
                    $kasbon = Kasbon::where('kontak_id', $penjualan->kontak_id)->lockForUpdate()->first();
                    if ($kasbon) {
                        $newTotal = max((float) $kasbon->total_bayar, (float) $kasbon->total_kasbon - (float) $penjualan->total);
                        $kasbon->update(['total_kasbon' => $newTotal]);
                    }
                }
            }
            if ($penjualan->metode_bayar === 'dp') {
                $dpSisa = max(0, (float) $penjualan->total - (float) ($penjualan->dp_jumlah ?? 0));
                $legacyDeleted = Kasbon::where('keterangan', 'Sisa DP dari penjualan ' . $penjualan->nomor_faktur)->delete();
                if (! $legacyDeleted && $dpSisa > 0 && $penjualan->kontak_id) {
                    $kasbon = Kasbon::where('kontak_id', $penjualan->kontak_id)->lockForUpdate()->first();
                    if ($kasbon) {
                        $newTotal = max((float) $kasbon->total_bayar, (float) $kasbon->total_kasbon - $dpSisa);
                        $kasbon->update(['total_kasbon' => $newTotal]);
                    }
                }
            }

            // 1b. Reverse kasbon dari penjualan metode kasbon
            if ($penjualan->metode_bayar === 'kasbon') {
                if (($penjualan->kasbon_potongan ?? 0) > 0) {
                    // Legacy: record lama menggunakan PembayaranKasbon → reverse
                    PembayaranKasbon::where('penjualan_id', $penjualan->id)
                        ->with('kasbon')
                        ->get()
                        ->each(function ($pb) {
                            $kasbon = $pb->kasbon;
                            $pb->delete();
                            $kasbon->update(['total_bayar' => $kasbon->pembayarans()->sum('jumlah_bayar')]);
                        });
                } elseif ($penjualan->kontak_id) {
                    // Baru: penjualan kasbon menambah total_kasbon → kurangi balik
                    $kasbon = Kasbon::where('kontak_id', $penjualan->kontak_id)->lockForUpdate()->first();
                    if ($kasbon) {
                        $newTotal = max((float) $kasbon->total_bayar, (float) $kasbon->total_kasbon - (float) $penjualan->total);
                        $kasbon->update(['total_kasbon' => $newTotal]);
                    }
                }
            }

            // 2. Kembalikan stok barang
            foreach ($penjualan->details as $detail) {
                Barang::where('id', $detail->barang_id)->increment('stok', $detail->jumlah);
            }

            // 3. Hapus penjualan (cascade ke details)
            $penjualan->delete();
        });

        $msg = 'Penjualan dihapus dan stok telah dikembalikan.';
        if ($hadHutang) {
            $msg = 'Penjualan dihapus, stok dikembalikan, dan kasbon hutang telah dihapus.';
        } elseif ($hadDp) {
            $msg = 'Penjualan dihapus, stok dikembalikan, dan sisa hutang DP telah dihapus.';
        } elseif ($hadKasbon) {
            $msg = 'Penjualan dihapus, stok dikembalikan, dan potongan kasbon di-reverse.';
        }

        return back()->with('success', $msg);
    }

    public function lunasiDp(Penjualan $penjualan)
    {
        if ($penjualan->metode_bayar !== 'dp') {
            return back()->with('error', 'Penjualan ini bukan tipe DP.');
        }
        if ($penjualan->dp_lunas) {
            return back()->with('error', 'Sisa DP sudah dilunasi sebelumnya.');
        }

        $dpSisa = max(0, (float) $penjualan->total - (float) ($penjualan->dp_jumlah ?? 0));
        if ($dpSisa <= 0) {
            return back()->with('error', 'Tidak ada sisa DP yang perlu dilunasi.');
        }

        DB::transaction(function () use ($penjualan, $dpSisa) {
            // Cari kasbon buyer — coba legacy keterangan dulu, lalu by kontak_id
            $kasbon = Kasbon::where('keterangan', 'Sisa DP dari penjualan ' . $penjualan->nomor_faktur)
                ->whereRaw('total_kasbon > total_bayar')
                ->lockForUpdate()
                ->first();

            if (! $kasbon && $penjualan->kontak_id) {
                $kasbon = Kasbon::where('kontak_id', $penjualan->kontak_id)
                    ->whereRaw('total_kasbon > total_bayar')
                    ->lockForUpdate()
                    ->first();
            }

            if (! $kasbon) {
                throw ValidationException::withMessages(['dp' => 'Kasbon tidak ditemukan atau sudah lunas.']);
            }

            $sisaKasbon     = (float) $kasbon->total_kasbon - (float) $kasbon->total_bayar;
            $actualPayment  = min($dpSisa, $sisaKasbon);

            PembayaranKasbon::create([
                'kasbon_id'     => $kasbon->id,
                'penjualan_id'  => null,
                'jumlah_bayar'  => $actualPayment,
                'keterangan'    => 'Pelunasan DP penjualan ' . $penjualan->nomor_faktur,
                'tanggal_bayar' => now()->toDateString(),
            ]);

            $kasbon->update(['total_bayar' => $kasbon->pembayarans()->sum('jumlah_bayar')]);
            $penjualan->update(['dp_lunas' => true]);
        });

        return back()->with('success', 'Sisa DP berhasil dilunasi.');
    }

    public function export(Request $request)
    {
        return Excel::download(
            new PenjualanExport($request->only('search', 'metode_bayar', 'dari', 'sampai')),
            'data-penjualan-' . now()->format('Ymd') . '.xlsx'
        );
    }

    /**
     * Increment kasbon yang sudah ada untuk kontak ini, atau buat baru jika belum ada.
     * Dipanggil di dalam DB::transaction, caller wajib lockForUpdate sebelumnya.
     */
    private function upsertKasbon(int $kontakId, float $jumlah): void
    {
        $kontak = Kontak::find($kontakId);
        $nama   = $kontak?->nama ?? '';

        $existing = Kasbon::where(function ($q) use ($kontakId, $nama) {
            $q->where('kontak_id', $kontakId)
              ->orWhere(function ($q2) use ($nama) {
                  $q2->whereNull('kontak_id')
                     ->whereRaw('LOWER(nama) = LOWER(?)', [$nama]);
              });
        })->lockForUpdate()->first();

        if ($existing) {
            $existing->increment('total_kasbon', $jumlah);
        } else {
            Kasbon::create([
                'kontak_id'    => $kontakId,
                'nama'         => $nama,
                'total_kasbon' => $jumlah,
                'total_bayar'  => 0,
                'keterangan'   => null,
            ]);
        }
    }
}
