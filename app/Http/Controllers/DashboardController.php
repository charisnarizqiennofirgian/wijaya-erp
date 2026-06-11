<?php

namespace App\Http\Controllers;

use App\Models\Kasbon;
use App\Models\Pembelian;
use App\Models\Pengeluaran;
use App\Models\Penjualan;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        $penjualanHariIni = (float) Penjualan::whereDate('tanggal', $today)->sum('total');
        $pembelianHariIni = (float) Pembelian::whereDate('tanggal', $today)->sum('total');
        $kasbonAktifCount = Kasbon::whereRaw('total_kasbon > total_bayar')->count();
        $totalPenjualan   = (float) Penjualan::sum('total');
        $totalPembelian   = (float) Pembelian::sum('total');
        $totalPengeluaran = (float) Pengeluaran::sum('nominal');
        $labaPenjualan    = $totalPenjualan - ($totalPembelian + $totalPengeluaran);

        // Grafik per bulan — 12 bulan terakhir (termasuk bulan ini)
        $mulai = now()->subMonths(11)->startOfMonth()->toDateString();

        $grafikPenjualan = Penjualan::selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as bulan, SUM(total) as total")
            ->where('tanggal', '>=', $mulai)
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        $grafikPembelian = Pembelian::selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as bulan, SUM(total) as total")
            ->where('tanggal', '>=', $mulai)
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        $grafik = collect();
        for ($i = 11; $i >= 0; $i--) {
            $key = now()->subMonths($i)->format('Y-m');
            $grafik->push([
                'bulan'           => $key,
                'total_penjualan' => (float) ($grafikPenjualan[$key] ?? 0),
                'total_pembelian' => (float) ($grafikPembelian[$key] ?? 0),
            ]);
        }

        return Inertia::render('Dashboard', [
            'penjualan_hari_ini' => $penjualanHariIni,
            'pembelian_hari_ini' => $pembelianHariIni,
            'kasbon_aktif_count' => $kasbonAktifCount,
            'total_penjualan'    => $totalPenjualan,
            'total_pembelian'    => $totalPembelian,
            'total_pengeluaran'  => $totalPengeluaran,
            'laba_penjualan'     => $labaPenjualan,
            'grafik'             => $grafik->values(),
        ]);
    }
}
