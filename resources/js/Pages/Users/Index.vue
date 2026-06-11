<script setup>
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    users: Array,
});

const page  = usePage();
const flash = computed(() => page.props.flash ?? {});
const me    = computed(() => page.props.auth.user);

// ── Modals ────────────────────────────────────────────────────
const showTambah   = ref(false);
const showEdit     = ref(false);
const showHapus    = ref(false);
const selectedItem = ref(null);

// ── Form Tambah ───────────────────────────────────────────────
const formTambah = useForm({
    name:     '',
    email:    '',
    password: '',
    is_admin: false,
});

function openTambah() {
    formTambah.reset();
    showTambah.value = true;
}

function submitTambah() {
    formTambah.post('/users', {
        onSuccess: () => { showTambah.value = false; formTambah.reset(); },
    });
}

// ── Form Edit ─────────────────────────────────────────────────
const formEdit = useForm({
    name:     '',
    email:    '',
    password: '',
    is_admin: false,
});

function openEdit(item) {
    selectedItem.value = item;
    formEdit.name     = item.name;
    formEdit.email    = item.email;
    formEdit.password = '';
    formEdit.is_admin = item.is_admin;
    showEdit.value    = true;
}

function submitEdit() {
    formEdit.put(`/users/${selectedItem.value.id}`, {
        onSuccess: () => { showEdit.value = false; },
    });
}

// ── Hapus ─────────────────────────────────────────────────────
function openHapus(item) {
    selectedItem.value = item;
    showHapus.value    = true;
}

function submitHapus() {
    router.delete(`/users/${selectedItem.value.id}`, {
        onSuccess: () => { showHapus.value = false; },
    });
}

// ── Helpers ───────────────────────────────────────────────────
function fmtDate(str) {
    if (!str) return '-';
    return new Date(str).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}
</script>

<template>
    <LayoutUtama title="Manajemen User">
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
                        <h1 class="text-lg font-bold text-wap-green-dark">👥 Manajemen User</h1>
                        <p class="text-xs text-wap-text-muted mt-0.5">Kelola akun pengguna sistem</p>
                    </div>
                    <button @click="openTambah"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors shadow-sm">
                        ➕ Tambah User
                    </button>
                </div>

                <!-- Tabel Desktop -->
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-wap-silver text-wap-text-muted text-xs uppercase tracking-wide">
                            <tr>
                                <th class="px-4 py-3 text-left">Nama</th>
                                <th class="px-4 py-3 text-left">Email</th>
                                <th class="px-4 py-3 text-center">Role</th>
                                <th class="px-4 py-3 text-center">Terdaftar</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wap-silver-border">
                            <tr v-for="user in users" :key="user.id" class="hover:bg-wap-green-light/30 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-wap-text">{{ user.name }}</div>
                                    <div v-if="user.id === me.id" class="text-[10px] text-wap-green-dark font-medium mt-0.5">● Akun Anda</div>
                                </td>
                                <td class="px-4 py-3 text-wap-text-muted">{{ user.email }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                          :class="user.is_admin ? 'bg-purple-100 text-purple-700' : 'bg-wap-silver text-wap-silver-dark'">
                                        {{ user.is_admin ? '👑 Admin' : '👤 User' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center text-xs text-wap-text-muted">{{ fmtDate(user.created_at) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-1.5">
                                        <button @click="openEdit(user)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white transition-colors">
                                            ✏️ Edit
                                        </button>
                                        <button @click="openHapus(user)"
                                                :disabled="user.id === me.id"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                                :class="user.id === me.id
                                                    ? 'bg-wap-silver text-wap-text-muted cursor-not-allowed opacity-50'
                                                    : 'bg-red-50 text-red-600 hover:bg-red-500 hover:text-white'">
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
                    <div v-for="user in users" :key="user.id" class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold text-wap-text">{{ user.name }}</div>
                                <div class="text-xs text-wap-text-muted mt-0.5">{{ user.email }}</div>
                                <div v-if="user.id === me.id" class="text-[10px] text-wap-green-dark font-medium mt-0.5">● Akun Anda</div>
                            </div>
                            <span class="shrink-0 inline-block px-2 py-0.5 rounded-full text-xs font-semibold"
                                  :class="user.is_admin ? 'bg-purple-100 text-purple-700' : 'bg-wap-silver text-wap-silver-dark'">
                                {{ user.is_admin ? '👑 Admin' : '👤 User' }}
                            </span>
                        </div>
                        <div class="flex gap-2">
                            <button @click="openEdit(user)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white transition-colors">
                                ✏️ Edit
                            </button>
                            <button @click="openHapus(user)"
                                    :disabled="user.id === me.id"
                                    class="flex-1 py-2 rounded-xl text-xs font-medium transition-colors"
                                    :class="user.id === me.id
                                        ? 'bg-wap-silver text-wap-text-muted cursor-not-allowed opacity-50'
                                        : 'bg-red-50 text-red-600 hover:bg-red-500 hover:text-white'">
                                🗑️ Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Footer count -->
                <div class="px-5 py-3 border-t border-wap-silver-border bg-wap-silver text-xs text-wap-text-muted">
                    Total {{ users.length }} user terdaftar
                </div>
            </div>
        </div>

        <!-- ══ MODAL TAMBAH ══════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showTambah" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showTambah = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border">
                        <h2 class="font-bold text-wap-text">➕ Tambah User Baru</h2>
                        <button @click="showTambah = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitTambah" class="p-5 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input v-model="formTambah.name" type="text" required placeholder="Nama pengguna"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formTambah.errors.name" class="text-red-500 text-xs mt-1">{{ formTambah.errors.name }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Email <span class="text-red-500">*</span></label>
                            <input v-model="formTambah.email" type="email" required placeholder="email@domain.com"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formTambah.errors.email" class="text-red-500 text-xs mt-1">{{ formTambah.errors.email }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Password <span class="text-red-500">*</span></label>
                            <input v-model="formTambah.password" type="password" required placeholder="Min. 6 karakter"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formTambah.errors.password" class="text-red-500 text-xs mt-1">{{ formTambah.errors.password }}</p>
                        </div>
                        <div class="flex items-center gap-3 bg-wap-silver rounded-xl px-4 py-3">
                            <input v-model="formTambah.is_admin" type="checkbox" id="tambah-is-admin"
                                   class="w-4 h-4 rounded accent-purple-600" />
                            <label for="tambah-is-admin" class="text-sm font-medium text-wap-text cursor-pointer select-none">
                                👑 Jadikan Admin
                            </label>
                            <span class="text-xs text-wap-text-muted">(bisa kelola user)</span>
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
                        <h2 class="font-bold text-wap-text">✏️ Edit User</h2>
                        <button @click="showEdit = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitEdit" class="p-5 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input v-model="formEdit.name" type="text" required
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formEdit.errors.name" class="text-red-500 text-xs mt-1">{{ formEdit.errors.name }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Email <span class="text-red-500">*</span></label>
                            <input v-model="formEdit.email" type="email" required
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formEdit.errors.email" class="text-red-500 text-xs mt-1">{{ formEdit.errors.email }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Password Baru <span class="text-wap-text-muted font-normal normal-case">(kosongkan jika tidak diubah)</span></label>
                            <input v-model="formEdit.password" type="password" placeholder="Min. 6 karakter"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formEdit.errors.password" class="text-red-500 text-xs mt-1">{{ formEdit.errors.password }}</p>
                        </div>
                        <div class="flex items-center gap-3 bg-wap-silver rounded-xl px-4 py-3">
                            <input v-model="formEdit.is_admin" type="checkbox" id="edit-is-admin"
                                   :disabled="selectedItem?.id === me.id"
                                   class="w-4 h-4 rounded accent-purple-600 disabled:cursor-not-allowed" />
                            <label for="edit-is-admin" class="text-sm font-medium text-wap-text cursor-pointer select-none">
                                👑 Status Admin
                            </label>
                            <span v-if="selectedItem?.id === me.id" class="text-xs text-orange-600">(tidak bisa diubah sendiri)</span>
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
                        <h2 class="font-bold text-wap-text text-lg">Hapus User?</h2>
                        <p class="text-sm text-wap-text-muted">
                            Akun <strong>{{ selectedItem?.name }}</strong> ({{ selectedItem?.email }}) akan dihapus permanen.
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
