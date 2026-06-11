<script setup>
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    penjualans: Object,
    buyers:     Array,
    barangs:    Array,
    filters:    Object,
});

const page  = usePage();
const flash = computed(() => page.props.flash ?? {});

// ── Local buyers list (bisa diperbarui tanpa full reload) ─────
const localBuyers      = ref([...props.buyers]);
const pendingBuyerName = ref('');

watch(() => props.buyers, (updated) => {
    localBuyers.value = [...updated];
    if (pendingBuyerName.value) {
        const found = updated.find(b => b.nama === pendingBuyerName.value);
        if (found) { formTambah.kontak_id = found.id; pendingBuyerName.value = ''; }
    }
});

// ── Filters ───────────────────────────────────────────────────
const filt = reactive({
    search:       props.filters.search       ?? '',
    metode_bayar: props.filters.metode_bayar ?? '',
    dari:         props.filters.dari         ?? '',
    sampai:       props.filters.sampai       ?? '',
});

let filtTimer;
watch(filt, () => {
    clearTimeout(filtTimer);
    filtTimer = setTimeout(() => {
        router.get('/penjualan', { ...filt }, { preserveState: true, replace: true });
    }, 400);
}, { deep: true });

function resetFilt() { filt.search = filt.metode_bayar = filt.dari = filt.sampai = ''; }
const hasFilter = computed(() => filt.search || filt.metode_bayar || filt.dari || filt.sampai);

// ── Modals ────────────────────────────────────────────────────
const showTambah   = ref(false);
const showDetail   = ref(false);
const showHapus    = ref(false);
const showLunasi   = ref(false);
const selectedItem = ref(null);

function openDetail(item)  { selectedItem.value = item; showDetail.value = true; }
function openHapus(item)   { selectedItem.value = item; showHapus.value  = true; }
function openLunasi(item)  { selectedItem.value = item; showLunasi.value = true; }

function submitHapus() {
    router.delete(`/penjualan/${selectedItem.value.id}`, {
        onSuccess: () => { showHapus.value = false; },
    });
}

function submitLunasi() {
    router.post(`/penjualan/${selectedItem.value.id}/lunasi-dp`, {}, {
        onSuccess: () => { showLunasi.value = false; },
    });
}

// ── Quick-Add Buyer ───────────────────────────────────────────
const showAddBuyer = ref(false);
const formAddBuyer = useForm({
    nama:       '',
    nomor_hp:   '',
    tipe:       'buyer',
    alamat:     '',
    keterangan: '',
});

function openAddBuyer() {
    formAddBuyer.reset();
    formAddBuyer.tipe = 'buyer';
    showAddBuyer.value = true;
}

function submitAddBuyer() {
    pendingBuyerName.value = formAddBuyer.nama;
    formAddBuyer.post('/kontak', {
        preserveState:  true,
        preserveScroll: true,
        onSuccess: () => {
            showAddBuyer.value = false;
            router.reload({
                only:           ['buyers'],
                preserveState:  true,
                preserveScroll: true,
            });
        },
        onError: () => { pendingBuyerName.value = ''; },
    });
}

// ── Tambah Form ───────────────────────────────────────────────
const emptyItem = () => ({ barang_id: '', nama_barang: '', jumlah: 1, satuan: '', harga_satuan: '' });

const formTambah = useForm({
    tanggal:      new Date().toISOString().slice(0, 10),
    kontak_id:    '',
    metode_bayar: 'cash',
    dp_jumlah:    '',
    tujuan_kas:   '',
    keterangan:   '',
    items:        [emptyItem()],
});

function openTambah() {
    formTambah.reset();
    formTambah.tanggal      = new Date().toISOString().slice(0, 10);
    formTambah.metode_bayar = 'cash';
    formTambah.dp_jumlah    = '';
    formTambah.tujuan_kas   = '';
    formTambah.items        = [emptyItem()];
    showTambah.value = true;
}

function addRow()       { formTambah.items.push(emptyItem()); }
function removeRow(idx) { if (formTambah.items.length > 1) formTambah.items.splice(idx, 1); }

function onBarangSelect(item) {
    const b = props.barangs.find(b => b.id == item.barang_id);
    if (b) { item.nama_barang = b.nama_barang; item.satuan = b.satuan; }
}

// Hitung total permintaan per barang (untuk warning multi-baris)
const requestedPerBarang = computed(() => {
    const map = {};
    formTambah.items.forEach(item => {
        if (item.barang_id) {
            map[item.barang_id] = (map[item.barang_id] || 0) + (parseFloat(item.jumlah) || 0);
        }
    });
    return map;
});

function stockWarning(item) {
    if (!item.barang_id) return null;
    const b = props.barangs.find(b => b.id == item.barang_id);
    if (!b) return null;
    const totalDiminta = requestedPerBarang.value[item.barang_id] || 0;
    if (totalDiminta > b.stok) {
        return `⚠️ Stok tersedia: ${b.stok} ${b.satuan} — diminta total: ${totalDiminta}`;
    }
    return null;
}

const rowSubtotal = (item) => (parseFloat(item.jumlah) || 0) * (parseFloat(item.harga_satuan) || 0);
const grandTotal  = computed(() => formTambah.items.reduce((s, i) => s + rowSubtotal(i), 0));

function submitTambah() {
    formTambah.post('/penjualan', {
        onSuccess: () => { showTambah.value = false; },
    });
}

// ── Export URL (ikut filter aktif) ────────────────────────────
const exportUrl = computed(() => {
    const p = new URLSearchParams();
    if (filt.search)       p.set('search',       filt.search);
    if (filt.metode_bayar) p.set('metode_bayar', filt.metode_bayar);
    if (filt.dari)         p.set('dari',         filt.dari);
    if (filt.sampai)       p.set('sampai',       filt.sampai);
    const qs = p.toString();
    return '/penjualan/export' + (qs ? '?' + qs : '');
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
    hutang:   { label: 'Hutang',   cls: 'bg-red-100 text-red-700' },
    dp:       { label: 'DP',       cls: 'bg-yellow-100 text-yellow-700' },
};

// ── Kasbon awareness ─────────────────────────────────────────
const selectedBuyer   = computed(() => localBuyers.value.find(b => b.id == formTambah.kontak_id));
const buyerKasbonSisa = computed(() => Math.max(0, selectedBuyer.value?.kasbon_sisa ?? 0));
// kasbon di penjualan = buyer ambil barang on credit, TAMBAH ke kasbon (tidak potong)
const kasbonTambah   = computed(() => grandTotal.value);
const bersihDiterima = computed(() => {
    if (formTambah.metode_bayar === 'kasbon' || formTambah.metode_bayar === 'hutang') return 0;
    return grandTotal.value;
});
const netDenganKasbon = computed(() => grandTotal.value - buyerKasbonSisa.value);

// ── DP awareness ─────────────────────────────────────────────
const dpJumlahVal = computed(() => parseFloat(formTambah.dp_jumlah) || 0);
const dpSisa      = computed(() => Math.max(0, grandTotal.value - dpJumlahVal.value));

// ── Print struk thermal ───────────────────────────────────────
function printStruk(item) {
    const f = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0);
    const fd = (d) => {
        if (!d) return '-';
        const [y, m, day] = String(d).split('-');
        const bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        return `${parseInt(day)} ${bln[parseInt(m) - 1]} ${y}`;
    };
    const metodeLabel = { cash:'Cash', transfer:'Transfer', qris:'QRIS', kasbon:'Kasbon', hutang:'Hutang', dp:'DP' };

    const itemsHtml = (item.details || []).map(d => `
        <div class="item-name">${d.nama_barang}</div>
        <div class="row">
            <span class="indent">${d.jumlah} ${d.satuan} &times; Rp ${f(d.harga_satuan)}</span>
            <span>Rp ${f(d.subtotal)}</span>
        </div>`).join('');

    const tujuanLabel = { kasir: 'Kasir', brankas: 'Brankas' };
    let payHtml = `<div class="row"><span>Metode Bayar</span><span>${metodeLabel[item.metode_bayar] ?? item.metode_bayar}</span></div>`;
    if (item.tujuan_kas) {
        payHtml += `<div class="row"><span>Tujuan Kas</span><span>${tujuanLabel[item.tujuan_kas] ?? item.tujuan_kas}</span></div>`;
    }
    if (item.metode_bayar === 'kasbon' && item.kasbon_potongan > 0) {
        // Legacy record
        payHtml += `
        <div class="row"><span>Dipotong Kasbon</span><span>- Rp ${f(item.kasbon_potongan)}</span></div>
        <div class="row bold"><span>Bersih Diterima</span><span>Rp ${f(item.total - item.kasbon_potongan)}</span></div>`;
    } else if (item.metode_bayar === 'kasbon') {
        payHtml += `
        <div class="row"><span>Ditambah ke Kasbon</span><span>+ Rp ${f(item.total)}</span></div>
        <div class="row bold"><span>Tunai Diterima</span><span>Rp 0</span></div>`;
    } else if (item.metode_bayar === 'hutang') {
        payHtml += `
        <div class="row"><span>Dicatat sebagai hutang</span><span>Rp ${f(item.total)}</span></div>
        <div class="row bold"><span>Bersih Diterima</span><span>Rp 0</span></div>`;
    } else if (item.metode_bayar === 'dp') {
        payHtml += `
        <div class="row"><span>DP Diterima</span><span>Rp ${f(item.dp_jumlah)}</span></div>
        <div class="row"><span>Sisa Hutang</span><span>Rp ${f(item.total - (item.dp_jumlah ?? 0))}</span></div>`;
    }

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
  <div class="center" style="font-size:9px;margin-top:1px;">Nota Penjualan</div>
  <div class="line-s"></div>
  <div class="row"><span>No. Faktur</span><span>${item.nomor_faktur}</span></div>
  <div class="row"><span>Tanggal</span><span>${fd(item.tanggal)}</span></div>
  <div class="row"><span>Buyer</span><span>${item.kontak?.nama ?? '-'}</span></div>
  ${keterangan}
  <div class="line-d"></div>
  ${itemsHtml}
  <div class="line-d"></div>
  <div class="row bold"><span>TOTAL</span><span>Rp ${f(item.total)}</span></div>
  ${payHtml}
  <div class="line-s"></div>
  <div class="center" style="margin-top:4px;">Terima kasih atas pembelian Anda!</div>
  <div class="center" style="font-size:9px;margin-top:2px;">Barang yang sudah dibeli tidak dapat</div>
  <div class="center" style="font-size:9px;">dikembalikan tanpa persetujuan toko.</div>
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
    <LayoutUtama title="Penjualan">
        <div class="space-y-4">

            <!-- Flash -->
            <div v-if="flash.success" class="flex items-center gap-2 bg-wap-green-light border border-wap-green-mid text-wap-green-dark px-4 py-3 rounded-xl text-sm font-medium">
                ✅ {{ flash.success }}
            </div>
            <div v-if="flash.error" class="flex items-center gap-2 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm font-medium">
                ❌ {{ flash.error }}
            </div>

            <!-- Card -->
            <div class="bg-white rounded-2xl border border-wap-silver-border shadow-sm overflow-hidden">

                <!-- Header -->
                <div class="px-5 py-4 border-b border-wap-silver-border bg-wap-green-light flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 class="text-lg font-bold text-wap-green-dark">🧾 Data Penjualan</h1>
                        <p class="text-xs text-wap-text-muted mt-0.5">Pencatatan penjualan barang ke buyer</p>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <a :href="exportUrl" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium bg-white border border-wap-silver-border text-wap-silver-dark hover:bg-wap-silver transition-colors">
                            📥 Export Excel
                        </a>
                        <button @click="openTambah" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors shadow-sm">
                            ➕ Tambah Penjualan
                        </button>
                    </div>
                </div>

                <!-- Filter bar -->
                <div class="px-5 py-3 border-b border-wap-silver-border bg-wap-silver flex flex-wrap gap-2 items-end">
                    <input v-model="filt.search" type="search" placeholder="🔍 Faktur / buyer..."
                           class="w-full sm:w-56 text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                    <select v-model="filt.metode_bayar"
                            class="text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                        <option value="">Semua Metode</option>
                        <option value="cash">Cash</option>
                        <option value="transfer">Transfer</option>
                        <option value="qris">QRIS</option>
                        <option value="kasbon">Kasbon</option>
                        <option value="hutang">Hutang</option>
                        <option value="dp">DP</option>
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
                                <th class="px-4 py-3 text-left">Buyer</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-center">Metode</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wap-silver-border">
                            <tr v-if="penjualans.data.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-wap-text-muted">Belum ada data penjualan.</td>
                            </tr>
                            <tr v-for="item in penjualans.data" :key="item.id" class="hover:bg-wap-green-light/30 transition-colors">
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-wap-green-dark">{{ item.nomor_faktur }}</td>
                                <td class="px-4 py-3 text-wap-text">{{ fmtDate(item.tanggal) }}</td>
                                <td class="px-4 py-3 font-medium text-wap-text">{{ item.kontak?.nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-wap-text">Rp {{ fmt(item.total) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold"
                                          :class="metodeMeta[item.metode_bayar]?.cls">
                                        {{ metodeMeta[item.metode_bayar]?.label }}
                                    </span>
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
                                        <template v-if="item.metode_bayar === 'dp'">
                                            <button v-if="!item.dp_lunas"
                                                    @click="openLunasi(item)"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-yellow-100 text-yellow-800 hover:bg-yellow-400 hover:text-white transition-colors">
                                                💳 Lunasi DP
                                            </button>
                                            <span v-else class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-wap-green-light text-wap-green-dark">
                                                ✅ Lunas
                                            </span>
                                        </template>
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
                    <div v-if="penjualans.data.length === 0" class="px-4 py-10 text-center text-wap-text-muted text-sm">Belum ada data penjualan.</div>
                    <div v-for="item in penjualans.data" :key="item.id" class="p-4 space-y-2">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <div class="font-mono text-xs font-semibold text-wap-green-dark">{{ item.nomor_faktur }}</div>
                                <div class="font-semibold text-wap-text mt-0.5">{{ item.kontak?.nama ?? '-' }}</div>
                                <div class="text-xs text-wap-text-muted">{{ fmtDate(item.tanggal) }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-mono font-bold text-wap-text">Rp {{ fmt(item.total) }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-semibold"
                                      :class="metodeMeta[item.metode_bayar]?.cls">
                                    {{ metodeMeta[item.metode_bayar]?.label }}
                                </span>
                            </div>
                        </div>
                        <div class="flex gap-2 flex-wrap">
                            <button @click="openDetail(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-wap-silver text-wap-silver-dark hover:bg-wap-silver-border transition-colors">
                                📋 Detail
                            </button>
                            <button @click="printStruk(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-blue-50 text-blue-700 hover:bg-blue-500 hover:text-white transition-colors">
                                🖨️ Cetak
                            </button>
                            <template v-if="item.metode_bayar === 'dp'">
                                <button v-if="!item.dp_lunas"
                                        @click="openLunasi(item)"
                                        class="flex-1 py-2 rounded-xl text-xs font-medium bg-yellow-100 text-yellow-800 hover:bg-yellow-400 hover:text-white transition-colors">
                                    💳 Lunasi DP
                                </button>
                                <span v-else class="flex-1 py-2 rounded-xl text-xs font-medium bg-wap-green-light text-wap-green-dark text-center">
                                    ✅ Lunas
                                </span>
                            </template>
                            <button @click="openHapus(item)" class="flex-1 py-2 rounded-xl text-xs font-medium bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-colors">
                                🗑️ Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="penjualans.last_page > 1" class="px-5 py-4 border-t border-wap-silver-border flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                    <p class="text-wap-text-muted">Menampilkan {{ penjualans.from }}–{{ penjualans.to }} dari {{ penjualans.total }} data</p>
                    <div class="flex gap-1 flex-wrap justify-center">
                        <template v-for="link in penjualans.links" :key="link.label">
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

        <!-- ══ MODAL TAMBAH PENJUALAN ════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showTambah" class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showTambah = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-4xl max-h-[95vh] flex flex-col">

                    <!-- Header -->
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border shrink-0">
                        <h2 class="font-bold text-wap-text text-base">➕ Tambah Penjualan</h2>
                        <button @click="showTambah = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>

                    <form @submit.prevent="submitTambah" class="flex flex-col flex-1 overflow-hidden">
                        <div class="overflow-y-auto flex-1 p-5 space-y-5">

                            <!-- Baris header form -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tanggal <span class="text-red-500">*</span></label>
                                    <input v-model="formTambah.tanggal" type="date" required
                                           class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                    <p v-if="formTambah.errors.tanggal" class="text-red-500 text-xs mt-1">{{ formTambah.errors.tanggal }}</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">
                                        Buyer <span class="text-red-500">*</span>
                                    </label>
                                    <div class="flex gap-2">
                                        <select v-model="formTambah.kontak_id" required
                                                class="flex-1 text-sm px-3 py-2 rounded-xl focus:outline-none focus:ring-2 focus:ring-wap-green-mid/20 bg-white transition-colors"
                                                :class="buyerKasbonSisa > 0
                                                    ? 'border-2 border-orange-400 focus:border-orange-400'
                                                    : 'border border-wap-silver-border focus:border-wap-green-mid'">
                                            <option value="" disabled>-- Pilih Buyer --</option>
                                            <option v-for="b in localBuyers" :key="b.id" :value="b.id">
                                                {{ b.nama }}{{ b.kasbon_sisa > 0 ? ` 💳 kasbon Rp ${fmt(b.kasbon_sisa)}` : '' }}
                                            </option>
                                        </select>
                                        <button type="button" @click="openAddBuyer"
                                                title="Tambah buyer baru"
                                                class="shrink-0 w-10 rounded-xl bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white border border-wap-green-mid/40 transition-colors font-bold text-xl flex items-center justify-center">
                                            ＋
                                        </button>
                                    </div>
                                    <p v-if="formTambah.errors.kontak_id" class="text-red-500 text-xs mt-1">{{ formTambah.errors.kontak_id }}</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Metode Bayar <span class="text-red-500">*</span></label>
                                    <select v-model="formTambah.metode_bayar" required
                                            class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 bg-white">
                                        <option value="cash">Cash</option>
                                        <option value="transfer">Transfer</option>
                                        <option value="qris">QRIS</option>
                                        <option value="kasbon" :disabled="buyerKasbonSisa <= 0">
                                            Kasbon{{ buyerKasbonSisa > 0 ? ` — sisa Rp ${fmt(buyerKasbonSisa)}` : ' (pilih buyer dulu)' }}
                                        </option>
                                        <option value="hutang">Hutang (catat ke Kasbon)</option>
                                        <option value="dp">DP (bayar sebagian, sisa jadi hutang)</option>
                                    </select>
                                    <!-- Tujuan kas (hanya cash) -->
                                    <div v-if="formTambah.metode_bayar === 'cash'" class="mt-2">
                                        <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">
                                            Tujuan Uang <span class="text-red-500">*</span>
                                        </label>
                                        <select v-model="formTambah.tujuan_kas" required
                                                class="w-full text-sm px-3 py-2 rounded-xl border bg-white focus:outline-none focus:ring-2 focus:ring-wap-green-mid/20"
                                                :class="formTambah.tujuan_kas
                                                    ? 'border-wap-green-mid focus:border-wap-green-mid'
                                                    : 'border-orange-300 focus:border-orange-400'">
                                            <option value="" disabled>-- Pilih Tujuan --</option>
                                            <option value="kasir">🏧 Kasir</option>
                                            <option value="brankas">🔒 Brankas</option>
                                        </select>
                                        <p v-if="formTambah.errors.tujuan_kas" class="text-red-500 text-xs mt-1">{{ formTambah.errors.tujuan_kas }}</p>
                                    </div>
                                    <!-- Info hutang -->
                                    <div v-if="formTambah.metode_bayar === 'hutang'"
                                         class="mt-2 flex items-start gap-2 bg-red-50 border border-red-200 rounded-xl px-3 py-2.5 text-xs text-red-700">
                                        📋 Penjualan ini akan otomatis dicatat sebagai kasbon baru untuk buyer. Admin bisa bayar nanti di menu Kasbon.
                                    </div>
                                    <!-- Input DP -->
                                    <div v-if="formTambah.metode_bayar === 'dp'" class="mt-2 space-y-2">
                                        <div class="flex items-start gap-2 bg-yellow-50 border border-yellow-200 rounded-xl px-3 py-2.5 text-xs text-yellow-800">
                                            💰 Buyer bayar sebagian sekarang. Sisa akan otomatis dicatat sebagai kasbon/hutang buyer.
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">
                                                Jumlah DP Dibayar <span class="text-red-500">*</span>
                                            </label>
                                            <input v-model="formTambah.dp_jumlah" type="number" min="0.01" step="any"
                                                   placeholder="Nominal yang dibayar sekarang"
                                                   class="w-full text-sm px-3 py-2 rounded-xl border border-yellow-300 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-300/30 bg-white" />
                                            <p v-if="formTambah.errors.dp_jumlah" class="text-red-500 text-xs mt-1">{{ formTambah.errors.dp_jumlah }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Banner kasbon — muncul saat buyer punya kasbon aktif -->
                            <Transition
                                enter-active-class="transition-all duration-300 ease-out"
                                enter-from-class="opacity-0 -translate-y-2"
                                leave-active-class="transition-all duration-200 ease-in"
                                leave-to-class="opacity-0 -translate-y-2"
                            >
                                <div v-if="buyerKasbonSisa > 0"
                                     class="rounded-2xl border-2 border-orange-300 bg-orange-50 overflow-hidden">

                                    <!-- Header banner -->
                                    <div class="flex items-center gap-3 px-4 py-3 bg-orange-100 border-b border-orange-200">
                                        <span class="text-2xl leading-none">💳</span>
                                        <div class="flex-1">
                                            <div class="text-sm font-bold text-orange-800">
                                                {{ selectedBuyer?.nama }} memiliki kasbon aktif
                                            </div>
                                            <div class="text-xs text-orange-600 mt-0.5">
                                                Sisa hutang: <strong>Rp {{ fmt(buyerKasbonSisa) }}</strong> — pilih metode "Kasbon" untuk catat ke kasbon
                                            </div>
                                        </div>
                                        <div class="shrink-0 px-3 py-1.5 rounded-xl bg-orange-200 text-orange-800 text-xs font-bold font-mono">
                                            Rp {{ fmt(buyerKasbonSisa) }}
                                        </div>
                                    </div>

                                    <!-- Kalkulasi — muncul saat metode kasbon dipilih -->
                                    <Transition
                                        enter-active-class="transition-all duration-250 ease-out"
                                        enter-from-class="opacity-0 max-h-0"
                                        enter-to-class="opacity-100 max-h-40"
                                        leave-active-class="transition-all duration-200 ease-in"
                                        leave-from-class="opacity-100 max-h-40"
                                        leave-to-class="opacity-0 max-h-0"
                                    >
                                        <div v-if="formTambah.metode_bayar === 'kasbon'"
                                             class="px-4 py-3 space-y-2 text-sm">
                                            <div class="flex justify-between text-orange-700">
                                                <span>Kasbon saat ini</span>
                                                <span class="font-mono font-semibold">Rp {{ fmt(buyerKasbonSisa) }}</span>
                                            </div>
                                            <div class="flex justify-between text-orange-700">
                                                <span>Ditambah transaksi ini</span>
                                                <span class="font-mono font-semibold text-red-600">+ Rp {{ fmt(grandTotal) }}</span>
                                            </div>
                                            <div class="flex justify-between pt-2 border-t border-orange-200 font-bold text-base text-red-700">
                                                <span>Total kasbon menjadi</span>
                                                <span class="font-mono">Rp {{ fmt(buyerKasbonSisa + grandTotal) }}</span>
                                            </div>
                                            <p class="text-xs text-orange-600">
                                                💡 Buyer tidak membayar tunai — tagihan ditambahkan ke kasbon.
                                            </p>
                                        </div>
                                    </Transition>
                                </div>
                            </Transition>

                            <!-- Keterangan -->
                            <div>
                                <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Keterangan</label>
                                <textarea v-model="formTambah.keterangan" rows="2" placeholder="Opsional..."
                                          class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 resize-none" />
                            </div>

                            <!-- Detail Barang -->
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs font-semibold text-wap-text uppercase tracking-wide">Detail Barang <span class="text-red-500">*</span></label>
                                    <button type="button" @click="addRow"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-wap-green-light text-wap-green-dark hover:bg-wap-green-mid hover:text-white transition-colors">
                                        ＋ Tambah Baris
                                    </button>
                                </div>

                                <!-- Error stok dari server -->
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
                                            <tr v-for="(item, idx) in formTambah.items" :key="idx"
                                                :class="stockWarning(item) ? 'bg-orange-50/50' : ''">
                                                <td class="px-2 py-2">
                                                    <select v-model="item.barang_id" @change="onBarangSelect(item)" required
                                                            class="w-full text-sm px-2 py-1.5 rounded-lg border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid">
                                                        <option value="" disabled>-- Pilih Barang --</option>
                                                        <option v-for="b in barangs" :key="b.id" :value="b.id"
                                                                :class="b.stok <= 0 ? 'text-red-400' : ''">
                                                            {{ b.nama_barang }}
                                                            (stok: {{ b.stok }} {{ b.satuan }}{{ b.stok <= 0 ? ' · HABIS' : '' }})
                                                        </option>
                                                    </select>
                                                    <p v-if="stockWarning(item)" class="text-orange-600 text-xs mt-0.5 font-medium">
                                                        {{ stockWarning(item) }}
                                                    </p>
                                                    <p v-if="formTambah.errors[`items.${idx}.barang_id`]" class="text-red-500 text-xs mt-0.5">wajib diisi</p>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input v-model="item.jumlah" type="number" min="0.01" step="any" required
                                                           class="w-full text-sm px-2 py-1.5 rounded-lg border border-wap-silver-border focus:outline-none focus:border-wap-green-mid text-right"
                                                           :class="stockWarning(item) ? 'border-orange-300 bg-orange-50' : ''" />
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
                                                <td colspan="4" class="px-3 py-2 text-right text-sm font-bold text-wap-green-dark">TOTAL</td>
                                                <td class="px-2 py-2 text-right font-mono font-bold text-wap-green-dark">Rp {{ fmt(grandTotal) }}</td>
                                                <td></td>
                                            </tr>

                                            <!-- Selalu tampil jika buyer punya kasbon aktif -->
                                            <template v-if="buyerKasbonSisa > 0 && formTambah.metode_bayar !== 'kasbon' && formTambah.metode_bayar !== 'hutang' && formTambah.metode_bayar !== 'dp'">
                                                <tr class="bg-orange-50">
                                                    <td colspan="4" class="px-3 py-2 text-right text-xs text-orange-600">
                                                        💳 Kasbon aktif {{ selectedBuyer?.nama }}
                                                    </td>
                                                    <td class="px-2 py-2 text-right font-mono text-xs font-semibold text-orange-600">
                                                        – Rp {{ fmt(buyerKasbonSisa) }}
                                                    </td>
                                                    <td></td>
                                                </tr>
                                                <tr :class="netDenganKasbon >= 0 ? 'bg-wap-green-light/80' : 'bg-red-50'">
                                                    <td colspan="4" class="px-3 py-2 text-right text-sm font-bold"
                                                        :class="netDenganKasbon >= 0 ? 'text-wap-green-dark' : 'text-red-700'">
                                                        Bersih diterima
                                                    </td>
                                                    <td class="px-2 py-2 text-right font-mono text-sm font-bold"
                                                        :class="netDenganKasbon >= 0 ? 'text-wap-green-dark' : 'text-red-700'">
                                                        {{ netDenganKasbon < 0 ? '– ' : '' }}Rp {{ fmt(Math.abs(netDenganKasbon)) }}
                                                    </td>
                                                    <td></td>
                                                </tr>
                                            </template>

                                            <!-- Metode kasbon: potong dari saldo kasbon -->
                                            <template v-if="formTambah.metode_bayar === 'kasbon'">
                                                <tr class="bg-orange-50">
                                                    <td colspan="4" class="px-3 py-2 text-right text-xs text-orange-700">Ditambahkan ke kasbon buyer</td>
                                                    <td class="px-2 py-2 text-right font-mono text-xs font-semibold text-orange-700">+ Rp {{ fmt(kasbonTambah) }}</td>
                                                    <td></td>
                                                </tr>
                                                <tr class="bg-red-50">
                                                    <td colspan="4" class="px-3 py-2 text-right text-sm font-bold text-red-700">Bersih diterima tunai</td>
                                                    <td class="px-2 py-2 text-right font-mono text-sm font-bold text-red-700">Rp 0</td>
                                                    <td></td>
                                                </tr>
                                            </template>

                                            <!-- Metode hutang: seluruh tagihan jadi kasbon baru -->
                                            <template v-if="formTambah.metode_bayar === 'hutang'">
                                                <tr class="bg-red-50">
                                                    <td colspan="4" class="px-3 py-2 text-right text-xs text-red-700">Dicatat sebagai kasbon buyer</td>
                                                    <td class="px-2 py-2 text-right font-mono text-xs font-semibold text-red-700">Rp {{ fmt(grandTotal) }}</td>
                                                    <td></td>
                                                </tr>
                                                <tr class="bg-red-50/60">
                                                    <td colspan="4" class="px-3 py-2 text-right text-sm font-bold text-red-700">Bersih diterima</td>
                                                    <td class="px-2 py-2 text-right font-mono text-sm font-bold text-red-700">Rp 0</td>
                                                    <td></td>
                                                </tr>
                                            </template>

                                            <!-- Metode dp: bayar sebagian, sisa jadi kasbon -->
                                            <template v-if="formTambah.metode_bayar === 'dp' && dpJumlahVal > 0">
                                                <tr class="bg-yellow-50">
                                                    <td colspan="4" class="px-3 py-2 text-right text-xs text-yellow-800">DP diterima</td>
                                                    <td class="px-2 py-2 text-right font-mono text-xs font-semibold text-yellow-800">Rp {{ fmt(dpJumlahVal) }}</td>
                                                    <td></td>
                                                </tr>
                                                <tr class="bg-red-50">
                                                    <td colspan="4" class="px-3 py-2 text-right text-xs text-red-700">Sisa masuk kasbon buyer</td>
                                                    <td class="px-2 py-2 text-right font-mono text-xs font-semibold text-red-700">Rp {{ fmt(dpSisa) }}</td>
                                                    <td></td>
                                                </tr>
                                            </template>
                                        </tfoot>
                                    </table>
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
                                {{ formTambah.processing ? 'Menyimpan...' : '💾 Simpan Penjualan' }}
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
                        <h2 class="font-bold text-wap-text">📋 Detail Penjualan</h2>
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
                                <div class="text-xs text-wap-text-muted">Buyer</div>
                                <div class="font-semibold text-wap-text mt-0.5">{{ selectedItem.kontak?.nama ?? '-' }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-wap-text-muted">Metode Bayar</div>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-xs font-semibold"
                                      :class="metodeMeta[selectedItem.metode_bayar]?.cls">
                                    {{ metodeMeta[selectedItem.metode_bayar]?.label }}
                                </span>
                            </div>
                            <div v-if="selectedItem.tujuan_kas">
                                <div class="text-xs text-wap-text-muted">Tujuan Kas</div>
                                <div class="font-semibold text-wap-text mt-0.5">
                                    {{ selectedItem.tujuan_kas === 'kasir' ? '🏧 Kasir' : '🔒 Brankas' }}
                                </div>
                            </div>
                            <div v-if="selectedItem.keterangan" class="col-span-2">
                                <div class="text-xs text-wap-text-muted">Keterangan</div>
                                <div class="text-wap-text mt-0.5">{{ selectedItem.keterangan }}</div>
                            </div>
                            <div v-if="selectedItem.metode_bayar === 'hutang'" class="col-span-2">
                                <div class="flex items-center gap-2 bg-red-50 border border-red-200 rounded-xl px-3 py-2 text-xs text-red-700">
                                    📋 Penjualan ini dicatat sebagai hutang — kasbon otomatis dibuat untuk buyer.
                                </div>
                            </div>
                            <div v-if="selectedItem.metode_bayar === 'dp'" class="col-span-2">
                                <div class="flex items-center gap-2 bg-yellow-50 border border-yellow-200 rounded-xl px-3 py-2 text-xs text-yellow-800">
                                    💰 DP: Rp {{ fmt(selectedItem.dp_jumlah) }} diterima — sisa Rp {{ fmt(selectedItem.total - (selectedItem.dp_jumlah ?? 0)) }} dicatat sebagai kasbon buyer.
                                </div>
                            </div>
                        </div>

                        <!-- Tabel detail -->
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
                                        <!-- Metode kasbon baru: tambah ke kasbon buyer -->
                                        <tr v-if="selectedItem.metode_bayar === 'kasbon' && !selectedItem.kasbon_potongan" class="bg-orange-50">
                                            <td colspan="4" class="px-3 py-2 text-right text-xs text-orange-700">Ditambahkan ke kasbon buyer</td>
                                            <td class="px-3 py-2 text-right font-mono text-xs font-semibold text-orange-700">+ Rp {{ fmt(selectedItem.total) }}</td>
                                        </tr>
                                        <tr v-if="selectedItem.metode_bayar === 'kasbon' && !selectedItem.kasbon_potongan" class="bg-red-50">
                                            <td colspan="4" class="px-3 py-2 text-right text-sm font-bold text-red-700">Bersih diterima tunai</td>
                                            <td class="px-3 py-2 text-right font-mono text-sm font-bold text-red-700">Rp 0</td>
                                        </tr>
                                        <!-- Metode kasbon lama (legacy): potong dari kasbon -->
                                        <tr v-if="selectedItem.kasbon_potongan > 0" class="bg-orange-50">
                                            <td colspan="4" class="px-3 py-2 text-right text-xs text-orange-700">Dipotong dari kasbon (lama)</td>
                                            <td class="px-3 py-2 text-right font-mono text-xs font-semibold text-orange-700">– Rp {{ fmt(selectedItem.kasbon_potongan) }}</td>
                                        </tr>
                                        <tr v-if="selectedItem.kasbon_potongan > 0" class="bg-wap-green-light/80">
                                            <td colspan="4" class="px-3 py-2 text-right text-sm font-bold text-wap-green-dark">Bersih diterima</td>
                                            <td class="px-3 py-2 text-right font-mono text-sm font-bold text-wap-green-dark">Rp {{ fmt(selectedItem.total - selectedItem.kasbon_potongan) }}</td>
                                        </tr>
                                        <!-- Metode hutang: seluruh tagihan jadi kasbon buyer -->
                                        <tr v-if="selectedItem.metode_bayar === 'hutang'" class="bg-red-50">
                                            <td colspan="4" class="px-3 py-2 text-right text-xs text-red-700">Dicatat sebagai kasbon buyer</td>
                                            <td class="px-3 py-2 text-right font-mono text-xs font-semibold text-red-700">Rp {{ fmt(selectedItem.total) }}</td>
                                        </tr>
                                        <tr v-if="selectedItem.metode_bayar === 'hutang'" class="bg-red-50/60">
                                            <td colspan="4" class="px-3 py-2 text-right text-sm font-bold text-red-700">Bersih diterima</td>
                                            <td class="px-3 py-2 text-right font-mono text-sm font-bold text-red-700">Rp 0</td>
                                        </tr>
                                        <!-- Metode dp: sebagian bayar, sisa jadi kasbon -->
                                        <tr v-if="selectedItem.metode_bayar === 'dp'" class="bg-yellow-50">
                                            <td colspan="4" class="px-3 py-2 text-right text-xs text-yellow-800">DP diterima</td>
                                            <td class="px-3 py-2 text-right font-mono text-xs font-semibold text-yellow-800">Rp {{ fmt(selectedItem.dp_jumlah) }}</td>
                                        </tr>
                                        <tr v-if="selectedItem.metode_bayar === 'dp'" class="bg-red-50">
                                            <td colspan="4" class="px-3 py-2 text-right text-xs text-red-700">Sisa kasbon buyer</td>
                                            <td class="px-3 py-2 text-right font-mono text-xs font-semibold text-red-700">Rp {{ fmt(selectedItem.total - (selectedItem.dp_jumlah ?? 0)) }}</td>
                                        </tr>
                                        <tr v-if="selectedItem.metode_bayar === 'dp'" class="bg-wap-green-light/80">
                                            <td colspan="4" class="px-3 py-2 text-right text-sm font-bold text-wap-green-dark">Bersih diterima</td>
                                            <td class="px-3 py-2 text-right font-mono text-sm font-bold text-wap-green-dark">Rp {{ fmt(selectedItem.dp_jumlah) }}</td>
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

        <!-- ══ SUB-MODAL QUICK-ADD BUYER ════════════════════════ -->
        <!-- z-[60] agar tampil di atas modal tambah (z-50) -->
        <Teleport to="body">
            <div v-if="showAddBuyer" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="showAddBuyer = false" />
                <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-wap-silver-border bg-wap-green-light rounded-t-2xl">
                        <div>
                            <h3 class="font-bold text-wap-green-dark">➕ Tambah Buyer Baru</h3>
                            <p class="text-xs text-wap-text-muted mt-0.5">Data akan tersimpan ke Master Kontak</p>
                        </div>
                        <button @click="showAddBuyer = false" class="text-wap-text-muted hover:text-wap-text text-xl leading-none">✕</button>
                    </div>
                    <form @submit.prevent="submitAddBuyer" class="p-5 space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">
                                Nama Buyer <span class="text-red-500">*</span>
                            </label>
                            <input v-model="formAddBuyer.nama" type="text" required autofocus
                                   placeholder="Nama lengkap / nama toko"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="formAddBuyer.errors.nama" class="text-red-500 text-xs mt-1">{{ formAddBuyer.errors.nama }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nomor HP</label>
                            <input v-model="formAddBuyer.nomor_hp" type="text" placeholder="Opsional"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                        </div>
                        <div class="bg-wap-silver rounded-xl px-3 py-2 text-xs text-wap-text-muted">
                            Tipe otomatis: <strong class="text-wap-green-dark">Buyer</strong> — bisa diubah di menu Supplier/Kontak
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button type="button" @click="showAddBuyer = false"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                                Batal
                            </button>
                            <button type="submit" :disabled="formAddBuyer.processing"
                                    class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors disabled:opacity-60">
                                {{ formAddBuyer.processing ? 'Menyimpan...' : 'Simpan & Pilih' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- ══ MODAL LUNASI DP ══════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showLunasi && selectedItem" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="showLunasi = false" />
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm">
                    <div class="p-6 text-center space-y-3">
                        <div class="text-5xl">💳</div>
                        <h2 class="font-bold text-wap-text text-lg">Lunasi Sisa DP?</h2>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-xl px-4 py-3 text-sm text-left space-y-2">
                            <div class="flex justify-between text-wap-text-muted">
                                <span>Nomor Faktur</span>
                                <span class="font-mono font-semibold text-wap-green-dark">{{ selectedItem.nomor_faktur }}</span>
                            </div>
                            <div class="flex justify-between text-wap-text-muted">
                                <span>Buyer</span>
                                <span class="font-semibold text-wap-text">{{ selectedItem.kontak?.nama }}</span>
                            </div>
                            <div class="flex justify-between text-wap-text-muted">
                                <span>Total penjualan</span>
                                <span class="font-mono">Rp {{ fmt(selectedItem.total) }}</span>
                            </div>
                            <div class="flex justify-between text-wap-text-muted">
                                <span>DP sudah dibayar</span>
                                <span class="font-mono">Rp {{ fmt(selectedItem.dp_jumlah) }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-yellow-200 font-bold text-yellow-800">
                                <span>Sisa yang akan dilunasi</span>
                                <span class="font-mono">Rp {{ fmt((selectedItem.total ?? 0) - (selectedItem.dp_jumlah ?? 0)) }}</span>
                            </div>
                        </div>
                        <p class="text-xs text-wap-text-muted">
                            Setelah dilunasi, kasbon buyer untuk penjualan ini akan selesai dan tidak muncul lagi di menu Kasbon.
                        </p>
                    </div>
                    <div class="px-5 pb-5 flex gap-2">
                        <button @click="showLunasi = false"
                                class="flex-1 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                            Batal
                        </button>
                        <button @click="submitLunasi"
                                class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-yellow-500 hover:bg-yellow-600 text-white transition-colors">
                            ✅ Lunasi Sekarang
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
                        <h2 class="font-bold text-wap-text text-lg">Hapus Penjualan?</h2>
                        <p class="text-sm text-wap-text-muted">
                            Penjualan <strong>{{ selectedItem?.nomor_faktur }}</strong> akan dihapus permanen.<br />
                            Stok barang akan otomatis dikembalikan.
                            <span v-if="selectedItem?.metode_bayar === 'kasbon' && !selectedItem?.kasbon_potongan" class="block mt-2 text-orange-600 font-medium">
                                ⚠️ Kasbon buyer akan dikurangi Rp {{ fmt(selectedItem.total) }} (dibatalkan).
                            </span>
                            <span v-else-if="selectedItem?.kasbon_potongan > 0" class="block mt-2 text-orange-600 font-medium">
                                ⚠️ Potongan kasbon Rp {{ fmt(selectedItem.kasbon_potongan) }} juga akan di-reverse.
                            </span>
                            <span v-if="selectedItem?.metode_bayar === 'hutang'" class="block mt-2 text-red-600 font-medium">
                                ⚠️ Kasbon hutang Rp {{ fmt(selectedItem.total) }} untuk buyer ini juga akan dihapus.
                            </span>
                            <span v-if="selectedItem?.metode_bayar === 'dp' && (selectedItem.dp_jumlah ?? 0) < selectedItem.total" class="block mt-2 text-yellow-700 font-medium">
                                ⚠️ Sisa hutang DP Rp {{ fmt(selectedItem.total - (selectedItem.dp_jumlah ?? 0)) }} juga akan dihapus dari kasbon.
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
