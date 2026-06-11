<script setup>
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    kasbons: Object,
    kontaks: { type: Array, default: () => [] },
    filters: Object,
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

function applyFilters() {
    router.get('/kasbon', { search: search.value, status: status.value }, { preserveState: true, replace: true });
}

let searchTimer = null;
watch(search, (val) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 400);
});

watch(status, () => applyFilters());

// ── Modals ────────────────────────────────────────────────────
const showTambah   = ref(false);
const showEdit     = ref(false);
const showBayar    = ref(false);
const showDetail   = ref(false);
const showHapus    = ref(false);
const showImport   = ref(false);
const selectedItem = ref(null);

function openTambah() {
    formTambah.reset();
    showTambah.value = true;
}

function openEdit(item) {
    selectedItem.value = item;
    formEdit.kontak_id    = item.kontak_id ?? '';
    formEdit.nama         = item.nama;
    formEdit.total_kasbon = item.total_kasbon;
    formEdit.keterangan   = item.keterangan ?? '';
    showEdit.value = true;
}

function openBayar(item) {
    selectedItem.value = item;
    formBayar.reset();
    formBayar.tanggal_bayar = new Date().toISOString().slice(0, 10);
    showBayar.value = true;
}

function openDetail(item) {
    selectedItem.value = item;
    showDetail.value = true;
}

function openHapus(item) {
    selectedItem.value = item;
    showHapus.value = true;
}

// ── Import ────────────────────────────────────────────────────
const formImport = useForm({ file: null });
const importFileRef = ref(null);

function submitImport() {
    formImport.post('/kasbon/import', {
        forceFormData: true,
        onSuccess: () => {
            showImport.value = false;
            formImport.reset();
            if (importFileRef.value) importFileRef.value.value = '';
        },
    });
}

// ── Forms ─────────────────────────────────────────────────────
const formEdit = useForm({
    kontak_id:    '',
    nama:         '',
    total_kasbon: '',
    keterangan:   '',
});

function submitEdit() {
    formEdit.put(`/kasbon/${selectedItem.value.id}`, {
        onSuccess: () => { showEdit.value = false; },
    });
}

const formTambah = useForm({
    kontak_id:    '',
    nama:         '',
    total_kasbon: '',
    keterangan:   '',
});

function onKontakSelect() {
    const k = props.kontaks.find(k => k.id == formTambah.kontak_id);
    if (k && !formTambah.nama) formTambah.nama = k.nama;
}

const formBayar = useForm({
    jumlah_bayar:  '',
    keterangan:    '',
    tanggal_bayar: new Date().toISOString().slice(0, 10),
});

function submitTambah() {
    formTambah.post('/kasbon', {
        onSuccess: () => { showTambah.value = false; formTambah.reset(); },
    });
}

function submitBayar() {
    formBayar.post(`/kasbon/${selectedItem.value.id}/bayar`, {
        onSuccess: () => { showBayar.value = false; formBayar.reset(); },
    });
}

function submitHapus() {
    router.delete(`/kasbon/${selectedItem.value.id}`, {
        onSuccess: () => { showHapus.value = false; },
    });
}

// ── Helpers ───────────────────────────────────────────────────
const fmt = (n) => new Intl.NumberFormat('id-ID').format(n);

const BULAN = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
function fmtTgl(str) {
    if (!str) return '-';
    const [y, m, d] = String(str).split('-');
    return `${parseInt(d)} ${BULAN[parseInt(m) - 1]} ${y}`;
}

function nilaiKasbonPenjualan(p) {
    if (p.metode_bayar === 'dp') return p.total - (p.dp_jumlah ?? 0);
    return p.total;
}

function metodeBadge(metode) {
    const map = {
        kasbon:   { text: 'KASBON',   cls: 'bg-orange-100 text-orange-700' },
        hutang:   { text: 'HUTANG',   cls: 'bg-red-100 text-red-700' },
        dp:       { text: 'DP',       cls: 'bg-blue-100 text-blue-700' },
        cash:     { text: 'CASH',     cls: 'bg-wap-green-light text-wap-green-dark' },
        transfer: { text: 'TRANSFER', cls: 'bg-cyan-100 text-cyan-700' },
        qris:     { text: 'QRIS',     cls: 'bg-purple-100 text-purple-700' },
        kasir:    { text: 'KASIR',    cls: 'bg-yellow-100 text-yellow-700' },
        brankas:  { text: 'BRANKAS',  cls: 'bg-gray-100 text-gray-700' },
    };
    return map[metode] ?? { text: (metode ?? '-').toUpperCase(), cls: 'bg-gray-100 text-gray-600' };
}

function statusBadge(item) {
    if (item.sisa <= 0) return { text: 'LUNAS', cls: 'bg-wap-green-light text-wap-green-dark' };
    return { text: 'AKTIF', cls: 'bg-orange-100 text-orange-700' };
}
</script>

<template>
    <LayoutUtama title="Kasbon">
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
                        <h1 class="text-lg font-bold text-wap-green-dark">💰 Data Kasbon</h1>
                        <p class="text-xs text-wap-text-muted mt-0.5">Pencatatan hutang/piutang buyer, supplier, dan karyawan</p>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <a href="/kasbon/template"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📄 Template
                        </a>
                        <button @click="showImport = true"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📤 Import Excel
                        </button>
                        <a href="/kasbon/export"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📥 Export Excel
                        </a>
                        <button @click="openTambah"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors shadow-sm">
                            ➕ Tambah Kasbon
                        </button>
                    </div>
                </div>

                <!-- Search + Filter -->
                <div class="px-5 py-3 border-b border-wap-silver-border bg-wap-silver flex flex-wrap gap-2">
                    <input v-model="search" type="search" placeholder="🔍 Cari nama..."
                           class="flex-1 min-w-[180px] sm:max-w-72 text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                    <select v-model="status"
                            class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif (belum lunas)</option>
                        <option value="lunas">Lunas</option>
                    </select>
                </div>

                <!-- Table Desktop -->
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-wap-silver text-wap-text-muted text-xs uppercase tracking-wide">
                            <tr>
                                <th class="px-4 py-3 text-left">Nama</th>
                                <th class="px-4 py-3 text-right">Total Kasbon</th>
                                <th class="px-4 py-3 text-right">Total Bayar</th>
                                <th class="px-4 py-3 text-right">Sisa</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wap-silver-border">
                            <tr v-if="kasbons.data.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-wap-text-muted">
                                    Belum ada data kasbon.
                                </td>
                            </tr>
                            <tr v-for="item in kasbons.data" :key="item.id"
                                class="hover:bg-wap-green-light/30 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-wap-text">{{ item.nama }}</div>
                                    <div v-if="item.kontak" class="text-xs text-wap-green-dark mt-0.5 font-medium">👤 {{ item.kontak.nama }}</div>
                                    <div v-if="item.keterangan" class="text-xs text-wap-text-muted mt-0.5 line-clamp-1">{{ item.keterangan }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-wap-text">Rp {{ fmt(item.total_kasbon) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-green-700">Rp {{ fmt(item.total_bayar) }}</td>
                                <td class="px-4 py-3 text-right font-mono font-semibold" :class="item.sisa > 0 ? 'text-red-600' : 'text-wap-green-dark'">
                                    Rp {{ fmt(item.sisa) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold"
                                          :class="statusBadge(item).cls">{{ statusBadge(item).text }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-1.5 flex-wrap">
                                        <button @click="openDetail(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-wap-silver text-wap-silver-dark hover:bg-wap-silver-border transition-colors">
                                            📋 Detail
                                        </button>
                                        <button @click="openEdit(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white transition-colors">
                                            ✏️ Edit
                                        </button>
                                        <button @click="openBayar(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors">
                                            💳 Bayar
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
                    <div v-if="kasbons.data.length === 0" class="px-4 py-10 text-center text-wap-text-muted text-sm">
                        Belum ada data kasbon.
                    </div>
                    <div v-for="item in kasbons.data" :key="item.id" class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold text-wap-text">{{ item.nama }}</div>
                                <div v-if="item.kontak" class="text-xs text-wap-green-dark font-medium">👤 {{ item.kontak.nama }}</div>
                                <div v-if="item.keterangan" class="text-xs text-wap-text-muted mt-0.5">{{ item.keterangan }}</div>
                            </div>
                            <span class="shrink-0 inline-block px-2 py-0.5 rounded-full text-xs font-semibold"
                                  :class="statusBadge(item).cls">{{ statusBadge(item).text }}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-xs">
                            <div class="bg-wap-silver rounded-lg p-2 text-center">
                                <div class="text-wap-text-muted">Kasbon</div>
                                <div class="font-semibold text-wap-text">Rp {{ fmt(item.total_kasbon) }}</div>
                            </div>
                            <div class="bg-green-50 rounded-lg p-2 text-center">
                                <div class="text-wap-text-muted">Bayar</div>
                                <div class="font-semibold text-green-700">Rp {{ fmt(item.total_bayar) }}</div>
                            </div>
                            <div class="rounded-lg p-2 text-center" :class="item.sisa > 0 ? 'bg-red-50' : 'bg-wap-green-light'">
                                <div class="text-wap-text-muted">Sisa</div>
                                <div class="font-semibold" :class="item.sisa > 0 ? 'text-red-600' : 'text-wap-green-dark'">Rp {{ fmt(item.sisa) }}</div>
                            </div>
                        </div>
                        <div class="flex gap-2 flex-wrap">
                            <button @click="openDetail(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-wap-silver text-wap-silver-dark hover:bg-wap-silver-border transition-colors">
                                📋 Detail
                            </button>
                            <button @click="openEdit(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white transition-colors">
                                ✏️ Edit
                            </button>
                            <button @click="openBayar(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors">
                                💳 Bayar
                            </button>
                            <button @click="openHapus(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-colors">
                                🗑️ Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="kasbons.last_page > 1" class="px-5 py-4 border-t border-wap-silver-border flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                    <p class="text-wap-text-muted">
                        Menampilkan {{ kasbons.from }}–{{ kasbons.to }} dari {{ kasbons.total }} data
                    </p>
                    <div class="flex gap-1 flex-wrap justify-center">
                        <template v-for="link in kasbons.links" :key="link.label">
                            <button v-if="link.url"
                                    @click="router.get(link.url, {}, { preserveState: true })"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                    :class="link.active
                                        ? 'bg-wap-green text-white'
                                        : 'bg-wap-silver text-wap-text-muted hover:bg-wap-silver-border'"
                                    v-html="link.label" />
                            <span v-else
                                  class="px-3 py-1.5 rounded-lg text-xs text-wap-text-muted opacity-40"
                                  v-html="link.label" />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ MODAL TAMBAH ══════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showTambah" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showTambah = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border">
                        <h2 class="font-bold text-wap-text">➕ Tambah Kasbon</h2>
                        <button @click="showTambah = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitTambah" class="p-5 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Link ke Buyer (Opsional)</label>
                            <select v-model="formTambah.kontak_id" @change="onKontakSelect"
                                    class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                                <option value="">-- Tidak Dilink --</option>
                                <option v-for="k in kontaks" :key="k.id" :value="k.id">{{ k.nama }}</option>
                            </select>
                            <p class="text-xs text-wap-text-muted mt-1">Link ke kontak agar kasbon otomatis terpotong saat penjualan.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nama <span class="text-red-500">*</span></label>
                            <input v-model="formTambah.nama" type="text" required placeholder="Nama peminjam"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formTambah.errors.nama" class="text-red-500 text-xs mt-1">{{ formTambah.errors.nama }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Total Kasbon (Rp) <span class="text-red-500">*</span></label>
                            <input v-model="formTambah.total_kasbon" type="number" min="1" step="any" required placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formTambah.errors.total_kasbon" class="text-red-500 text-xs mt-1">{{ formTambah.errors.total_kasbon }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Keterangan</label>
                            <textarea v-model="formTambah.keterangan" rows="2" placeholder="Opsional..."
                                      class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 resize-none" />
                        </div>
                        <div class="flex gap-2 pt-2">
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
                        <h2 class="font-bold text-wap-text">✏️ Edit Kasbon</h2>
                        <button @click="showEdit = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitEdit" class="p-5 space-y-4">
                        <!-- Link ke Buyer — kolom paling penting untuk kasbon-penjualan flow -->
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">
                                Link ke Buyer
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-orange-100 text-orange-700 text-[10px] font-bold normal-case">Wajib diisi agar warning kasbon muncul di Penjualan</span>
                            </label>
                            <select v-model="formEdit.kontak_id"
                                    class="w-full text-sm px-3 py-2 rounded-xl border bg-white focus:outline-none focus:ring-2 focus:ring-wap-green-mid/20"
                                    :class="formEdit.kontak_id ? 'border-wap-green-mid' : 'border-orange-300'">
                                <option value="">-- Tidak Dilink --</option>
                                <option v-for="k in kontaks" :key="k.id" :value="k.id">{{ k.nama }}</option>
                            </select>
                            <p v-if="!formEdit.kontak_id" class="text-orange-600 text-xs mt-1">
                                ⚠️ Belum dilink — peringatan kasbon tidak akan muncul di form penjualan.
                            </p>
                            <p v-else class="text-wap-green-dark text-xs mt-1">
                                ✅ Sudah dilink — kasbon ini akan muncul sebagai peringatan di penjualan buyer tersebut.
                            </p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nama <span class="text-red-500">*</span></label>
                            <input v-model="formEdit.nama" type="text" required
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formEdit.errors.nama" class="text-red-500 text-xs mt-1">{{ formEdit.errors.nama }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Total Kasbon (Rp) <span class="text-red-500">*</span></label>
                            <input v-model="formEdit.total_kasbon" type="number" min="1" step="any" required
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formEdit.errors.total_kasbon" class="text-red-500 text-xs mt-1">{{ formEdit.errors.total_kasbon }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Keterangan</label>
                            <textarea v-model="formEdit.keterangan" rows="2"
                                      class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 resize-none" />
                        </div>
                        <div class="flex gap-2 pt-2">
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

        <!-- ══ MODAL BAYAR ═══════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showBayar" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showBayar = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border">
                        <h2 class="font-bold text-wap-text">💳 Catat Pembayaran</h2>
                        <button @click="showBayar = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <div v-if="selectedItem" class="px-5 pt-4">
                        <div class="bg-wap-silver rounded-xl p-3 text-sm space-y-1">
                            <div class="font-semibold text-wap-text">{{ selectedItem.nama }}</div>
                            <div class="flex justify-between text-wap-text-muted">
                                <span>Sisa hutang</span>
                                <span class="font-semibold text-red-600">Rp {{ fmt(selectedItem.sisa) }}</span>
                            </div>
                        </div>
                    </div>
                    <form @submit.prevent="submitBayar" class="p-5 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Jumlah Bayar (Rp) <span class="text-red-500">*</span></label>
                            <input v-model="formBayar.jumlah_bayar" type="number" min="1" step="any" required placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formBayar.errors.jumlah_bayar" class="text-red-500 text-xs mt-1">{{ formBayar.errors.jumlah_bayar }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tanggal Bayar <span class="text-red-500">*</span></label>
                            <input v-model="formBayar.tanggal_bayar" type="date" required
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formBayar.errors.tanggal_bayar" class="text-red-500 text-xs mt-1">{{ formBayar.errors.tanggal_bayar }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Keterangan</label>
                            <textarea v-model="formBayar.keterangan" rows="2" placeholder="Opsional..."
                                      class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 resize-none" />
                        </div>
                        <div class="flex gap-2 pt-2">
                            <button type="button" @click="showBayar = false"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                                Batal
                            </button>
                            <button type="submit" :disabled="formBayar.processing"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors disabled:opacity-60">
                                {{ formBayar.processing ? 'Menyimpan...' : 'Catat Pembayaran' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- ══ MODAL DETAIL ══════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showDetail" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showDetail = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[92vh] flex flex-col">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border shrink-0">
                        <h2 class="font-bold text-wap-text">📋 Detail Kasbon</h2>
                        <button @click="showDetail = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <div v-if="selectedItem" class="overflow-y-auto flex-1">
                        <div class="px-5 py-4 space-y-5">

                            <!-- ── Ringkasan ── -->
                            <div class="bg-wap-green-light rounded-xl p-4 space-y-2">
                                <div class="font-bold text-wap-green-dark text-base">{{ selectedItem.nama }}</div>
                                <div v-if="selectedItem.keterangan" class="text-xs text-wap-text-muted">{{ selectedItem.keterangan }}</div>
                                <div class="grid grid-cols-3 gap-2 pt-1 text-center text-xs">
                                    <div class="bg-white rounded-lg p-2">
                                        <div class="text-wap-text-muted">Total Kasbon</div>
                                        <div class="font-semibold text-wap-text">Rp {{ fmt(selectedItem.total_kasbon) }}</div>
                                    </div>
                                    <div class="bg-white rounded-lg p-2">
                                        <div class="text-wap-text-muted">Sudah Dibayar</div>
                                        <div class="font-semibold text-green-700">Rp {{ fmt(selectedItem.total_bayar) }}</div>
                                    </div>
                                    <div class="bg-white rounded-lg p-2">
                                        <div class="text-wap-text-muted">Sisa</div>
                                        <div class="font-semibold" :class="selectedItem.sisa > 0 ? 'text-red-600' : 'text-wap-green-dark'">
                                            Rp {{ fmt(selectedItem.sisa) }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ── Transaksi Penjualan (sumber kasbon bertambah) ── -->
                            <div>
                                <h3 class="text-xs font-semibold text-wap-text-muted uppercase tracking-wide mb-2">
                                    🛒 Penjualan (Penambah Kasbon)
                                </h3>
                                <div v-if="!selectedItem.penjualan_sumber || selectedItem.penjualan_sumber.length === 0"
                                     class="text-center py-5 text-sm text-wap-text-muted bg-wap-silver rounded-xl">
                                    Tidak ada transaksi penjualan terkait.
                                </div>
                                <div v-else class="space-y-2">
                                    <div v-for="pjl in selectedItem.penjualan_sumber" :key="pjl.id"
                                         class="bg-wap-silver rounded-xl p-3 text-sm space-y-2">
                                        <!-- Header faktur -->
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono font-semibold text-wap-green-dark text-xs">{{ pjl.nomor_faktur }}</span>
                                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                      :class="metodeBadge(pjl.metode_bayar).cls">
                                                    {{ metodeBadge(pjl.metode_bayar).text }}
                                                </span>
                                            </div>
                                            <span class="text-xs text-wap-text-muted">{{ fmtTgl(pjl.tanggal) }}</span>
                                        </div>
                                        <!-- Item-item barang -->
                                        <div class="bg-white rounded-lg divide-y divide-wap-silver-border">
                                            <div v-for="det in pjl.details" :key="det.id"
                                                 class="px-3 py-1.5 flex justify-between items-center gap-2 text-xs">
                                                <span class="text-wap-text font-medium">{{ det.nama_barang }}</span>
                                                <span class="text-wap-text-muted shrink-0">
                                                    {{ det.jumlah }} {{ det.satuan }} × Rp {{ fmt(det.harga_satuan) }}
                                                    = <span class="font-semibold text-wap-text">Rp {{ fmt(det.subtotal) }}</span>
                                                </span>
                                            </div>
                                        </div>
                                        <!-- Footer total + nilai kasbon -->
                                        <div class="flex justify-between items-center pt-0.5 text-xs">
                                            <span class="text-wap-text-muted">Total transaksi: <span class="font-semibold text-wap-text">Rp {{ fmt(pjl.total) }}</span></span>
                                            <span v-if="pjl.metode_bayar === 'dp'" class="text-blue-700 font-semibold">
                                                Masuk kasbon: Rp {{ fmt(nilaiKasbonPenjualan(pjl)) }}
                                                <span class="font-normal text-wap-text-muted">(sisa setelah DP Rp {{ fmt(pjl.dp_jumlah) }})</span>
                                            </span>
                                            <span v-else class="text-orange-700 font-semibold">
                                                Masuk kasbon: Rp {{ fmt(nilaiKasbonPenjualan(pjl)) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ── Pembayaran via Pembelian (kasbon supplier terkurangi) ── -->
                            <div v-if="selectedItem.pembayarans && selectedItem.pembayarans.some(b => b.pembelian_id)">
                                <h3 class="text-xs font-semibold text-wap-text-muted uppercase tracking-wide mb-2">
                                    📦 Pembelian (Pengurang Kasbon)
                                </h3>
                                <div class="space-y-2">
                                    <div v-for="bayar in selectedItem.pembayarans.filter(b => b.pembelian_id)" :key="bayar.id"
                                         class="bg-wap-silver rounded-xl p-3 text-sm space-y-2">
                                        <!-- Header faktur pembelian -->
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono font-semibold text-wap-green-dark text-xs">
                                                    {{ bayar.pembelian?.nomor_faktur ?? '-' }}
                                                </span>
                                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-700">KASBON</span>
                                            </div>
                                            <span class="text-xs text-wap-text-muted">{{ fmtTgl(bayar.tanggal_bayar) }}</span>
                                        </div>
                                        <!-- Item-item barang pembelian -->
                                        <div v-if="bayar.pembelian?.details?.length" class="bg-white rounded-lg divide-y divide-wap-silver-border">
                                            <div v-for="det in bayar.pembelian.details" :key="det.id"
                                                 class="px-3 py-1.5 flex justify-between items-center gap-2 text-xs">
                                                <span class="text-wap-text font-medium">{{ det.nama_barang }}</span>
                                                <span class="text-wap-text-muted shrink-0">
                                                    {{ det.jumlah }} {{ det.satuan }} × Rp {{ fmt(det.harga_satuan) }}
                                                    = <span class="font-semibold text-wap-text">Rp {{ fmt(det.subtotal) }}</span>
                                                </span>
                                            </div>
                                        </div>
                                        <!-- Jumlah kasbon yang terpotong -->
                                        <div class="flex justify-between items-center pt-0.5 text-xs">
                                            <span class="text-wap-text-muted">Total pembelian: <span class="font-semibold text-wap-text">Rp {{ fmt(bayar.pembelian?.total ?? 0) }}</span></span>
                                            <span class="text-green-700 font-semibold">Kasbon terpotong: Rp {{ fmt(bayar.jumlah_bayar) }}</span>
                                        </div>
                                        <div v-if="bayar.keterangan" class="text-xs text-wap-text-muted">{{ bayar.keterangan }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- ── Pembayaran Langsung (manual / cash) ── -->
                            <div>
                                <h3 class="text-xs font-semibold text-wap-text-muted uppercase tracking-wide mb-2">
                                    💳 Pembayaran Langsung
                                </h3>
                                <div v-if="!selectedItem.pembayarans || selectedItem.pembayarans.filter(b => !b.pembelian_id).length === 0"
                                     class="text-center py-5 text-sm text-wap-text-muted bg-wap-silver rounded-xl">
                                    Belum ada pembayaran langsung.
                                </div>
                                <div v-else class="space-y-2">
                                    <div v-for="(bayar, idx) in selectedItem.pembayarans.filter(b => !b.pembelian_id)" :key="bayar.id"
                                         class="flex items-start gap-3 bg-wap-silver rounded-xl p-3 text-sm">
                                        <div class="flex-shrink-0 w-6 h-6 bg-wap-green-mid text-white rounded-full flex items-center justify-center text-xs font-bold">
                                            {{ idx + 1 }}
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex justify-between items-start gap-2">
                                                <span class="font-semibold text-green-700">Rp {{ fmt(bayar.jumlah_bayar) }}</span>
                                                <span class="text-xs text-wap-text-muted shrink-0">{{ fmtTgl(bayar.tanggal_bayar) }}</span>
                                            </div>
                                            <div v-if="bayar.keterangan" class="text-xs text-wap-text-muted mt-0.5">{{ bayar.keterangan }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                    <div class="px-5 py-4 border-t border-wap-silver-border shrink-0">
                        <button @click="showDetail = false"
                                class="w-full py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- ══ MODAL IMPORT ═════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showImport" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showImport = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border">
                        <h2 class="font-bold text-wap-text">📤 Import Excel Kasbon</h2>
                        <button @click="showImport = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitImport" class="p-5 space-y-4">
                        <div class="bg-wap-silver rounded-xl p-3 text-xs text-wap-text-muted space-y-1">
                            <p class="font-semibold text-wap-text">Panduan import:</p>
                            <p>• Kolom wajib: <strong>nama</strong>, <strong>total_kasbon</strong></p>
                            <p>• Kolom opsional: <strong>keterangan</strong></p>
                            <p>• Format file: .xlsx / .xls / .csv</p>
                            <p>• Unduh dulu template di bawah jika belum punya.</p>
                        </div>
                        <div class="text-center">
                            <a href="/kasbon/template"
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
                        <h2 class="font-bold text-wap-text text-lg">Hapus Data Kasbon?</h2>
                        <p class="text-sm text-wap-text-muted">
                            Data kasbon <strong>{{ selectedItem?.nama }}</strong> beserta seluruh riwayat pembayarannya akan dihapus permanen.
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
