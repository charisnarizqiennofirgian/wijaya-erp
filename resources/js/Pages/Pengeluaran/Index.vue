<script setup>
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    pengeluarans: Object,
    rekap:        Array,
    totalNominal: Number,
    filters:      Object,
});

const page  = usePage();
const flash = computed(() => page.props.flash ?? {});

// ── Filters ───────────────────────────────────────────────────
const filt = reactive({
    search: props.filters.search ?? '',
    dari:   props.filters.dari   ?? '',
    sampai: props.filters.sampai ?? '',
});

let filtTimer;
watch(filt, () => {
    clearTimeout(filtTimer);
    filtTimer = setTimeout(() => {
        router.get('/pengeluaran', { ...filt }, { preserveState: true, replace: true });
    }, 400);
}, { deep: true });

function resetFilt() { filt.search = filt.dari = filt.sampai = ''; }
const hasFilter = computed(() => filt.search || filt.dari || filt.sampai);

// ── Modals ────────────────────────────────────────────────────
const showTambah   = ref(false);
const showEdit     = ref(false);
const showHapus    = ref(false);
const selectedItem = ref(null);

// ── Form Tambah ───────────────────────────────────────────────
const formTambah = useForm({
    tanggal:    new Date().toISOString().slice(0, 10),
    kategori:   '',
    keterangan: '',
    nominal:    '',
});

function openTambah() {
    formTambah.tanggal    = new Date().toISOString().slice(0, 10);
    formTambah.kategori   = '';
    formTambah.keterangan = '';
    formTambah.nominal    = '';
    formTambah.clearErrors();
    showTambah.value      = true;
}

function submitTambah() {
    formTambah.post('/pengeluaran', {
        onSuccess: () => { showTambah.value = false; },
    });
}

// ── Form Edit ─────────────────────────────────────────────────
const formEdit = useForm({
    tanggal:    '',
    kategori:   '',
    keterangan: '',
    nominal:    '',
});

function openEdit(item) {
    selectedItem.value  = item;
    formEdit.tanggal    = item.tanggal;
    formEdit.kategori   = item.kategori;
    formEdit.keterangan = item.keterangan ?? '';
    formEdit.nominal    = item.nominal;
    showEdit.value      = true;
}

function submitEdit() {
    formEdit.put(`/pengeluaran/${selectedItem.value.id}`, {
        onSuccess: () => { showEdit.value = false; },
    });
}

// ── Hapus ─────────────────────────────────────────────────────
function openHapus(item) { selectedItem.value = item; showHapus.value = true; }

function submitHapus() {
    router.delete(`/pengeluaran/${selectedItem.value.id}`, {
        onSuccess: () => { showHapus.value = false; },
    });
}

// ── Export URL ────────────────────────────────────────────────
const exportUrl = computed(() => {
    const p = new URLSearchParams();
    if (filt.search) p.set('search', filt.search);
    if (filt.dari)   p.set('dari',   filt.dari);
    if (filt.sampai) p.set('sampai', filt.sampai);
    const qs = p.toString();
    return '/pengeluaran/export' + (qs ? '?' + qs : '');
});

// ── Helpers ───────────────────────────────────────────────────
const fmt     = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0);
const fmtDate = (d) => {
    if (!d) return '-';
    const [y, m, day] = d.split('-');
    const bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return `${parseInt(day)} ${bln[parseInt(m) - 1]} ${y}`;
};

const namaBulan = [
    '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const grandTotalRekap = computed(() => props.rekap.reduce((s, r) => s + r.total, 0));

// Highlight bulan saat ini
const now = new Date();
const isCurrentMonth = (r) => r.tahun === now.getFullYear() && r.bulan === (now.getMonth() + 1);

const kategoriOptions = ['Gaji Karyawan', 'Operasional', 'Lain-lain'];
</script>

<template>
    <LayoutUtama title="Pengeluaran">
        <div class="space-y-4">

            <!-- Flash -->
            <div v-if="flash.success" class="flex items-center gap-2 bg-wap-green-light border border-wap-green-mid text-wap-green-dark px-4 py-3 rounded-xl text-sm font-medium">
                ✅ {{ flash.success }}
            </div>
            <div v-if="flash.error" class="flex items-center gap-2 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm font-medium">
                ❌ {{ flash.error }}
            </div>

            <!-- ── CARD DETAIL ──────────────────────────────── -->
            <div class="bg-white rounded-2xl border border-wap-silver-border shadow-sm overflow-hidden">

                <!-- Header -->
                <div class="px-5 py-4 border-b border-wap-silver-border bg-wap-green-light flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 class="text-lg font-bold text-wap-green-dark">💸 Data Pengeluaran</h1>
                        <p class="text-xs text-wap-text-muted mt-0.5">Pencatatan semua pengeluaran perusahaan</p>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <a :href="exportUrl" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📥 Export Excel
                        </a>
                        <button @click="openTambah" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors shadow-sm">
                            ➕ Tambah Pengeluaran
                        </button>
                    </div>
                </div>

                <!-- Filter bar -->
                <div class="px-5 py-3 border-b border-wap-silver-border bg-wap-silver flex flex-wrap gap-2 items-end">
                    <input v-model="filt.search" type="search" placeholder="🔍 Cari kategori / keterangan..."
                           class="w-full sm:w-60 text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                    <div class="flex items-center gap-1">
                        <input v-model="filt.dari" type="date"
                               class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                        <span class="text-wap-text-muted text-xs">s/d</span>
                        <input v-model="filt.sampai" type="date"
                               class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                    </div>
                    <button v-if="hasFilter" @click="resetFilt"
                            class="text-xs px-3 py-2 rounded-xl bg-white border border-wap-silver-border text-wap-text-muted hover:bg-wap-silver transition-colors">
                        ✕ Reset
                    </button>
                </div>

                <!-- Tabel Desktop -->
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-wap-silver text-wap-text-muted text-xs uppercase tracking-wide">
                            <tr>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Kategori</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wap-silver-border">
                            <tr v-if="pengeluarans.data.length === 0">
                                <td colspan="5" class="px-4 py-10 text-center text-wap-text-muted">Belum ada data pengeluaran.</td>
                            </tr>
                            <tr v-for="item in pengeluarans.data" :key="item.id" class="hover:bg-wap-green-light/30 transition-colors">
                                <td class="px-4 py-3 text-wap-text whitespace-nowrap">{{ fmtDate(item.tanggal) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col gap-1">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-wap-silver text-wap-silver-dark w-fit">
                                            {{ item.kategori }}
                                        </span>
                                        <span v-if="item.catatan_kerja_id"
                                              class="inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-100 text-blue-700 w-fit">
                                            🔗 Catatan Kerja
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-wap-text-muted text-xs max-w-xs">
                                    <span class="line-clamp-2">{{ item.keterangan || '-' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-red-600 whitespace-nowrap">
                                    Rp {{ fmt(item.nominal) }}
                                </td>
                                <td class="px-4 py-3">
                                    <div v-if="item.catatan_kerja_id" class="flex justify-center">
                                        <span class="text-[10px] text-blue-600 bg-blue-50 px-2 py-1 rounded-lg">
                                            Edit di Catatan Kerja
                                        </span>
                                    </div>
                                    <div v-else class="flex justify-center gap-1.5">
                                        <button @click="openEdit(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors">
                                            ✏️ Edit
                                        </button>
                                        <button @click="openHapus(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-colors">
                                            🗑️ Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Card Mobile -->
                <div class="sm:hidden divide-y divide-wap-silver-border">
                    <div v-if="pengeluarans.data.length === 0" class="px-4 py-10 text-center text-wap-text-muted text-sm">Belum ada data pengeluaran.</div>
                    <div v-for="item in pengeluarans.data" :key="item.id" class="p-4 space-y-2">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap gap-1">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-wap-silver text-wap-silver-dark">{{ item.kategori }}</span>
                                    <span v-if="item.catatan_kerja_id"
                                          class="inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-100 text-blue-700">
                                        🔗 Catatan Kerja
                                    </span>
                                </div>
                                <div class="text-xs text-wap-text-muted mt-1">{{ fmtDate(item.tanggal) }}</div>
                                <div v-if="item.keterangan" class="text-sm text-wap-text mt-0.5 line-clamp-2">{{ item.keterangan }}</div>
                            </div>
                            <div class="font-mono font-bold text-red-600 shrink-0">Rp {{ fmt(item.nominal) }}</div>
                        </div>
                        <div v-if="item.catatan_kerja_id" class="text-center py-1.5 rounded-xl text-[10px] text-blue-600 bg-blue-50">
                            🔗 Dikelola dari menu Catatan Kerja
                        </div>
                        <div v-else class="flex gap-2">
                            <button @click="openEdit(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors">
                                ✏️ Edit
                            </button>
                            <button @click="openHapus(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-colors">
                                🗑️ Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Footer total -->
                <div class="px-5 py-3 border-t border-wap-silver-border bg-red-50 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <p class="text-sm text-wap-text-muted">
                        {{ hasFilter ? 'Hasil filter:' : 'Total semua:' }}
                        <strong class="text-wap-text">{{ pengeluarans.total }} transaksi</strong>
                    </p>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-wap-text-muted">Total Pengeluaran:</span>
                        <span class="text-lg font-bold font-mono text-red-600">Rp {{ fmt(totalNominal) }}</span>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="pengeluarans.last_page > 1" class="px-5 py-4 border-t border-wap-silver-border flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                    <p class="text-wap-text-muted">Menampilkan {{ pengeluarans.from }}–{{ pengeluarans.to }} dari {{ pengeluarans.total }} data</p>
                    <div class="flex gap-1 flex-wrap justify-center">
                        <template v-for="link in pengeluarans.links" :key="link.label">
                            <button v-if="link.url" @click="router.get(link.url, {}, { preserveState: true })"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                    :class="link.active ? 'bg-wap-green text-white' : 'bg-wap-silver text-wap-text-muted hover:bg-wap-silver-border'"
                                    v-html="link.label" />
                            <span v-else class="px-3 py-1.5 rounded-lg text-xs text-wap-text-muted opacity-40" v-html="link.label" />
                        </template>
                    </div>
                </div>
            </div>

            <!-- ── CARD REKAP PER BULAN ─────────────────────── -->
            <div class="bg-white rounded-2xl border border-wap-silver-border shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-wap-silver-border bg-wap-green-light">
                    <h2 class="text-base font-bold text-wap-green-dark">📊 Rekap Pengeluaran per Bulan</h2>
                    <p class="text-xs text-wap-text-muted mt-0.5">
                        {{ hasFilter ? 'Sesuai filter aktif' : 'Semua waktu' }}
                    </p>
                </div>

                <div v-if="rekap.length === 0" class="px-4 py-10 text-center text-wap-text-muted text-sm">
                    Belum ada data.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-wap-silver text-wap-text-muted text-xs uppercase tracking-wide">
                            <tr>
                                <th class="px-4 py-3 text-left">Bulan</th>
                                <th class="px-4 py-3 text-left">Tahun</th>
                                <th class="px-4 py-3 text-center">Jml Transaksi</th>
                                <th class="px-4 py-3 text-right">Total Pengeluaran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wap-silver-border">
                            <tr v-for="r in rekap" :key="`${r.tahun}-${r.bulan}`"
                                class="transition-colors"
                                :class="isCurrentMonth(r) ? 'bg-wap-green-light/60' : 'hover:bg-wap-silver/50'">
                                <td class="px-4 py-3 font-semibold" :class="isCurrentMonth(r) ? 'text-wap-green-dark' : 'text-wap-text'">
                                    {{ namaBulan[r.bulan] }}
                                    <span v-if="isCurrentMonth(r)" class="ml-1.5 text-xs font-normal bg-wap-green text-white px-1.5 py-0.5 rounded-full">Bulan ini</span>
                                </td>
                                <td class="px-4 py-3 text-wap-text-muted">{{ r.tahun }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-wap-silver text-wap-silver-dark">
                                        {{ r.jumlah }} transaksi
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-red-600">
                                    Rp {{ fmt(r.total) }}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-red-50 border-t-2 border-red-200">
                                <td colspan="2" class="px-4 py-3 font-bold text-wap-text">TOTAL KESELURUHAN</td>
                                <td class="px-4 py-3 text-center font-bold text-wap-text">
                                    {{ rekap.reduce((s, r) => s + r.jumlah, 0) }} transaksi
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-red-600 text-base">
                                    Rp {{ fmt(grandTotalRekap) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- ══ MODAL TAMBAH ══════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showTambah" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showTambah = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border">
                        <h2 class="font-bold text-wap-text">➕ Tambah Pengeluaran</h2>
                        <button @click="showTambah = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitTambah" class="p-5 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tanggal <span class="text-red-500">*</span></label>
                                <input v-model="formTambah.tanggal" type="date" required
                                       class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <p v-if="formTambah.errors.tanggal" class="text-red-500 text-xs mt-1">{{ formTambah.errors.tanggal }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                                <input v-model="formTambah.nominal" type="number" min="0" step="any" required placeholder="0"
                                       class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <p v-if="formTambah.errors.nominal" class="text-red-500 text-xs mt-1">{{ formTambah.errors.nominal }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Kategori <span class="text-red-500">*</span></label>
                            <select v-model="formTambah.kategori" required
                                    class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                                <option value="" disabled>-- Pilih Kategori --</option>
                                <option v-for="k in kategoriOptions" :key="k" :value="k">{{ k }}</option>
                            </select>
                            <p v-if="formTambah.errors.kategori" class="text-red-500 text-xs mt-1">{{ formTambah.errors.kategori }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Keterangan</label>
                            <textarea v-model="formTambah.keterangan" rows="2" placeholder="Opsional..."
                                      class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 resize-none" />
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button type="button" @click="showTambah = false"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                                Batal
                            </button>
                            <button type="submit" :disabled="formTambah.processing"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors disabled:opacity-60">
                                {{ formTambah.processing ? 'Menyimpan...' : 'Simpan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- ══ MODAL EDIT ════════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showEdit" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showEdit = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border">
                        <h2 class="font-bold text-wap-text">✏️ Edit Pengeluaran</h2>
                        <button @click="showEdit = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitEdit" class="p-5 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tanggal <span class="text-red-500">*</span></label>
                                <input v-model="formEdit.tanggal" type="date" required
                                       class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <p v-if="formEdit.errors.tanggal" class="text-red-500 text-xs mt-1">{{ formEdit.errors.tanggal }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                                <input v-model="formEdit.nominal" type="number" min="0" step="any" required
                                       class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <p v-if="formEdit.errors.nominal" class="text-red-500 text-xs mt-1">{{ formEdit.errors.nominal }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Kategori <span class="text-red-500">*</span></label>
                            <select v-model="formEdit.kategori" required
                                    class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                                <option value="" disabled>-- Pilih Kategori --</option>
                                <option v-for="k in kategoriOptions" :key="k" :value="k">{{ k }}</option>
                            </select>
                            <p v-if="formEdit.errors.kategori" class="text-red-500 text-xs mt-1">{{ formEdit.errors.kategori }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Keterangan</label>
                            <textarea v-model="formEdit.keterangan" rows="2"
                                      class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 resize-none" />
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button type="button" @click="showEdit = false"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                                Batal
                            </button>
                            <button type="submit" :disabled="formEdit.processing"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors disabled:opacity-60">
                                {{ formEdit.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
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
                        <h2 class="font-bold text-wap-text text-lg">Hapus Pengeluaran?</h2>
                        <p class="text-sm text-wap-text-muted">
                            <strong>{{ selectedItem?.kategori }}</strong> — Rp {{ fmt(selectedItem?.nominal) }}<br />
                            tanggal {{ fmtDate(selectedItem?.tanggal) }} akan dihapus permanen.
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
