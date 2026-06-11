<script setup>
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    pembelians: Object,
    suppliers:  Array,
    barangs:    Array,
    filters:    Object,
});

const page  = usePage();
const flash = computed(() => page.props.flash ?? {});

const localSuppliers = ref([...props.suppliers]);
watch(() => props.suppliers, (v) => { localSuppliers.value = [...v]; });

// ── Filters ───────────────────────────────────────────────────
const filt = reactive({
    search:  props.filters.search  ?? '',
    metode:  props.filters.metode  ?? '',
    dari:    props.filters.dari    ?? '',
    sampai:  props.filters.sampai  ?? '',
});

let filtTimer;
watch(filt, () => {
    clearTimeout(filtTimer);
    filtTimer = setTimeout(() => {
        router.get('/pembelian', { ...filt }, { preserveState: true, replace: true });
    }, 400);
}, { deep: true });

function resetFilt() { filt.search = filt.metode = filt.dari = filt.sampai = ''; }
const hasFilter = computed(() => filt.search || filt.metode || filt.dari || filt.sampai);

// ── Modals ────────────────────────────────────────────────────
const showTambah   = ref(false);
const showDetail   = ref(false);
const showHapus    = ref(false);
const selectedItem = ref(null);

function openDetail(item) { selectedItem.value = item; showDetail.value = true; }
function openHapus(item)  { selectedItem.value = item; showHapus.value  = true; }

function submitHapus() {
    router.delete(`/pembelian/${selectedItem.value.id}`, {
        onSuccess: () => { showHapus.value = false; },
    });
}

// ── Tambah Form ───────────────────────────────────────────────
const emptyItem    = () => ({ barang_id: '', nama_barang: '', jumlah: 1, satuan: '', harga_satuan: '' });
const emptyPayment = () => ({ metode: 'cash', jumlah: '' });

const formTambah = useForm({
    tanggal:   new Date().toISOString().slice(0, 10),
    kontak_id: '',
    keterangan:'',
    items:     [emptyItem()],
    payments:  [emptyPayment()],
});

function openTambah() {
    formTambah.reset();
    formTambah.tanggal   = new Date().toISOString().slice(0, 10);
    formTambah.items     = [emptyItem()];
    formTambah.payments  = [emptyPayment()];
    showTambah.value = true;
}

function addRow()          { formTambah.items.push(emptyItem()); }
function removeRow(idx)    { if (formTambah.items.length > 1) formTambah.items.splice(idx, 1); }
function addPayment()      { formTambah.payments.push(emptyPayment()); }
function removePayment(i)  { if (formTambah.payments.length > 1) formTambah.payments.splice(i, 1); }

function onBarangSelect(item) {
    const b = props.barangs.find(b => b.id == item.barang_id);
    if (b) { item.nama_barang = b.nama_barang; item.satuan = b.satuan; }
}

const rowSubtotal  = (item) => (parseFloat(item.jumlah) || 0) * (parseFloat(item.harga_satuan) || 0);
const grandTotal   = computed(() => formTambah.items.reduce((s, i) => s + rowSubtotal(i), 0));
const totalDibayar = computed(() => formTambah.payments.reduce((s, p) => s + (parseFloat(p.jumlah) || 0), 0));
const sisaBelumBayar = computed(() => Math.max(0, grandTotal.value - totalDibayar.value));

// Berapa total yang dibayar pakai kasbon (untuk validasi sisa kasbon)
const kasbonPaymentTotal = computed(() =>
    formTambah.payments.filter(p => p.metode === 'kasbon').reduce((s, p) => s + (parseFloat(p.jumlah) || 0), 0)
);

function submitTambah() {
    formTambah.post('/pembelian', {
        onSuccess: () => { showTambah.value = false; },
    });
}

// ── Supplier kasbon ───────────────────────────────────────────
const selectedSupplier   = computed(() => localSuppliers.value.find(s => s.id == formTambah.kontak_id));
const supplierKasbonSisa = computed(() => Math.max(0, selectedSupplier.value?.kasbon_sisa ?? 0));

// ── Export URL ────────────────────────────────────────────────
const exportUrl = computed(() => {
    const p = new URLSearchParams();
    if (filt.search)  p.set('search',  filt.search);
    if (filt.metode)  p.set('metode',  filt.metode);
    if (filt.dari)    p.set('dari',    filt.dari);
    if (filt.sampai)  p.set('sampai',  filt.sampai);
    const qs = p.toString();
    return '/pembelian/export' + (qs ? '?' + qs : '');
});

// ── Helpers ───────────────────────────────────────────────────
const fmt     = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0);
const fmtDate = (d) => {
    if (!d) return '-';
    const [y, m, day] = d.split('-');
    const bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return `${parseInt(day)} ${bln[parseInt(m) - 1]} ${y}`;
};

const metodeMeta = {
    cash:     { label: 'Cash',     cls: 'bg-wap-green-light text-wap-green-dark' },
    transfer: { label: 'Transfer', cls: 'bg-blue-50 text-blue-700' },
    qris:     { label: 'QRIS',     cls: 'bg-purple-50 text-purple-700' },
    kasbon:   { label: 'Kasbon',   cls: 'bg-orange-100 text-orange-700' },
    kasir:    { label: 'Kasir',    cls: 'bg-emerald-50 text-emerald-700' },
    brankas:  { label: 'Brankas',  cls: 'bg-teal-50 text-teal-700' },
};

// Ringkasan metode pembayaran dari item.pembayarans
function paymentSummary(item) {
    if (!item.pembayarans?.length) return [];
    return item.pembayarans.map(p => ({
        label: metodeMeta[p.metode]?.label ?? p.metode,
        cls:   metodeMeta[p.metode]?.cls   ?? 'bg-gray-100 text-gray-700',
        jumlah: p.jumlah,
    }));
}

// ── Print struk thermal ───────────────────────────────────────
function printStruk(item) {
    const f  = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0);
    const fd = (d) => {
        if (!d) return '-';
        const [y, m, day] = String(d).split('-');
        const bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        return `${parseInt(day)} ${bln[parseInt(m) - 1]} ${y}`;
    };

    const itemsHtml = (item.details || []).map(d => `
        <div class="item-name">${d.nama_barang}</div>
        <div class="row">
            <span class="indent">${d.jumlah} ${d.satuan} &times; Rp ${f(d.harga_satuan)}</span>
            <span>Rp ${f(d.subtotal)}</span>
        </div>`).join('');

    const payments = item.pembayarans ?? [];
    const payHtml = payments.length
        ? payments.map(p => `
        <div class="row"><span>${metodeMeta[p.metode]?.label ?? p.metode}</span><span>Rp ${f(p.jumlah)}</span></div>`).join('')
        : '<div class="row"><span>Metode Bayar</span><span>-</span></div>';

    const totalDibayarStruk = payments.reduce((s, p) => s + (p.jumlah || 0), 0);
    const sisaStruk = item.total - totalDibayarStruk;
    const sisaHtml = sisaStruk > 0
        ? `<div class="row" style="color:#c00"><span>Sisa belum bayar</span><span>Rp ${f(sisaStruk)}</span></div>`
        : '';

    const keterangan = item.keterangan
        ? `<div class="row"><span>Keterangan</span><span>${item.keterangan}</span></div>` : '';

    const html = `<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Struk ${item.nomor_faktur}</title>
<style>
  @page { size: 80mm auto; margin: 3mm 2mm; }
  *     { box-sizing: border-box; margin: 0; padding: 0; }
  body  { font-family: 'Courier New', Courier, monospace; font-size: 11px; width: 76mm; color: #000; }
  .center   { text-align: center; }
  .bold     { font-weight: bold; }
  .big      { font-size: 14px; }
  .line-s   { border-top: 1px solid #000; margin: 5px 0; }
  .line-d   { border-top: 1px dashed #000; margin: 4px 0; }
  .row      { display: flex; justify-content: space-between; gap: 4px; margin: 1px 0; }
  .row span:last-child { text-align: right; white-space: nowrap; }
  .indent   { padding-left: 6px; }
  .item-name{ font-weight: bold; margin-top: 4px; }
</style></head>
<body>
  <div class="center bold big">PT WIJAYA AGRO PERKASA</div>
  <div class="center" style="font-size:9px;margin-top:1px;">Nota Pembelian</div>
  <div class="line-s"></div>
  <div class="row"><span>No. Faktur</span><span>${item.nomor_faktur}</span></div>
  <div class="row"><span>Tanggal</span><span>${fd(item.tanggal)}</span></div>
  <div class="row"><span>Supplier</span><span>${item.kontak?.nama ?? '-'}</span></div>
  ${keterangan}
  <div class="line-d"></div>
  ${itemsHtml}
  <div class="line-d"></div>
  <div class="row bold"><span>TOTAL</span><span>Rp ${f(item.total)}</span></div>
  <div class="line-d"></div>
  ${payHtml}
  ${sisaHtml}
  <div class="line-s"></div>
  <div class="center" style="margin-top:4px;">Terima kasih atas transaksi Anda!</div>
  <div style="margin-top:24mm;"></div>
</body></html>`;

    const w = window.open('', '_blank', 'width=420,height=600');
    w.document.write(html);
    w.document.close();
    w.focus();
    setTimeout(() => { w.print(); w.close(); }, 350);
}
</script>

<template>
    <LayoutUtama title="Pembelian">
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
                        <h1 class="text-lg font-bold text-wap-green-dark">🛒 Data Pembelian</h1>
                        <p class="text-xs text-wap-text-muted mt-0.5">Pencatatan pembelian barang dari supplier</p>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <a :href="exportUrl" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📥 Export Excel
                        </a>
                        <button @click="openTambah" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors shadow-sm">
                            ➕ Tambah Pembelian
                        </button>
                    </div>
                </div>

                <!-- Filter bar -->
                <div class="px-5 py-3 border-b border-wap-silver-border bg-wap-silver flex flex-wrap gap-2 items-end">
                    <input v-model="filt.search" type="search" placeholder="🔍 Faktur / supplier..."
                           class="w-full sm:w-56 text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                    <select v-model="filt.metode"
                            class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                        <option value="">Semua Metode</option>
                        <option value="cash">Cash</option>
                        <option value="transfer">Transfer</option>
                        <option value="qris">QRIS</option>
                        <option value="kasbon">Kasbon</option>
                        <option value="kasir">Kasir</option>
                        <option value="brankas">Brankas</option>
                    </select>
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
                                <th class="px-4 py-3 text-left">Nomor Faktur</th>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Supplier</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-center">Pembayaran</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wap-silver-border">
                            <tr v-if="pembelians.data.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-wap-text-muted">Belum ada data pembelian.</td>
                            </tr>
                            <tr v-for="item in pembelians.data" :key="item.id" class="hover:bg-wap-green-light/30 transition-colors">
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-wap-green-dark">{{ item.nomor_faktur }}</td>
                                <td class="px-4 py-3 text-wap-text">{{ fmtDate(item.tanggal) }}</td>
                                <td class="px-4 py-3 font-medium text-wap-text">{{ item.kontak?.nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-wap-text">Rp {{ fmt(item.total) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex flex-wrap gap-1 justify-center">
                                        <span v-if="!item.pembayarans?.length" class="text-wap-text-muted text-xs">-</span>
                                        <span v-for="p in paymentSummary(item)" :key="p.label + p.jumlah"
                                              class="inline-block px-1.5 py-0.5 rounded-full text-xs font-semibold"
                                              :class="p.cls">
                                            {{ p.label }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-1.5 flex-wrap">
                                        <button @click="openDetail(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-wap-silver text-wap-silver-dark hover:bg-wap-silver-border transition-colors">
                                            📋 Detail
                                        </button>
                                        <button @click="printStruk(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-blue-50 text-blue-700 hover:bg-blue-500 hover:text-white transition-colors">
                                            🖨️ Cetak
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
                    <div v-if="pembelians.data.length === 0" class="px-4 py-10 text-center text-wap-text-muted text-sm">Belum ada data pembelian.</div>
                    <div v-for="item in pembelians.data" :key="item.id" class="p-4 space-y-2">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <div class="font-mono text-xs font-semibold text-wap-green-dark">{{ item.nomor_faktur }}</div>
                                <div class="font-semibold text-wap-text mt-0.5">{{ item.kontak?.nama ?? '-' }}</div>
                                <div class="text-xs text-wap-text-muted">{{ fmtDate(item.tanggal) }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-mono font-bold text-wap-text">Rp {{ fmt(item.total) }}</div>
                                <div class="flex flex-wrap gap-1 justify-end mt-1">
                                    <span v-for="p in paymentSummary(item)" :key="p.label"
                                          class="inline-block px-1.5 py-0.5 rounded-full text-xs font-semibold" :class="p.cls">
                                        {{ p.label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-2 flex-wrap">
                            <button @click="openDetail(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-wap-silver text-wap-silver-dark hover:bg-wap-silver-border transition-colors">📋 Detail</button>
                            <button @click="printStruk(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-blue-50 text-blue-700 hover:bg-blue-500 hover:text-white transition-colors">🖨️ Cetak</button>
                            <button @click="openHapus(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-colors">🗑️ Hapus</button>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="pembelians.last_page > 1" class="px-5 py-4 border-t border-wap-silver-border flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                    <p class="text-wap-text-muted">Menampilkan {{ pembelians.from }}–{{ pembelians.to }} dari {{ pembelians.total }} data</p>
                    <div class="flex gap-1 flex-wrap justify-center">
                        <template v-for="link in pembelians.links" :key="link.label">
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

        <!-- ══ MODAL TAMBAH PEMBELIAN ════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showTambah" class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showTambah = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-4xl max-h-[95vh] flex flex-col">

                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border shrink-0">
                        <h2 class="font-bold text-wap-text text-base">➕ Tambah Pembelian</h2>
                        <button @click="showTambah = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>

                    <form @submit.prevent="submitTambah" class="flex flex-col flex-1 overflow-hidden">
                        <div class="overflow-y-auto flex-1 p-5 space-y-5">

                            <!-- Baris header form -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tanggal <span class="text-red-500">*</span></label>
                                    <input v-model="formTambah.tanggal" type="date" required
                                           class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Supplier <span class="text-red-500">*</span></label>
                                    <select v-model="formTambah.kontak_id" required
                                            class="w-full text-sm px-3 py-2 rounded-xl focus:outline-none focus:ring-2 focus:ring-wap-green-mid/20 bg-white transition-colors"
                                            :class="supplierKasbonSisa > 0
                                                ? 'border-2 border-orange-400 focus:border-orange-400'
                                                : 'border border-wap-silver-border focus:border-wap-green-mid'">
                                        <option value="" disabled>-- Pilih Supplier --</option>
                                        <option v-for="s in localSuppliers" :key="s.id" :value="s.id">
                                            {{ s.nama }}{{ s.kasbon_sisa > 0 ? ` 💳 kasbon Rp ${fmt(s.kasbon_sisa)}` : '' }}
                                        </option>
                                    </select>
                                    <p v-if="formTambah.errors.kontak_id" class="text-red-500 text-xs mt-1">{{ formTambah.errors.kontak_id }}</p>
                                </div>
                            </div>

                            <!-- Banner kasbon supplier -->
                            <Transition enter-active-class="transition-all duration-300 ease-out" enter-from-class="opacity-0 -translate-y-2"
                                        leave-active-class="transition-all duration-200 ease-in" leave-to-class="opacity-0 -translate-y-2">
                                <div v-if="supplierKasbonSisa > 0"
                                     class="flex items-center gap-3 px-4 py-3 rounded-2xl border-2 border-orange-300 bg-orange-50">
                                    <span class="text-2xl leading-none">💳</span>
                                    <div class="flex-1 text-sm">
                                        <div class="font-bold text-orange-800">{{ selectedSupplier?.nama }} memiliki kasbon aktif</div>
                                        <div class="text-xs text-orange-600 mt-0.5">
                                            Sisa: <strong>Rp {{ fmt(supplierKasbonSisa) }}</strong>
                                            <template v-if="kasbonPaymentTotal > 0">
                                                — dipakai: <strong>Rp {{ fmt(kasbonPaymentTotal) }}</strong>
                                                — sisa sesudah: <strong>Rp {{ fmt(supplierKasbonSisa - kasbonPaymentTotal) }}</strong>
                                            </template>
                                            <template v-else>
                                                — pilih metode "Kasbon" di bawah untuk gunakan
                                            </template>
                                        </div>
                                    </div>
                                    <div class="shrink-0 px-3 py-1.5 rounded-xl bg-orange-200 text-orange-800 text-xs font-bold font-mono">
                                        Rp {{ fmt(supplierKasbonSisa) }}
                                    </div>
                                </div>
                            </Transition>

                            <!-- Keterangan -->
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Keterangan</label>
                                <textarea v-model="formTambah.keterangan" rows="2" placeholder="Opsional..."
                                          class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 resize-none" />
                            </div>

                            <!-- Detail Barang + Pembayaran dalam satu section -->
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs font-semibold text-wap-text uppercase tracking-wide">Detail Barang <span class="text-red-500">*</span></label>
                                    <button type="button" @click="addRow"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors">
                                        ＋ Tambah Baris
                                    </button>
                                </div>

                                <div v-if="formTambah.errors.items" class="flex items-start gap-2 bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-xs text-red-700 mb-2">
                                    ❌ {{ formTambah.errors.items }}
                                </div>

                                <div class="overflow-x-auto rounded-xl border border-wap-silver-border">
                                    <table class="w-full text-sm">
                                        <thead class="bg-wap-silver text-wap-text-muted text-xs uppercase tracking-wide">
                                            <tr>
                                                <th class="px-3 py-2 text-left min-w-[200px]">Barang</th>
                                                <th class="px-3 py-2 text-left w-24">Jumlah</th>
                                                <th class="px-3 py-2 text-left w-24">Satuan</th>
                                                <th class="px-3 py-2 text-left w-36">Harga Satuan</th>
                                                <th class="px-3 py-2 text-right w-36">Subtotal</th>
                                                <th class="px-3 py-2 w-10"></th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-wap-silver-border">
                                            <tr v-for="(item, idx) in formTambah.items" :key="idx">
                                                <td class="px-2 py-2">
                                                    <select v-model="item.barang_id" @change="onBarangSelect(item)" required
                                                            class="w-full text-sm px-2 py-1.5 rounded-lg border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid">
                                                        <option value="" disabled>-- Pilih Barang --</option>
                                                        <option v-for="b in barangs" :key="b.id" :value="b.id">
                                                            {{ b.nama_barang }} (stok: {{ b.stok }} {{ b.satuan }})
                                                        </option>
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input v-model="item.jumlah" type="number" min="0.01" step="any" required
                                                           class="w-full text-sm px-2 py-1.5 rounded-lg border border-wap-silver-border focus:outline-none focus:border-wap-green-mid text-right" />
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input v-model="item.satuan" type="text" required
                                                           class="w-full text-sm px-2 py-1.5 rounded-lg border border-wap-silver-border focus:outline-none focus:border-wap-green-mid" />
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input v-model="item.harga_satuan" type="number" min="0" step="any" required
                                                           class="w-full text-sm px-2 py-1.5 rounded-lg border border-wap-silver-border focus:outline-none focus:border-wap-green-mid text-right" />
                                                </td>
                                                <td class="px-2 py-2 text-right font-mono text-xs font-semibold text-wap-text">
                                                    Rp {{ fmt(rowSubtotal(item)) }}
                                                </td>
                                                <td class="px-2 py-2 text-center">
                                                    <button type="button" @click="removeRow(idx)"
                                                            :disabled="formTambah.items.length === 1"
                                                            class="text-red-400 hover:text-red-600 disabled:opacity-20 transition-colors text-lg leading-none">
                                                        ✕
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr class="bg-wap-green-light">
                                                <td colspan="4" class="px-3 py-2 text-right text-sm font-bold text-wap-green-dark">TOTAL BARANG</td>
                                                <td class="px-2 py-2 text-right font-mono font-bold text-wap-green-dark">Rp {{ fmt(grandTotal) }}</td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>

                                <!-- ── Pembayaran ───────────────────────────── -->
                                <div class="mt-4 rounded-xl border border-wap-silver-border overflow-hidden">
                                    <div class="flex items-center justify-between px-3 py-2 bg-wap-silver">
                                        <span class="text-xs font-semibold text-wap-text uppercase tracking-wide">Pembayaran</span>
                                        <button type="button" @click="addPayment"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors">
                                            ＋ Tambah
                                        </button>
                                    </div>

                                    <div class="divide-y divide-wap-silver-border">
                                        <div v-for="(pay, i) in formTambah.payments" :key="i"
                                             class="flex items-center gap-2 px-3 py-2">
                                            <select v-model="pay.metode"
                                                    class="text-sm px-2 py-1.5 rounded-lg border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid w-36">
                                                <option value="cash">Cash</option>
                                                <option value="transfer">Transfer</option>
                                                <option value="qris">QRIS</option>
                                                <option value="kasbon" :disabled="supplierKasbonSisa <= 0">
                                                    Kasbon{{ supplierKasbonSisa > 0 ? ` (sisa ${fmt(supplierKasbonSisa)})` : ' — tidak ada' }}
                                                </option>
                                                <option value="kasir">Kasir</option>
                                                <option value="brankas">Brankas</option>
                                            </select>
                                            <input v-model="pay.jumlah" type="number" min="0.01" step="any"
                                                   placeholder="Jumlah"
                                                   class="flex-1 text-sm px-2 py-1.5 rounded-lg border border-wap-silver-border focus:outline-none focus:border-wap-green-mid text-right" />
                                            <button type="button" @click="removePayment(i)"
                                                    :disabled="formTambah.payments.length === 1"
                                                    class="text-red-400 hover:text-red-600 disabled:opacity-20 text-lg leading-none transition-colors">
                                                ✕
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Ringkasan pembayaran -->
                                    <div class="border-t border-wap-silver-border bg-wap-silver/50 px-3 py-2 space-y-1 text-sm">
                                        <div class="flex justify-between text-wap-text-muted text-xs">
                                            <span>Total barang</span>
                                            <span class="font-mono">Rp {{ fmt(grandTotal) }}</span>
                                        </div>
                                        <div class="flex justify-between text-wap-text-muted text-xs">
                                            <span>Total dibayar</span>
                                            <span class="font-mono">Rp {{ fmt(totalDibayar) }}</span>
                                        </div>
                                        <div class="flex justify-between font-bold text-sm pt-1 border-t border-wap-silver-border"
                                             :class="sisaBelumBayar > 0 ? 'text-red-600' : 'text-wap-green-dark'">
                                            <span>{{ sisaBelumBayar > 0 ? 'Sisa belum bayar' : 'Lunas' }}</span>
                                            <span class="font-mono">{{ sisaBelumBayar > 0 ? `Rp ${fmt(sisaBelumBayar)}` : '✅' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer sticky -->
                        <div class="px-5 py-4 border-t border-wap-silver-border shrink-0 flex gap-2">
                            <button type="button" @click="showTambah = false"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                                Batal
                            </button>
                            <button type="submit" :disabled="formTambah.processing"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors disabled:opacity-60">
                                {{ formTambah.processing ? 'Menyimpan...' : '💾 Simpan Pembelian' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- ══ MODAL DETAIL ══════════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showDetail && selectedItem" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showDetail = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border shrink-0">
                        <h2 class="font-bold text-wap-text">📋 Detail Pembelian</h2>
                        <button @click="showDetail = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <div class="overflow-y-auto flex-1 p-5 space-y-4">
                        <!-- Info header -->
                        <div class="bg-wap-green-light rounded-xl p-4 grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <div class="text-xs text-wap-text-muted">Nomor Faktur</div>
                                <div class="font-mono font-bold text-wap-green-dark mt-0.5">{{ selectedItem.nomor_faktur }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-wap-text-muted">Tanggal</div>
                                <div class="font-semibold text-wap-text mt-0.5">{{ fmtDate(selectedItem.tanggal) }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-wap-text-muted">Supplier</div>
                                <div class="font-semibold text-wap-text mt-0.5">{{ selectedItem.kontak?.nama ?? '-' }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-wap-text-muted">Pembayaran</div>
                                <div class="flex flex-wrap gap-1 mt-0.5">
                                    <span v-if="!selectedItem.pembayarans?.length" class="text-wap-text-muted text-xs">-</span>
                                    <span v-for="p in paymentSummary(selectedItem)" :key="p.label + p.jumlah"
                                          class="inline-block px-1.5 py-0.5 rounded-full text-xs font-semibold" :class="p.cls">
                                        {{ p.label }}
                                    </span>
                                </div>
                            </div>
                            <div v-if="selectedItem.keterangan" class="col-span-2">
                                <div class="text-xs text-wap-text-muted">Keterangan</div>
                                <div class="text-wap-text mt-0.5">{{ selectedItem.keterangan }}</div>
                            </div>
                        </div>

                        <!-- Tabel detail barang -->
                        <div>
                            <h3 class="text-xs font-semibold text-wap-text-muted uppercase tracking-wide mb-2">Daftar Barang</h3>
                            <div class="overflow-x-auto rounded-xl border border-wap-silver-border">
                                <table class="w-full text-sm">
                                    <thead class="bg-wap-silver text-wap-text-muted text-xs uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Barang</th>
                                            <th class="px-3 py-2 text-right">Jumlah</th>
                                            <th class="px-3 py-2 text-left">Satuan</th>
                                            <th class="px-3 py-2 text-right">Harga</th>
                                            <th class="px-3 py-2 text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-wap-silver-border">
                                        <tr v-for="d in selectedItem.details" :key="d.id" class="hover:bg-wap-silver/30">
                                            <td class="px-3 py-2 font-medium text-wap-text">{{ d.nama_barang }}</td>
                                            <td class="px-3 py-2 text-right font-mono">{{ d.jumlah }}</td>
                                            <td class="px-3 py-2 text-wap-text-muted">{{ d.satuan }}</td>
                                            <td class="px-3 py-2 text-right font-mono">Rp {{ fmt(d.harga_satuan) }}</td>
                                            <td class="px-3 py-2 text-right font-mono font-semibold">Rp {{ fmt(d.subtotal) }}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-wap-green-light">
                                            <td colspan="4" class="px-3 py-2 text-right font-bold text-wap-green-dark text-sm">TOTAL</td>
                                            <td class="px-3 py-2 text-right font-mono font-bold text-wap-green-dark">Rp {{ fmt(selectedItem.total) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- Rincian pembayaran -->
                        <div v-if="selectedItem.pembayarans?.length">
                            <h3 class="text-xs font-semibold text-wap-text-muted uppercase tracking-wide mb-2">Rincian Pembayaran</h3>
                            <div class="rounded-xl border border-wap-silver-border overflow-hidden">
                                <table class="w-full text-sm">
                                    <thead class="bg-wap-silver text-wap-text-muted text-xs uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Metode</th>
                                            <th class="px-3 py-2 text-right">Jumlah</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-wap-silver-border">
                                        <tr v-for="p in selectedItem.pembayarans" :key="p.id" class="hover:bg-wap-silver/30">
                                            <td class="px-3 py-2">
                                                <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold"
                                                      :class="metodeMeta[p.metode]?.cls">
                                                    {{ metodeMeta[p.metode]?.label ?? p.metode }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2 text-right font-mono font-semibold">Rp {{ fmt(p.jumlah) }}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-wap-silver/60">
                                            <td class="px-3 py-2 text-right text-xs font-semibold text-wap-text-muted">Total Dibayar</td>
                                            <td class="px-3 py-2 text-right font-mono font-semibold text-wap-green-dark">
                                                Rp {{ fmt(selectedItem.pembayarans.reduce((s, p) => s + p.jumlah, 0)) }}
                                            </td>
                                        </tr>
                                        <tr v-if="selectedItem.total - selectedItem.pembayarans.reduce((s, p) => s + p.jumlah, 0) > 0"
                                            class="bg-red-50">
                                            <td class="px-3 py-2 text-right text-xs font-semibold text-red-700">Sisa Belum Bayar</td>
                                            <td class="px-3 py-2 text-right font-mono font-semibold text-red-700">
                                                Rp {{ fmt(selectedItem.total - selectedItem.pembayarans.reduce((s, p) => s + p.jumlah, 0)) }}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="px-5 py-4 border-t border-wap-silver-border shrink-0 flex gap-2">
                        <button @click="showDetail = false"
                                class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                            Tutup
                        </button>
                        <button @click="printStruk(selectedItem)"
                                class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-blue-500 hover:bg-blue-600 text-white transition-colors">
                            🖨️ Cetak Struk
                        </button>
                    </div>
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
                        <h2 class="font-bold text-wap-text text-lg">Hapus Pembelian?</h2>
                        <p class="text-sm text-wap-text-muted">
                            Pembelian <strong>{{ selectedItem?.nomor_faktur }}</strong> akan dihapus permanen.<br />
                            Stok barang akan otomatis disesuaikan kembali.
                            <span v-if="selectedItem?.pembayarans?.some(p => p.metode === 'kasbon')"
                                  class="block mt-2 text-orange-600 font-medium">
                                ⚠️ Pembayaran kasbon akan di-reverse ke kasbon supplier.
                            </span>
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
