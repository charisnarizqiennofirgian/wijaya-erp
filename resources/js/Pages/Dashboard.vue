<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/LayoutUtama.vue';
import { Head, usePage } from '@inertiajs/vue3';

const props = defineProps({
    penjualan_hari_ini: Number,
    pembelian_hari_ini: Number,
    kasbon_aktif_count: Number,
    total_penjualan:    Number,
    total_pembelian:    Number,
    total_pengeluaran:  Number,
    laba_penjualan:     Number,
    grafik:             Array,
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const today = computed(() =>
    new Date().toLocaleDateString('id-ID', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
    })
);

// ── Helpers ───────────────────────────────────────────────────
const fmt  = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0);
const fmtRp = (n) => 'Rp ' + fmt(n);

function fmtK(n) {
    if (n >= 1_000_000_000) return 'Rp ' + (n / 1_000_000_000).toFixed(1) + 'M';
    if (n >= 1_000_000)     return 'Rp ' + (n / 1_000_000).toFixed(1) + 'jt';
    if (n >= 1_000)         return 'Rp ' + (n / 1_000).toFixed(0) + 'rb';
    return fmtRp(n);
}

const BULAN = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
function fmtBulanLabel(ym) {
    const [, m] = ym.split('-');
    return BULAN[parseInt(m) - 1];
}

// ── Grafik ────────────────────────────────────────────────────
const BAR_HEIGHT = 140;

const maxGrafik = computed(() =>
    Math.max(...(props.grafik ?? []).flatMap(g => [g.total_penjualan, g.total_pembelian]), 1)
);
const totalGrafikPenjualan = computed(() =>
    (props.grafik ?? []).reduce((s, g) => s + g.total_penjualan, 0)
);
const totalGrafikPembelian = computed(() =>
    (props.grafik ?? []).reduce((s, g) => s + g.total_pembelian, 0)
);

function barPx(total) {
    if (!total || maxGrafik.value === 0) return 2;
    return Math.max((total / maxGrafik.value) * BAR_HEIGHT, 4);
}
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h1 class="text-sm font-bold text-wap-green-dark">🏠 Dashboard</h1>
                <p class="text-[10px] text-wap-text-muted capitalize">{{ today }}</p>
            </div>
        </template>

        <!-- Welcome Banner -->
        <div class="mb-5 rounded-2xl bg-wap-green-dark p-5 lg:p-6 relative overflow-hidden shadow-sm">
            <div class="relative z-10">
                <p class="text-white/60 text-xs font-medium uppercase tracking-widest mb-1">👋 Selamat Datang</p>
                <h2 class="text-white font-bold text-xl leading-tight">{{ user?.name ?? 'Pengguna' }}</h2>
                <p class="text-white/50 text-xs mt-2 capitalize">📅 {{ today }}</p>
            </div>
            <div class="absolute right-6 top-1/2 -translate-y-1/2 opacity-10 pointer-events-none">
                <i class="ti ti-leaf text-[72px] text-white"></i>
            </div>
            <div class="absolute -bottom-6 -right-6 w-28 h-28 rounded-full bg-white/5 pointer-events-none"></div>
            <div class="absolute -top-4 right-24 w-16 h-16 rounded-full bg-white/5 pointer-events-none"></div>
        </div>

        <!-- ── KPI Row 1: Hari Ini ─────────────────────────────── -->
        <p class="text-[10px] font-semibold text-wap-text-muted uppercase tracking-widest mb-2 px-0.5">☀️ Hari Ini</p>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-5">

            <!-- Penjualan Hari Ini -->
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-wap-silver-border/30 hover:shadow-md transition-shadow">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-wap-green-light flex items-center justify-center shrink-0 text-xl">
                        🛒
                    </div>
                    <span class="text-[10px] font-medium text-wap-green-dark bg-wap-green-light rounded-full px-2 py-0.5">📥 Masuk</span>
                </div>
                <div class="text-lg font-bold text-wap-text tracking-tight truncate">{{ fmtRp(penjualan_hari_ini) }}</div>
                <div class="text-xs text-wap-text-muted mt-0.5">🛒 Penjualan Hari Ini</div>
            </div>

            <!-- Pembelian Hari Ini -->
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-wap-silver-border/30 hover:shadow-md transition-shadow">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-50 flex items-center justify-center shrink-0 text-xl">
                        📦
                    </div>
                    <span class="text-[10px] font-medium text-orange-700 bg-orange-100 rounded-full px-2 py-0.5">📤 Keluar</span>
                </div>
                <div class="text-lg font-bold text-wap-text tracking-tight truncate">{{ fmtRp(pembelian_hari_ini) }}</div>
                <div class="text-xs text-wap-text-muted mt-0.5">📦 Pembelian Hari Ini</div>
            </div>

            <!-- Kasbon Aktif -->
            <div class="col-span-2 sm:col-span-1 bg-white rounded-2xl p-4 shadow-sm border border-wap-silver-border/30 hover:shadow-md transition-shadow">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-yellow-50 flex items-center justify-center shrink-0 text-xl">
                        💳
                    </div>
                    <span class="text-[10px] font-medium text-yellow-700 bg-yellow-100 rounded-full px-2 py-0.5">⚠️ Belum Lunas</span>
                </div>
                <div class="text-lg font-bold text-wap-text tracking-tight">{{ kasbon_aktif_count }} Kasbon</div>
                <div class="text-xs text-wap-text-muted mt-0.5">💳 Kasbon Aktif</div>
            </div>
        </div>

        <!-- ── KPI Row 2: Akumulasi ────────────────────────────── -->
        <p class="text-[10px] font-semibold text-wap-text-muted uppercase tracking-widest mb-2 px-0.5">📊 Akumulasi Keseluruhan</p>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-5">

            <!-- Total Penjualan -->
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-wap-silver-border/30 hover:shadow-md transition-shadow">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-wap-green-light flex items-center justify-center shrink-0 text-xl">
                        💵
                    </div>
                    <span class="text-[10px] font-medium text-wap-green-dark bg-wap-green-light rounded-full px-2 py-0.5">💵 Total</span>
                </div>
                <div class="text-lg font-bold text-wap-text tracking-tight truncate">{{ fmtRp(total_penjualan) }}</div>
                <div class="text-xs text-wap-text-muted mt-0.5">🛒 Total Penjualan</div>
            </div>

            <!-- Total Pembelian -->
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-wap-silver-border/30 hover:shadow-md transition-shadow">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-50 flex items-center justify-center shrink-0 text-xl">
                        🧾
                    </div>
                    <span class="text-[10px] font-medium text-orange-700 bg-orange-100 rounded-full px-2 py-0.5">🧾 Total</span>
                </div>
                <div class="text-lg font-bold text-wap-text tracking-tight truncate">{{ fmtRp(total_pembelian) }}</div>
                <div class="text-xs text-wap-text-muted mt-0.5">📦 Total Pembelian</div>
            </div>

            <!-- Laba Penjualan -->
            <div class="col-span-2 sm:col-span-1 bg-white rounded-2xl p-4 shadow-sm border border-wap-silver-border/30 hover:shadow-md transition-shadow">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 text-xl"
                         :class="laba_penjualan >= 0 ? 'bg-emerald-50' : 'bg-red-50'">
                        {{ laba_penjualan >= 0 ? '📈' : '📉' }}
                    </div>
                    <span class="text-[10px] font-medium rounded-full px-2 py-0.5"
                          :class="laba_penjualan >= 0 ? 'text-emerald-700 bg-emerald-100' : 'text-red-700 bg-red-100'">
                        {{ laba_penjualan >= 0 ? '🟢 Untung' : '🔴 Rugi' }}
                    </span>
                </div>
                <div class="text-lg font-bold tracking-tight truncate"
                     :class="laba_penjualan >= 0 ? 'text-emerald-700' : 'text-red-600'">
                    {{ laba_penjualan < 0 ? '-' : '' }}{{ fmtRp(Math.abs(laba_penjualan)) }}
                </div>
                <div class="text-xs text-wap-text-muted mt-0.5">
                    💹 Laba Penjualan
                    <span class="block text-[10px]">(Penjualan − Pembelian − Pengeluaran)</span>
                </div>
            </div>
        </div>

        <!-- ── Grafik Penjualan & Pembelian Per Bulan ────────────── -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-wap-silver-border/30 mb-5">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-wap-text">📊 Grafik Penjualan & Pembelian</h3>
                    <p class="text-xs text-wap-text-muted mt-0.5">12 bulan terakhir</p>
                </div>
                <!-- Legenda + total periode -->
                <div class="flex gap-4 sm:text-right text-xs shrink-0">
                    <div>
                        <div class="flex items-center gap-1 justify-start sm:justify-end">
                            <span class="inline-block w-3 h-3 rounded-sm bg-wap-green-mid shrink-0"></span>
                            <span class="text-wap-text-muted">Penjualan</span>
                        </div>
                        <div class="font-bold text-wap-green-dark">{{ fmtK(totalGrafikPenjualan) }}</div>
                    </div>
                    <div>
                        <div class="flex items-center gap-1 justify-start sm:justify-end">
                            <span class="inline-block w-3 h-3 rounded-sm bg-orange-400 shrink-0"></span>
                            <span class="text-wap-text-muted">Pembelian</span>
                        </div>
                        <div class="font-bold text-orange-600">{{ fmtK(totalGrafikPembelian) }}</div>
                    </div>
                </div>
            </div>

            <!-- Grouped bars -->
            <div class="flex items-end gap-1 sm:gap-1.5" :style="{ height: BAR_HEIGHT + 'px' }">
                <div v-for="item in grafik" :key="item.bulan"
                     class="flex-1 group cursor-default relative flex items-end gap-px">

                    <!-- Tooltip -->
                    <div class="absolute -top-10 inset-x-0 flex justify-center opacity-0 group-hover:opacity-100 transition-opacity z-10 pointer-events-none">
                        <div class="bg-wap-green-dark text-white text-[10px] px-2 py-1 rounded-lg shadow whitespace-nowrap space-y-0.5">
                            <div>🛒 {{ fmtK(item.total_penjualan) }}</div>
                            <div>📦 {{ fmtK(item.total_pembelian) }}</div>
                        </div>
                    </div>

                    <!-- Bar Penjualan (hijau) -->
                    <div class="flex-1 rounded-t transition-colors"
                         :class="item.total_penjualan > 0 ? 'bg-wap-green-mid hover:bg-wap-green-dark' : 'bg-wap-silver'"
                         :style="{ height: barPx(item.total_penjualan) + 'px' }">
                    </div>
                    <!-- Bar Pembelian (oranye) -->
                    <div class="flex-1 rounded-t transition-colors"
                         :class="item.total_pembelian > 0 ? 'bg-orange-400 hover:bg-orange-500' : 'bg-wap-silver'"
                         :style="{ height: barPx(item.total_pembelian) + 'px' }">
                    </div>
                </div>
            </div>

            <!-- Month labels -->
            <div class="flex gap-1 sm:gap-1.5 mt-2">
                <div v-for="item in grafik" :key="item.bulan + '-lbl'"
                     class="flex-1 text-center text-[9px] sm:text-[10px] text-wap-text-muted select-none">
                    {{ fmtBulanLabel(item.bulan) }}
                </div>
            </div>
        </div>

        <!-- ── Quick Actions ──────────────────────────────────── -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-wap-silver-border/30">
            <h3 class="text-sm font-bold text-wap-text mb-4">⚡ Aksi Cepat</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <a href="/penjualan"
                   class="flex flex-col items-center gap-2.5 p-4 rounded-xl border-2 border-dashed border-wap-silver-border hover:border-wap-green-mid hover:bg-wap-green-light/50 transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-wap-silver group-hover:bg-wap-green-mid flex items-center justify-center transition-all">
                        <i class="ti ti-receipt text-lg text-wap-silver-dark group-hover:text-white transition-colors"></i>
                    </div>
                    <span class="text-xs font-medium text-wap-text-muted group-hover:text-wap-green-dark text-center leading-tight transition-colors">🛒 Penjualan</span>
                </a>
                <a href="/pembelian"
                   class="flex flex-col items-center gap-2.5 p-4 rounded-xl border-2 border-dashed border-wap-silver-border hover:border-wap-green-mid hover:bg-wap-green-light/50 transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-wap-silver group-hover:bg-wap-green-mid flex items-center justify-center transition-all">
                        <i class="ti ti-shopping-cart text-lg text-wap-silver-dark group-hover:text-white transition-colors"></i>
                    </div>
                    <span class="text-xs font-medium text-wap-text-muted group-hover:text-wap-green-dark text-center leading-tight transition-colors">📦 Pembelian</span>
                </a>
                <a href="/barang"
                   class="flex flex-col items-center gap-2.5 p-4 rounded-xl border-2 border-dashed border-wap-silver-border hover:border-wap-green-mid hover:bg-wap-green-light/50 transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-wap-silver group-hover:bg-wap-green-mid flex items-center justify-center transition-all">
                        <i class="ti ti-box text-lg text-wap-silver-dark group-hover:text-white transition-colors"></i>
                    </div>
                    <span class="text-xs font-medium text-wap-text-muted group-hover:text-wap-green-dark text-center leading-tight transition-colors">📋 Data Barang</span>
                </a>
                <a href="/kasbon"
                   class="flex flex-col items-center gap-2.5 p-4 rounded-xl border-2 border-dashed border-wap-silver-border hover:border-wap-green-mid hover:bg-wap-green-light/50 transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-wap-silver group-hover:bg-wap-green-mid flex items-center justify-center transition-all">
                        <i class="ti ti-wallet text-lg text-wap-silver-dark group-hover:text-white transition-colors"></i>
                    </div>
                    <span class="text-xs font-medium text-wap-text-muted group-hover:text-wap-green-dark text-center leading-tight transition-colors">💰 Kasbon</span>
                </a>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
