<script setup>
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    rekaps: Object,
    filters: Object,
    statusList: { type: Array, default: () => [] },
    namaGudangList: { type: Array, default: () => [] },
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});

const search = ref(props.filters.search ?? '');
const statusKontrak = ref(props.filters.status_kontrak ?? '');
const namaGudang = ref(props.filters.nama_gudang ?? '');
const bulan = ref(props.filters.bulan ?? '');
const tahun = ref(props.filters.tahun ?? '');

const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const tahunOptions = (() => {
    const y = new Date().getFullYear();
    return Array.from({ length: 6 }, (_, i) => y - i);
})();

function applyFilters() {
    router.get('/rekap-surat-jalan', {
        search: search.value,
        status_kontrak: statusKontrak.value,
        nama_gudang: namaGudang.value,
        bulan: bulan.value,
        tahun: tahun.value,
    }, { preserveState: true, replace: true });
}

let searchTimer = null;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 400);
});
watch([statusKontrak, namaGudang, bulan, tahun], () => applyFilters());

// ── Helpers format ───────────────────────────────────────────
const fmt = (n) => n === null || n === undefined || n === '' ? '-' : new Intl.NumberFormat('id-ID').format(n);
const fmtKg = (n) => n === null || n === undefined || n === '' ? '-' : new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n);
const fmtRp = (n) => n === null || n === undefined || n === '' ? '-' : `Rp ${fmt(n)}`;
const fmtPersen = (n) => n === null || n === undefined || n === '' ? '-' : `${fmt(n)}%`;

const BULAN_FULL = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
function fmtTgl(str) {
    if (!str) return '-';
    const [y, m, d] = String(str).split('-');
    return `${parseInt(d)} ${BULAN_FULL[parseInt(m) - 1]} ${y}`;
}

function statusBadge(s) {
    const map = {
        'KONTRAK':     { cls: 'bg-wap-green-light text-wap-green-dark' },
        'NON KONTRAK': { cls: 'bg-gray-100 text-gray-600' },
        'CTR':         { cls: 'bg-blue-100 text-blue-700' },
        'NON CTR':     { cls: 'bg-orange-100 text-orange-700' },
    };
    return map[s] ?? { cls: 'bg-gray-100 text-gray-600' };
}

function rowBg(index) {
    return index % 2 === 1 ? 'bg-wap-green-light/60' : 'bg-white';
}

// ── Hapus ─────────────────────────────────────────────────────
const showHapus = ref(false);
const selectedItem = ref(null);

function openHapus(item) {
    selectedItem.value = item;
    showHapus.value = true;
}

function submitHapus() {
    router.delete(`/rekap-surat-jalan/${selectedItem.value.id}`, {
        onSuccess: () => { showHapus.value = false; },
    });
}

// ── Import ────────────────────────────────────────────────────
const showImport = ref(false);
const formImport = useForm({ file: null });
const importFileRef = ref(null);

function submitImport() {
    formImport.post('/rekap-surat-jalan/import', {
        forceFormData: true,
        onSuccess: () => {
            showImport.value = false;
            formImport.reset();
            if (importFileRef.value) importFileRef.value.value = '';
        },
    });
}
</script>

<template>
    <LayoutUtama title="Rekap Surat Jalan">
        <div class="space-y-4">
            <!-- Flash -->
            <div v-if="flash.success" class="flex items-center gap-2 bg-wap-green-light border border-wap-green-mid text-wap-green-dark px-4 py-3 rounded-xl text-sm font-medium">
                ✅ {{ flash.success }}
            </div>
            <div v-if="flash.error" class="flex items-center gap-2 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm font-medium">
                ❌ {{ flash.error }}
            </div>

            <!-- Header -->
            <div class="bg-white rounded-2xl border border-wap-silver-border shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-wap-silver-border bg-wap-green-light flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 class="text-lg font-bold text-wap-green-dark">🚚 Rekap Surat Jalan</h1>
                        <p class="text-xs text-wap-text-muted mt-0.5">Rekap kontrak WAP, dana, dan surat jalan per gudang</p>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <a href="/rekap-surat-jalan/template"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📄 Template
                        </a>
                        <button @click="showImport = true"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📤 Import Excel
                        </button>
                        <a href="/rekap-surat-jalan/export"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📥 Export Excel
                        </a>
                        <Link href="/rekap-surat-jalan/create"
                              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors shadow-sm">
                            ➕ Tambah Data
                        </Link>
                    </div>
                </div>

                <!-- Toolbar -->
                <div class="px-5 py-3 border-b border-wap-silver-border bg-wap-silver flex flex-wrap gap-2">
                    <input v-model="search" type="search" placeholder="🔍 Cari nama gudang / pemilik / truk..."
                           class="flex-1 min-w-[200px] sm:max-w-72 text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                    <select v-model="statusKontrak"
                            class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                        <option value="">Semua Status Kontrak</option>
                        <option v-for="s in statusList" :key="s" :value="s">{{ s }}</option>
                    </select>
                    <select v-model="namaGudang"
                            class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                        <option value="">Semua Gudang</option>
                        <option v-for="g in namaGudangList" :key="g" :value="g">{{ g }}</option>
                    </select>
                    <select v-model="bulan"
                            class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                        <option value="">Semua Bulan</option>
                        <option v-for="(b, i) in BULAN" :key="i" :value="i + 1">{{ b }}</option>
                    </select>
                    <select v-model="tahun"
                            class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                        <option value="">Semua Tahun</option>
                        <option v-for="y in tahunOptions" :key="y" :value="y">{{ y }}</option>
                    </select>
                </div>

                <!-- Table Desktop (lg+) -->
                <div class="hidden lg:block overflow-x-auto">
                    <table class="min-w-max w-full text-xs border-collapse">
                        <thead class="text-white text-[11px] uppercase tracking-wide">
                            <tr>
                                <th rowspan="3" class="sticky left-0 z-20 px-3 py-2 text-left bg-wap-green-dark border-r border-white/20 w-[100px]">FP</th>
                                <th rowspan="3" class="sticky left-[100px] z-20 px-3 py-2 text-left bg-wap-green-dark border-r border-white/20 w-[150px]">Nama Gudang</th>
                                <th rowspan="3" class="sticky left-[250px] z-20 px-3 py-2 text-left bg-wap-green-dark border-r-2 border-white/40 w-[140px]">Status Kontrak</th>
                                <th colspan="13" class="px-3 py-2 text-center bg-wap-green-dark border-r-2 border-white/40">REKAP KONTRAK WAP</th>
                                <th colspan="8" class="px-3 py-2 text-center bg-wap-green-mid border-r-2 border-white/40">REKAP DANA</th>
                                <th colspan="5" class="px-3 py-2 text-center bg-wap-green">REKAP SURAT JALAN</th>
                                <th rowspan="3" class="px-3 py-2 text-center bg-wap-green-dark">Aksi</th>
                            </tr>
                            <tr>
                                <th class="px-3 py-2 text-left bg-wap-green-dark/90 whitespace-nowrap">Batas Kontrak</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap">Total Kontrak</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap">WAP Basis</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap">Suplaayer Basis</th>
                                <th class="px-3 py-2 text-left bg-wap-green-dark/90 whitespace-nowrap">Pemilik Kontrak</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap">Kontrak Suplaayer</th>
                                <th class="px-3 py-2 text-left bg-wap-green-dark/90 whitespace-nowrap">Tgl Masuk</th>
                                <th class="px-3 py-2 text-left bg-wap-green-dark/90 whitespace-nowrap">Truk</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap">Kuantiti Awal</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap">Kuantiti Akhir</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap" title="Dihitung otomatis">Susut ⚙️</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap">Rend</th>
                                <th class="px-3 py-2 text-right bg-wap-green-dark/90 whitespace-nowrap border-r-2 border-white/40">Sisa Kontrak</th>

                                <th class="px-3 py-2 text-left bg-wap-green-mid/90 whitespace-nowrap">Urutan Pengisian</th>
                                <th class="px-3 py-2 text-right bg-wap-green-mid/90 whitespace-nowrap">Harga Jual</th>
                                <th class="px-3 py-2 text-right bg-wap-green-mid/90 whitespace-nowrap" title="Dihitung otomatis">Total Penjualan ⚙️</th>
                                <th class="px-3 py-2 text-right bg-wap-green-mid/90 whitespace-nowrap" title="Dihitung otomatis">Pajak ⚙️</th>
                                <th class="px-3 py-2 text-right bg-wap-green-mid/90 whitespace-nowrap">Tambahan Harga</th>
                                <th class="px-3 py-2 text-right bg-wap-green-mid/90 whitespace-nowrap" title="Dihitung otomatis">Jumlah Dana ⚙️</th>
                                <th class="px-3 py-2 text-right bg-wap-green-mid/90 whitespace-nowrap">Dana Masuk</th>
                                <th class="px-3 py-2 text-right bg-wap-green-mid/90 whitespace-nowrap border-r-2 border-white/40" title="Dihitung otomatis">Selisih Dana ⚙️</th>

                                <th class="px-3 py-2 text-right bg-wap-green/90 whitespace-nowrap">Harga Suplaayer</th>
                                <th class="px-3 py-2 text-right bg-wap-green/90 whitespace-nowrap">Komisi Surjal</th>
                                <th class="px-3 py-2 text-right bg-wap-green/90 whitespace-nowrap" title="Dihitung otomatis">Laba Rugi Basis ⚙️</th>
                                <th class="px-3 py-2 text-right bg-wap-green/90 whitespace-nowrap" title="Dihitung otomatis">Total Laba Rugi ⚙️</th>
                                <th class="px-3 py-2 text-right bg-wap-green/90 whitespace-nowrap" title="Dihitung otomatis">Laba Total ⚙️</th>
                            </tr>
                            <tr class="text-[10px] italic normal-case font-normal">
                                <th class="px-3 py-1 bg-wap-green-dark/70"></th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70">Kg</th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70">Rp</th>
                                <th class="px-3 py-1 bg-wap-green-dark/70"></th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70">Kg</th>
                                <th class="px-3 py-1 bg-wap-green-dark/70"></th>
                                <th class="px-3 py-1 bg-wap-green-dark/70"></th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70">Kg</th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70">Kg</th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70">Kg</th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70">%</th>
                                <th class="px-3 py-1 text-right bg-wap-green-dark/70 border-r-2 border-white/40">Kg</th>

                                <th class="px-3 py-1 bg-wap-green-mid/70"></th>
                                <th class="px-3 py-1 text-right bg-wap-green-mid/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green-mid/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green-mid/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green-mid/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green-mid/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green-mid/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green-mid/70 border-r-2 border-white/40">Rp</th>

                                <th class="px-3 py-1 text-right bg-wap-green/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green/70">Rp</th>
                                <th class="px-3 py-1 text-right bg-wap-green/70">Rp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="rekaps.data.length === 0">
                                <td colspan="30" class="px-4 py-10 text-center text-wap-text-muted text-sm">
                                    Belum ada data rekap surat jalan.
                                </td>
                            </tr>
                            <tr v-for="(item, index) in rekaps.data" :key="item.id" :class="rowBg(index)" class="hover:brightness-95 transition-[filter]">
                                <td class="sticky left-0 z-10 px-3 py-2 border-r border-wap-silver-border font-medium text-wap-text" :class="rowBg(index)">{{ item.fp ?? '-' }}</td>
                                <td class="sticky left-[100px] z-10 px-3 py-2 border-r border-wap-silver-border font-semibold text-wap-text" :class="rowBg(index)">{{ item.nama_gudang }}</td>
                                <td class="sticky left-[250px] z-10 px-3 py-2 border-r-2 border-wap-silver-border" :class="rowBg(index)">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="statusBadge(item.status_kontrak).cls">{{ item.status_kontrak }}</span>
                                </td>
                                <td class="px-3 py-2 text-wap-text-muted whitespace-nowrap">{{ fmtTgl(item.batas_kontrak) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtKg(item.total_kontrak_kg) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtRp(item.wap_basis) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtRp(item.suplaayer_basis) }}</td>
                                <td class="px-3 py-2 text-wap-text-muted whitespace-nowrap">{{ item.pemilik_kontrak ?? '-' }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtKg(item.kontrak_suplaayer_kg) }}</td>
                                <td class="px-3 py-2 text-wap-text-muted whitespace-nowrap">{{ fmtTgl(item.tgl_masuk) }}</td>
                                <td class="px-3 py-2 text-wap-text-muted whitespace-nowrap">{{ item.truk ?? '-' }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtKg(item.kuantiti_awal) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtKg(item.kuantiti_akhir) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap bg-wap-green-light" title="Dihitung otomatis">{{ fmtKg(item.susut) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtPersen(item.rend) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap border-r-2 border-wap-silver-border">{{ fmtKg(item.sisa_kontrak) }}</td>

                                <td class="px-3 py-2 text-wap-text-muted whitespace-nowrap">{{ item.urutan_pengisian ?? '-' }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtRp(item.harga_jual) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap bg-wap-green-light" title="Dihitung otomatis">{{ fmtRp(item.total_penjualan) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap bg-wap-green-light" title="Dihitung otomatis">{{ fmtRp(item.pajak) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtRp(item.tambahan_harga) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap bg-wap-green-light" title="Dihitung otomatis">{{ fmtRp(item.jumlah_dana) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtRp(item.dana_masuk) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap bg-wap-green-light border-r-2 border-wap-silver-border" title="Dihitung otomatis">{{ fmtRp(item.selisih_dana) }}</td>

                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtRp(item.harga_suplaayer) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap">{{ fmtRp(item.komisi_surjal) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap bg-wap-green-light" title="Dihitung otomatis">{{ fmtRp(item.laba_rugi_basis) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-wap-text whitespace-nowrap bg-wap-green-light" title="Dihitung otomatis">{{ fmtRp(item.total_laba_rugi_basis) }}</td>
                                <td class="px-3 py-2 text-right font-mono font-semibold whitespace-nowrap bg-wap-green-light" :class="(item.laba_total ?? 0) < 0 ? 'text-red-600' : 'text-wap-green-dark'" title="Dihitung otomatis">{{ fmtRp(item.laba_total) }}</td>

                                <td class="px-3 py-2">
                                    <div class="flex justify-center gap-1.5 flex-wrap">
                                        <Link :href="`/rekap-surat-jalan/${item.id}/edit`"
                                              class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-medium bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white transition-colors whitespace-nowrap">
                                            ✏️ Edit
                                        </Link>
                                        <button @click="openHapus(item)"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-medium bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-colors whitespace-nowrap">
                                            🗑️
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Card Mobile (< lg) -->
                <div class="lg:hidden divide-y divide-wap-silver-border">
                    <div v-if="rekaps.data.length === 0" class="px-4 py-10 text-center text-wap-text-muted text-sm">
                        Belum ada data rekap surat jalan.
                    </div>
                    <div v-for="item in rekaps.data" :key="item.id" class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold text-wap-text">{{ item.nama_gudang }}</div>
                                <div class="text-xs text-wap-text-muted mt-0.5">FP: {{ item.fp ?? '-' }}</div>
                                <div v-if="item.pemilik_kontrak" class="text-xs text-wap-text-muted">👤 {{ item.pemilik_kontrak }}</div>
                            </div>
                            <span class="shrink-0 inline-block px-2 py-0.5 rounded-full text-xs font-semibold" :class="statusBadge(item.status_kontrak).cls">
                                {{ item.status_kontrak }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="bg-wap-silver rounded-lg p-2">
                                <div class="text-wap-text-muted">Tgl Masuk</div>
                                <div class="font-semibold text-wap-text">{{ fmtTgl(item.tgl_masuk) }}</div>
                            </div>
                            <div class="bg-wap-green-light rounded-lg p-2">
                                <div class="text-wap-text-muted">Laba Total</div>
                                <div class="font-semibold" :class="(item.laba_total ?? 0) < 0 ? 'text-red-600' : 'text-wap-green-dark'">{{ fmtRp(item.laba_total) }}</div>
                            </div>
                        </div>
                        <div class="flex gap-2 flex-wrap">
                            <Link :href="`/rekap-surat-jalan/${item.id}/edit`" class="flex-1 py-2 rounded-xl text-xs font-medium bg-wap-silver text-wap-silver-dark hover:bg-wap-silver-border transition-colors text-center">
                                📋 Lihat Detail
                            </Link>
                            <button @click="openHapus(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-colors">
                                🗑️ Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="rekaps.last_page > 1" class="px-5 py-4 border-t border-wap-silver-border flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                    <p class="text-wap-text-muted">
                        Menampilkan {{ rekaps.from }}–{{ rekaps.to }} dari {{ rekaps.total }} data
                    </p>
                    <div class="flex gap-1 flex-wrap justify-center">
                        <template v-for="link in rekaps.links" :key="link.label">
                            <button v-if="link.url"
                                    @click="router.get(link.url, {}, { preserveState: true })"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                    :class="link.active ? 'bg-wap-green text-white' : 'bg-wap-silver text-wap-text-muted hover:bg-wap-silver-border'"
                                    v-html="link.label" />
                            <span v-else class="px-3 py-1.5 rounded-lg text-xs text-wap-text-muted opacity-40" v-html="link.label" />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ MODAL IMPORT ═════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showImport" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showImport = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border">
                        <h2 class="font-bold text-wap-text">📤 Import Excel Rekap Surat Jalan</h2>
                        <button @click="showImport = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitImport" class="p-5 space-y-4">
                        <div class="bg-wap-silver rounded-xl p-3 text-xs text-wap-text-muted space-y-1">
                            <p class="font-semibold text-wap-text">Panduan import:</p>
                            <p>• Kolom wajib: <strong>nama_gudang</strong>, <strong>status_kontrak</strong></p>
                            <p>• Kolom hasil rumus (susut, total_penjualan, dll) tidak perlu diisi — dihitung otomatis oleh sistem.</p>
                            <p>• Format file: .xlsx / .xls / .csv</p>
                            <p>• Unduh dulu template di bawah jika belum punya.</p>
                        </div>
                        <div class="text-center">
                            <a href="/rekap-surat-jalan/template"
                               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors border border-wap-green-mid/30">
                                📄 Download Template Excel
                            </a>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Pilih File <span class="text-red-500">*</span></label>
                            <input ref="importFileRef" type="file" accept=".xlsx,.xls,.csv" required
                                   @change="formImport.file = $event.target.files[0]"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-wap-green-light file:text-wap-green-dark hover:file:bg-wap-green-mid hover:file:text-white cursor-pointer" />
                            <p v-if="formImport.errors.file" class="text-red-500 text-xs mt-1">{{ formImport.errors.file }}</p>
                        </div>
                        <div class="flex gap-2 pt-2">
                            <button type="button" @click="showImport = false"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                                Batal
                            </button>
                            <button type="submit" :disabled="formImport.processing"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors disabled:opacity-60">
                                {{ formImport.processing ? 'Mengimport...' : 'Import Sekarang' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- ══ MODAL HAPUS ═══════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showHapus" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showHapus = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm">
                    <div class="p-6 text-center space-y-3">
                        <div class="text-5xl">🗑️</div>
                        <h2 class="font-bold text-wap-text text-lg">Hapus Data Rekap?</h2>
                        <p class="text-sm text-wap-text-muted">
                            Data rekap surat jalan <strong>{{ selectedItem?.nama_gudang }}</strong> (FP: {{ selectedItem?.fp ?? '-' }}) akan dihapus permanen.
                        </p>
                    </div>
                    <div class="px-5 pb-5 flex gap-2">
                        <button @click="showHapus = false"
                                class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                            Batal
                        </button>
                        <button @click="submitHapus"
                                class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-red-500 hover:bg-red-600 text-white transition-colors">
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </LayoutUtama>
</template>
