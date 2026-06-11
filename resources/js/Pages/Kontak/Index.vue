<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    kontaks: Object,
    filters: Object,
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});

// Filters
const search     = ref(props.filters?.search ?? '');
const filterTipe = ref(props.filters?.tipe ?? '');
let searchTimer  = null;

function applyFilter() {
    router.get(
        route('kontak.index'),
        { search: search.value || undefined, tipe: filterTipe.value || undefined },
        { preserveState: true, replace: true }
    );
}

watch(search, (val) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilter, 400);
});

watch(filterTipe, applyFilter);

// Tipe config
const tipeOptions = [
    { value: 'supplier', label: 'Supplier' },
    { value: 'buyer',    label: 'Buyer' },
    { value: 'keduanya', label: 'Keduanya' },
];

const tipeBadge = {
    supplier: { bg: 'bg-wap-green-light', text: 'text-wap-green-dark', label: 'Supplier' },
    buyer:    { bg: 'bg-wap-silver',      text: 'text-wap-silver-dark', label: 'Buyer' },
    keduanya: { bg: 'bg-wap-green-mid',   text: 'text-white',           label: 'Keduanya' },
};

// Modal state
const showForm   = ref(false);
const showDelete = ref(false);
const showImport = ref(false);
const isEditing  = ref(false);
const editingId  = ref(null);
const deletingId = ref(null);
const deletingName = ref('');

// Form
const form = useForm({
    nama:       '',
    nomor_hp:   '',
    alamat:     '',
    tipe:       'buyer',
    keterangan: '',
});

function openAdd() {
    isEditing.value = false;
    editingId.value = null;
    form.reset();
    form.tipe = 'buyer';
    form.clearErrors();
    showForm.value = true;
}

function openEdit(k) {
    isEditing.value  = true;
    editingId.value  = k.id;
    form.nama        = k.nama;
    form.nomor_hp    = k.nomor_hp ?? '';
    form.alamat      = k.alamat ?? '';
    form.tipe        = k.tipe;
    form.keterangan  = k.keterangan ?? '';
    form.clearErrors();
    showForm.value = true;
}

function submitForm() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => { showForm.value = false; form.reset(); },
    };
    isEditing.value
        ? form.put(route('kontak.update', editingId.value), opts)
        : form.post(route('kontak.store'), opts);
}

// Delete
function openDelete(k) {
    deletingId.value   = k.id;
    deletingName.value = k.nama;
    showDelete.value   = true;
}

function confirmDelete() {
    router.delete(route('kontak.destroy', deletingId.value), {
        preserveScroll: true,
        onSuccess: () => { showDelete.value = false; },
    });
}

// Import
const importForm   = useForm({ file: null });
const fileInputRef = ref(null);

function onFileChange(e) {
    importForm.file = e.target.files[0] ?? null;
}

function submitImport() {
    importForm.post(route('kontak.import'), {
        preserveScroll: true,
        onSuccess: () => {
            showImport.value = false;
            importForm.reset();
            if (fileInputRef.value) fileInputRef.value.value = '';
        },
    });
}

function pageNum(i) {
    return (props.kontaks.current_page - 1) * props.kontaks.per_page + i + 1;
}
</script>

<template>
    <Head title="Kontak" />

    <LayoutUtama>
        <template #header>
            <div>
                <h1 class="text-sm font-bold text-wap-green-dark">👥 Kontak</h1>
                <p class="text-[10px] text-wap-text-muted">Kelola data supplier, buyer, dan kontak</p>
            </div>
        </template>

        <!-- Flash -->
        <Transition enter-active-class="transition duration-300" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
            <div v-if="flash.success" class="mb-4 p-3.5 rounded-xl bg-wap-green-light border border-wap-green-mid/30 text-sm text-wap-green flex items-center gap-2">
                <i class="ti ti-circle-check text-wap-green-mid text-base flex-shrink-0"></i>
                {{ flash.success }}
            </div>
        </Transition>
        <Transition enter-active-class="transition duration-300" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
            <div v-if="flash.error" class="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-sm text-red-600 flex items-center gap-2">
                <i class="ti ti-alert-circle text-red-500 text-base flex-shrink-0"></i>
                {{ flash.error }}
            </div>
        </Transition>

        <!-- Main Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-wap-silver-border/30">

            <!-- Toolbar -->
            <div class="flex flex-col gap-3 p-4 lg:p-5 border-b border-wap-silver-border/30">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="flex-1 relative">
                        <i class="ti ti-search absolute left-3.5 top-1/2 -translate-y-1/2 text-wap-text-muted text-sm pointer-events-none"></i>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama atau nomor HP..."
                            class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-wap-silver-border text-sm bg-wap-silver focus:bg-white focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 focus:outline-none transition-all"
                        />
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <a
                            :href="route('kontak.template')"
                            class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-medium border border-wap-silver-border text-wap-text-muted hover:border-wap-green-mid hover:text-wap-green transition-all"
                        >
                            <i class="ti ti-download text-sm"></i>
                            <span class="hidden sm:inline">Template</span>
                        </a>
                        <button
                            @click="showImport = true"
                            class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-medium border border-wap-silver-border text-wap-text-muted hover:border-wap-green-mid hover:text-wap-green transition-all"
                        >
                            <i class="ti ti-file-import text-sm"></i>
                            <span class="hidden sm:inline">Import</span>
                        </button>
                        <a
                            :href="route('kontak.export')"
                            class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-medium border border-wap-silver-border text-wap-text-muted hover:border-wap-green-mid hover:text-wap-green transition-all"
                        >
                            <i class="ti ti-file-export text-sm"></i>
                            <span class="hidden sm:inline">Export</span>
                        </a>
                        <button
                            @click="openAdd"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-semibold bg-wap-green text-white hover:bg-wap-green-dark transition-all shadow-sm"
                        >
                            <i class="ti ti-plus text-sm"></i>
                            Tambah Kontak
                        </button>
                    </div>
                </div>

                <!-- Filter Tipe -->
                <div class="flex items-center gap-2 flex-wrap">
                    <button
                        @click="filterTipe = ''"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all"
                        :class="filterTipe === '' ? 'bg-wap-green-dark text-white shadow-sm' : 'bg-wap-silver text-wap-text-muted hover:bg-wap-silver-border/30'"
                    >
                        Semua
                    </button>
                    <button
                        v-for="opt in tipeOptions"
                        :key="opt.value"
                        @click="filterTipe = opt.value"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all"
                        :class="filterTipe === opt.value
                            ? 'bg-wap-green-dark text-white shadow-sm'
                            : 'bg-wap-silver text-wap-text-muted hover:bg-wap-silver-border/30'"
                    >
                        {{ opt.label }}
                    </button>
                </div>
            </div>

            <!-- Table (Desktop) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-wap-silver-border/30 bg-wap-silver/30">
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-wap-text-muted uppercase tracking-wider w-12">No</th>
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-wap-text-muted uppercase tracking-wider">Nama</th>
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-wap-text-muted uppercase tracking-wider w-36">Nomor HP</th>
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-wap-text-muted uppercase tracking-wider">Alamat</th>
                            <th class="text-center px-5 py-3 text-[10px] font-bold text-wap-text-muted uppercase tracking-wider w-28">Tipe</th>
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-wap-text-muted uppercase tracking-wider">Keterangan</th>
                            <th class="text-center px-5 py-3 text-[10px] font-bold text-wap-text-muted uppercase tracking-wider w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-wap-silver-border/20">
                        <tr v-if="kontaks.data.length === 0">
                            <td colspan="7" class="py-20 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-16 h-16 rounded-2xl bg-wap-silver flex items-center justify-center text-3xl">👥</div>
                                    <div>
                                        <p class="text-sm font-semibold text-wap-text">Belum ada data kontak</p>
                                        <p class="text-xs text-wap-text-muted mt-0.5">Tambah kontak atau import dari Excel</p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr
                            v-for="(k, i) in kontaks.data"
                            :key="k.id"
                            class="hover:bg-wap-silver/20 transition-colors"
                        >
                            <td class="px-5 py-3.5 text-wap-text-muted text-xs tabular-nums">{{ pageNum(i) }}</td>
                            <td class="px-5 py-3.5 font-semibold text-wap-text">{{ k.nama }}</td>
                            <td class="px-5 py-3.5 text-wap-text-muted text-xs">
                                <a v-if="k.nomor_hp" :href="`tel:${k.nomor_hp}`" class="hover:text-wap-green transition-colors flex items-center gap-1">
                                    <i class="ti ti-phone text-xs"></i>
                                    {{ k.nomor_hp }}
                                </a>
                                <span v-else class="text-wap-silver-border">—</span>
                            </td>
                            <td class="px-5 py-3.5 text-wap-text-muted text-xs max-w-[180px] truncate">
                                {{ k.alamat || '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold"
                                    :class="[tipeBadge[k.tipe]?.bg, tipeBadge[k.tipe]?.text]"
                                >
                                    {{ tipeBadge[k.tipe]?.label }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-wap-text-muted text-xs max-w-[160px] truncate">
                                {{ k.keterangan || '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button
                                        @click="openEdit(k)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-wap-green-light hover:bg-wap-green-mid text-wap-green hover:text-white text-xs font-medium transition-all"
                                    >
                                        ✏️ <span>Edit</span>
                                    </button>
                                    <button
                                        @click="openDelete(k)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-500 text-red-500 hover:text-white text-xs font-medium transition-all"
                                    >
                                        🗑️ <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Cards (Mobile) -->
            <div class="md:hidden divide-y divide-wap-silver-border/20">
                <div v-if="kontaks.data.length === 0" class="p-10 text-center">
                    <div class="text-4xl mb-3">👥</div>
                    <p class="text-sm font-semibold text-wap-text">Belum ada data kontak</p>
                    <p class="text-xs text-wap-text-muted mt-1">Tambah kontak atau import dari Excel</p>
                </div>
                <div
                    v-for="k in kontaks.data"
                    :key="k.id"
                    class="p-4 hover:bg-wap-silver/20 transition-colors"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="font-semibold text-wap-text text-sm">{{ k.nama }}</p>
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-semibold flex-shrink-0"
                                    :class="[tipeBadge[k.tipe]?.bg, tipeBadge[k.tipe]?.text]"
                                >
                                    {{ tipeBadge[k.tipe]?.label }}
                                </span>
                            </div>
                            <p v-if="k.nomor_hp" class="text-xs text-wap-text-muted mt-1 flex items-center gap-1">
                                <i class="ti ti-phone text-xs"></i>
                                {{ k.nomor_hp }}
                            </p>
                            <p v-if="k.alamat" class="text-xs text-wap-text-muted mt-0.5 line-clamp-1">
                                <i class="ti ti-map-pin text-xs mr-1"></i>{{ k.alamat }}
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5 flex-shrink-0 pt-0.5">
                            <button @click="openEdit(k)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-wap-green-light text-wap-green text-xs font-medium">
                                ✏️ Edit
                            </button>
                            <button @click="openDelete(k)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-red-50 text-red-500 text-xs font-medium">
                                🗑️ Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 px-5 py-4 border-t border-wap-silver-border/30">
                <p class="text-xs text-wap-text-muted">
                    <template v-if="kontaks.total > 0">
                        Menampilkan {{ kontaks.from }}–{{ kontaks.to }} dari {{ kontaks.total }} kontak
                    </template>
                    <template v-else>Tidak ada data</template>
                </p>
                <div v-if="kontaks.last_page > 1" class="flex items-center gap-1">
                    <template v-for="link in kontaks.links" :key="link.label">
                        <button
                            v-if="link.url"
                            @click="router.get(link.url, {}, { preserveState: true })"
                            class="min-w-[32px] h-8 px-2 rounded-lg text-xs font-medium transition-all"
                            :class="link.active ? 'bg-wap-green text-white shadow-sm' : 'text-wap-text-muted hover:bg-wap-silver'"
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="min-w-[32px] h-8 px-2 flex items-center justify-center text-xs text-wap-silver-border select-none"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- ===== MODAL: TAMBAH / EDIT ===== -->
        <Modal :show="showForm" max-width="lg" @close="showForm = false">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-11 h-11 rounded-xl bg-wap-green-light flex items-center justify-center text-2xl flex-shrink-0">👤</div>
                    <div>
                        <h3 class="text-base font-bold text-wap-text">{{ isEditing ? 'Edit Kontak' : 'Tambah Kontak' }}</h3>
                        <p class="text-xs text-wap-text-muted">{{ isEditing ? 'Perbarui informasi kontak' : 'Isi detail kontak baru' }}</p>
                    </div>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <div>
                        <InputLabel for="nama" value="Nama" />
                        <TextInput id="nama" v-model="form.nama" class="mt-1.5 block w-full" placeholder="Nama lengkap / nama perusahaan" required />
                        <InputError :message="form.errors.nama" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="nomor_hp" value="Nomor HP" />
                            <TextInput id="nomor_hp" v-model="form.nomor_hp" class="mt-1.5 block w-full" placeholder="08xxxxxxxxxx" />
                            <InputError :message="form.errors.nomor_hp" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="tipe" value="Tipe" />
                            <select
                                id="tipe"
                                v-model="form.tipe"
                                class="mt-1.5 block w-full rounded-xl border border-wap-silver-border bg-white px-4 py-2.5 text-sm text-wap-text shadow-sm transition-all focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 focus:outline-none"
                                required
                            >
                                <option v-for="opt in tipeOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>
                            <InputError :message="form.errors.tipe" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="alamat" value="Alamat" />
                        <textarea
                            id="alamat"
                            v-model="form.alamat"
                            rows="2"
                            placeholder="Opsional..."
                            class="mt-1.5 block w-full rounded-xl border border-wap-silver-border bg-white px-4 py-2.5 text-sm text-wap-text shadow-sm resize-none transition-all focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 focus:outline-none"
                        ></textarea>
                        <InputError :message="form.errors.alamat" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="keterangan_kontak" value="Keterangan" />
                        <textarea
                            id="keterangan_kontak"
                            v-model="form.keterangan"
                            rows="2"
                            placeholder="Opsional..."
                            class="mt-1.5 block w-full rounded-xl border border-wap-silver-border bg-white px-4 py-2.5 text-sm text-wap-text shadow-sm resize-none transition-all focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 focus:outline-none"
                        ></textarea>
                        <InputError :message="form.errors.keterangan" class="mt-1" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2 border-t border-wap-silver-border/30">
                        <SecondaryButton type="button" @click="showForm = false">Batal</SecondaryButton>
                        <PrimaryButton type="submit" :disabled="form.processing">
                            <i :class="form.processing ? 'ti ti-loader-2 animate-spin' : 'ti ti-check'" class="text-sm"></i>
                            {{ isEditing ? 'Simpan Perubahan' : 'Tambah Kontak' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- ===== MODAL: KONFIRMASI HAPUS ===== -->
        <Modal :show="showDelete" max-width="sm" @close="showDelete = false">
            <div class="p-6">
                <div class="flex flex-col items-center text-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-red-50 flex items-center justify-center text-3xl">🗑️</div>
                    <div>
                        <h3 class="text-base font-bold text-wap-text">Hapus Kontak?</h3>
                        <p class="text-sm text-wap-text-muted mt-1.5">
                            Kontak <span class="font-semibold text-wap-text">{{ deletingName }}</span> akan dihapus permanen dan tidak bisa dikembalikan.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 w-full pt-1">
                        <SecondaryButton class="flex-1 justify-center" @click="showDelete = false">Batal</SecondaryButton>
                        <button
                            @click="confirmDelete"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white text-xs font-semibold transition-all shadow-sm"
                        >
                            <i class="ti ti-trash text-sm"></i>
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </Modal>

        <!-- ===== MODAL: IMPORT EXCEL ===== -->
        <Modal :show="showImport" max-width="md" @close="showImport = false">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-5">
                    <div class="w-11 h-11 rounded-xl bg-wap-green-light flex items-center justify-center text-2xl flex-shrink-0">📥</div>
                    <div>
                        <h3 class="text-base font-bold text-wap-text">Import Data Kontak</h3>
                        <p class="text-xs text-wap-text-muted">Upload file Excel sesuai template</p>
                    </div>
                </div>

                <div class="mb-4 p-3.5 rounded-xl bg-wap-silver border border-wap-silver-border/50">
                    <p class="text-xs font-semibold text-wap-text mb-1.5">📋 Panduan Import</p>
                    <ul class="space-y-1 text-xs text-wap-text-muted list-disc list-inside">
                        <li>Download template terlebih dahulu</li>
                        <li>Kolom wajib: <code class="bg-white px-1 rounded text-wap-green-dark">nama</code>, <code class="bg-white px-1 rounded text-wap-green-dark">tipe</code></li>
                        <li>Nilai tipe: <code class="bg-white px-1 rounded text-wap-green-dark">supplier</code> / <code class="bg-white px-1 rounded text-wap-green-dark">buyer</code> / <code class="bg-white px-1 rounded text-wap-green-dark">keduanya</code></li>
                    </ul>
                </div>

                <form @submit.prevent="submitImport" class="space-y-4">
                    <div>
                        <InputLabel value="File Excel" />
                        <label class="mt-1.5 flex flex-col items-center justify-center w-full h-28 border-2 border-dashed border-wap-silver-border rounded-xl cursor-pointer hover:border-wap-green-mid hover:bg-wap-green-light/30 transition-all duration-200">
                            <div v-if="!importForm.file" class="flex flex-col items-center gap-1.5 text-wap-text-muted">
                                <i class="ti ti-cloud-upload text-3xl"></i>
                                <span class="text-xs font-medium">Klik untuk pilih file</span>
                                <span class="text-[10px]">.xlsx atau .xls, maks 5MB</span>
                            </div>
                            <div v-else class="flex flex-col items-center gap-1.5 text-wap-green">
                                <i class="ti ti-file-spreadsheet text-3xl"></i>
                                <span class="text-xs font-semibold">{{ importForm.file.name }}</span>
                            </div>
                            <input
                                ref="fileInputRef"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="onFileChange"
                            />
                        </label>
                        <InputError :message="importForm.errors.file" class="mt-1" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2 border-t border-wap-silver-border/30">
                        <SecondaryButton type="button" @click="showImport = false">Batal</SecondaryButton>
                        <PrimaryButton type="submit" :disabled="!importForm.file || importForm.processing">
                            <i :class="importForm.processing ? 'ti ti-loader-2 animate-spin' : 'ti ti-file-import'" class="text-sm"></i>
                            Import Data
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>
    </LayoutUtama>
</template>
