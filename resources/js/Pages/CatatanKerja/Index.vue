<script setup>
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    catatanKerjas: Object,
    totalNominal:  Number,
    filters:       Object,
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
        router.get('/catatan-kerja', { ...filt }, { preserveState: true, replace: true });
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
    nama_karyawan:   '',
    tanggal:         new Date().toISOString().slice(0, 10),
    jenis_pekerjaan: '',
    nominal:         '',
    keterangan:      '',
});

function openTambah() {
    formTambah.reset();
    formTambah.tanggal = new Date().toISOString().slice(0, 10);
    showTambah.value = true;
}

function submitTambah() {
    formTambah.post('/catatan-kerja', {
        onSuccess: () => { showTambah.value = false; },
    });
}

// ── Form Edit ─────────────────────────────────────────────────
const formEdit = useForm({
    nama_karyawan:   '',
    tanggal:         '',
    jenis_pekerjaan: '',
    nominal:         '',
    keterangan:      '',
});

function openEdit(item) {
    selectedItem.value = item;
    formEdit.nama_karyawan   = item.nama_karyawan;
    formEdit.tanggal         = item.tanggal;
    formEdit.jenis_pekerjaan = item.jenis_pekerjaan;
    formEdit.nominal         = item.nominal;
    formEdit.keterangan      = item.keterangan ?? '';
    showEdit.value = true;
}

function submitEdit() {
    formEdit.put(`/catatan-kerja/${selectedItem.value.id}`, {
        onSuccess: () => { showEdit.value = false; },
    });
}

// ── Hapus ─────────────────────────────────────────────────────
function openHapus(item) { selectedItem.value = item; showHapus.value = true; }

function submitHapus() {
    router.delete(`/catatan-kerja/${selectedItem.value.id}`, {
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
    return '/catatan-kerja/export' + (qs ? '?' + qs : '');
});

// ── Helpers ───────────────────────────────────────────────────
const fmt     = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0);
const fmtDate = (d) => {
    if (!d) return '-';
    const [y, m, day] = d.split('-');
    const bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return `${parseInt(day)} ${bln[parseInt(m) - 1]} ${y}`;
};
</script>

<template>
    <LayoutUtama title="Catatan Kerja">
        <div class="space-y-4">

            <!-- Flash -->
            <div v-if="flash.success" class="flex items-center gap-2 bg-wap-green-light border border-wap-green-mid text-wap-green-dark px-4 py-3 rounded-xl text-sm font-medium">
                ✅ {{ flash.success }}
            </div>
            <div v-if="flash.error" class="flex items-center gap-2 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm font-medium">
                ❌ {{ flash.error }}
            </div>

            <div class="bg-white rounded-2xl border border-wap-silver-border shadow-sm overflow-hidden">

                <!-- Header -->
                <div class="px-5 py-4 border-b border-wap-silver-border bg-wap-green-light flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 class="text-lg font-bold text-wap-green-dark">📝 Catatan Kerja</h1>
                        <p class="text-xs text-wap-text-muted mt-0.5">Pencatatan pekerjaan harian per karyawan</p>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <a :href="exportUrl" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📥 Export Excel
                        </a>
                        <button @click="openTambah" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors shadow-sm">
                            ➕ Tambah Catatan
                        </button>
                    </div>
                </div>

                <!-- Filter bar -->
                <div class="px-5 py-3 border-b border-wap-silver-border bg-wap-silver flex flex-wrap gap-2 items-end">
                    <input v-model="filt.search" type="search" placeholder="🔍 Cari nama karyawan..."
                           class="w-full sm:w-56 text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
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
                                <th class="px-4 py-3 text-left">Nama Karyawan</th>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Jenis Pekerjaan</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wap-silver-border">
                            <tr v-if="catatanKerjas.data.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-wap-text-muted">Belum ada catatan kerja.</td>
                            </tr>
                            <tr v-for="item in catatanKerjas.data" :key="item.id" class="hover:bg-wap-green-light/30 transition-colors">
                                <td class="px-4 py-3 font-semibold text-wap-text">{{ item.nama_karyawan }}</td>
                                <td class="px-4 py-3 text-wap-text whitespace-nowrap">{{ fmtDate(item.tanggal) }}</td>
                                <td class="px-4 py-3 text-wap-text">{{ item.jenis_pekerjaan }}</td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-wap-green-dark whitespace-nowrap">
                                    Rp {{ fmt(item.nominal) }}
                                </td>
                                <td class="px-4 py-3 text-wap-text-muted text-xs max-w-xs">
                                    <span class="line-clamp-2">{{ item.keterangan || '-' }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-1.5">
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
                    <div v-if="catatanKerjas.data.length === 0" class="px-4 py-10 text-center text-wap-text-muted text-sm">Belum ada catatan kerja.</div>
                    <div v-for="item in catatanKerjas.data" :key="item.id" class="p-4 space-y-2">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold text-wap-text">{{ item.nama_karyawan }}</div>
                                <div class="text-xs text-wap-text-muted mt-0.5">{{ fmtDate(item.tanggal) }}</div>
                                <div class="text-sm text-wap-text mt-1">{{ item.jenis_pekerjaan }}</div>
                                <div v-if="item.keterangan" class="text-xs text-wap-text-muted mt-0.5 line-clamp-2">{{ item.keterangan }}</div>
                            </div>
                            <div class="shrink-0 text-right">
                                <div class="font-mono font-bold text-wap-green-dark">Rp {{ fmt(item.nominal) }}</div>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button @click="openEdit(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors">
                                ✏️ Edit
                            </button>
                            <button @click="openHapus(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-colors">
                                🗑️ Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Total Nominal -->
                <div class="px-5 py-4 border-t border-wap-silver-border bg-wap-green-light flex flex-col sm:flex-row items-center justify-between gap-2">
                    <p class="text-sm text-wap-text-muted">
                        <span v-if="hasFilter">Hasil filter: </span>
                        <span v-else>Total semua: </span>
                        <strong class="text-wap-text">{{ catatanKerjas.total }} catatan</strong>
                    </p>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-wap-text-muted">Total Nominal:</span>
                        <span class="text-lg font-bold font-mono text-wap-green-dark">Rp {{ fmt(totalNominal) }}</span>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="catatanKerjas.last_page > 1" class="px-5 py-4 border-t border-wap-silver-border flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                    <p class="text-wap-text-muted">Menampilkan {{ catatanKerjas.from }}–{{ catatanKerjas.to }} dari {{ catatanKerjas.total }} data</p>
                    <div class="flex gap-1 flex-wrap justify-center">
                        <template v-for="link in catatanKerjas.links" :key="link.label">
                            <button v-if="link.url" @click="router.get(link.url, {}, { preserveState: true })"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                    :class="link.active ? 'bg-wap-green text-white' : 'bg-wap-silver text-wap-text-muted hover:bg-wap-silver-border'"
                                    v-html="link.label" />
                            <span v-else class="px-3 py-1.5 rounded-lg text-xs text-wap-text-muted opacity-40" v-html="link.label" />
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
                        <h2 class="font-bold text-wap-text">➕ Tambah Catatan Kerja</h2>
                        <button @click="showTambah = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitTambah" class="p-5 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nama Karyawan <span class="text-red-500">*</span></label>
                                <input v-model="formTambah.nama_karyawan" type="text" required placeholder="Contoh: Budi"
                                       class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <p v-if="formTambah.errors.nama_karyawan" class="text-red-500 text-xs mt-1">{{ formTambah.errors.nama_karyawan }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tanggal <span class="text-red-500">*</span></label>
                                <input v-model="formTambah.tanggal" type="date" required
                                       class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <p v-if="formTambah.errors.tanggal" class="text-red-500 text-xs mt-1">{{ formTambah.errors.tanggal }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Jenis Pekerjaan <span class="text-red-500">*</span></label>
                            <input v-model="formTambah.jenis_pekerjaan" type="text" required placeholder="Contoh: Giling Kopi, Kirim ke Lampung"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formTambah.errors.jenis_pekerjaan" class="text-red-500 text-xs mt-1">{{ formTambah.errors.jenis_pekerjaan }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                            <input v-model="formTambah.nominal" type="number" min="0" step="any" required placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formTambah.errors.nominal" class="text-red-500 text-xs mt-1">{{ formTambah.errors.nominal }}</p>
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
                        <h2 class="font-bold text-wap-text">✏️ Edit Catatan Kerja</h2>
                        <button @click="showEdit = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitEdit" class="p-5 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nama Karyawan <span class="text-red-500">*</span></label>
                                <input v-model="formEdit.nama_karyawan" type="text" required
                                       class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <p v-if="formEdit.errors.nama_karyawan" class="text-red-500 text-xs mt-1">{{ formEdit.errors.nama_karyawan }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tanggal <span class="text-red-500">*</span></label>
                                <input v-model="formEdit.tanggal" type="date" required
                                       class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <p v-if="formEdit.errors.tanggal" class="text-red-500 text-xs mt-1">{{ formEdit.errors.tanggal }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Jenis Pekerjaan <span class="text-red-500">*</span></label>
                            <input v-model="formEdit.jenis_pekerjaan" type="text" required
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formEdit.errors.jenis_pekerjaan" class="text-red-500 text-xs mt-1">{{ formEdit.errors.jenis_pekerjaan }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                            <input v-model="formEdit.nominal" type="number" min="0" step="any" required
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formEdit.errors.nominal" class="text-red-500 text-xs mt-1">{{ formEdit.errors.nominal }}</p>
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
                        <h2 class="font-bold text-wap-text text-lg">Hapus Catatan Kerja?</h2>
                        <p class="text-sm text-wap-text-muted">
                            Catatan kerja <strong>{{ selectedItem?.nama_karyawan }}</strong>
                            — <em>{{ selectedItem?.jenis_pekerjaan }}</em><br />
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
