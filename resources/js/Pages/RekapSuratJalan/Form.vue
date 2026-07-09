<script setup>
import LayoutUtama from '@/Layouts/LayoutUtama.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    mode: { type: String, required: true }, // 'create' | 'edit'
    rekap: { type: Object, default: null },
    statusList: { type: Array, default: () => [] },
});

const isEdit = props.mode === 'edit';

const form = useForm({
    fp: props.rekap?.fp ?? '',
    nama_gudang: props.rekap?.nama_gudang ?? '',
    status_kontrak: props.rekap?.status_kontrak ?? '',
    batas_kontrak: props.rekap?.batas_kontrak ?? '',
    total_kontrak_kg: props.rekap?.total_kontrak_kg ?? '',
    wap_basis: props.rekap?.wap_basis ?? '',
    suplaayer_basis: props.rekap?.suplaayer_basis ?? '',
    pemilik_kontrak: props.rekap?.pemilik_kontrak ?? '',
    kontrak_suplaayer_kg: props.rekap?.kontrak_suplaayer_kg ?? '',
    tgl_masuk: props.rekap?.tgl_masuk ?? '',
    truk: props.rekap?.truk ?? '',
    kuantiti_awal: props.rekap?.kuantiti_awal ?? '',
    kuantiti_akhir: props.rekap?.kuantiti_akhir ?? '',
    rend: props.rekap?.rend ?? '',
    sisa_kontrak: props.rekap?.sisa_kontrak ?? '',
    urutan_pengisian: props.rekap?.urutan_pengisian ?? '',
    harga_jual: props.rekap?.harga_jual ?? '',
    tambahan_harga: props.rekap?.tambahan_harga ?? '',
    dana_masuk: props.rekap?.dana_masuk ?? '',
    harga_suplaayer: props.rekap?.harga_suplaayer ?? '',
    komisi_surjal: props.rekap?.komisi_surjal ?? '',
});

function submit() {
    if (isEdit) {
        form.put(`/rekap-surat-jalan/${props.rekap.id}`);
    } else {
        form.post('/rekap-surat-jalan');
    }
}

// ── Input angka ribuan (id-ID: titik = ribuan, koma = desimal) ──
function parseAngka(val) {
    if (val === null || val === undefined) return '';
    const s = String(val).trim();
    if (s === '') return '';
    const normalized = s.replace(/\./g, '').replace(',', '.');
    const num = parseFloat(normalized);
    return isNaN(num) ? '' : num;
}

function angkaModel(field) {
    return computed({
        get() {
            const v = form[field];
            return v === '' || v === null || v === undefined ? '' : new Intl.NumberFormat('id-ID').format(v);
        },
        set(val) {
            form[field] = parseAngka(val);
        },
    });
}

const mTotalKontrakKg = angkaModel('total_kontrak_kg');
const mWapBasis = angkaModel('wap_basis');
const mSuplaayerBasis = angkaModel('suplaayer_basis');
const mKontrakSuplaayerKg = angkaModel('kontrak_suplaayer_kg');
const mKuantitiAwal = angkaModel('kuantiti_awal');
const mKuantitiAkhir = angkaModel('kuantiti_akhir');
const mRend = angkaModel('rend');
const mSisaKontrak = angkaModel('sisa_kontrak');
const mHargaJual = angkaModel('harga_jual');
const mTambahanHarga = angkaModel('tambahan_harga');
const mDanaMasuk = angkaModel('dana_masuk');
const mHargaSuplaayer = angkaModel('harga_suplaayer');
const mKomisiSurjal = angkaModel('komisi_surjal');

// ── Rumus otomatis (preview realtime, cermin dari RekapSuratJalan::hitungOtomatis di backend) ──
const round2 = (n) => Math.round(n * 100) / 100;

const auto = computed(() => {
    const awal = form.kuantiti_awal === '' ? null : Number(form.kuantiti_awal);
    const akhir = form.kuantiti_akhir === '' ? null : Number(form.kuantiti_akhir);
    const hargaJual = form.harga_jual === '' ? null : Number(form.harga_jual);
    const hargaSuplaayer = form.harga_suplaayer === '' ? null : Number(form.harga_suplaayer);
    const tambahanHarga = form.tambahan_harga === '' ? 0 : Number(form.tambahan_harga);
    const danaMasuk = form.dana_masuk === '' ? null : Number(form.dana_masuk);
    const komisiSurjal = form.komisi_surjal === '' ? 0 : Number(form.komisi_surjal);

    const susut = (awal !== null && akhir !== null) ? round2(awal - akhir) : null;

    const totalPenjualan = (hargaJual !== null && akhir !== null) ? round2(hargaJual * akhir) : null;
    const pajak = totalPenjualan !== null ? round2(totalPenjualan * 0.0025) : null;
    const jumlahDana = (totalPenjualan !== null && pajak !== null) ? round2(totalPenjualan - pajak + tambahanHarga) : null;
    const selisihDana = (jumlahDana !== null && danaMasuk !== null) ? round2(jumlahDana - danaMasuk) : null;

    const labaRugiBasis = (hargaJual !== null && hargaSuplaayer !== null) ? round2(hargaJual - hargaSuplaayer) : null;
    const totalLabaRugiBasis = (labaRugiBasis !== null && akhir !== null) ? round2(labaRugiBasis * akhir) : null;
    const labaTotal = totalLabaRugiBasis !== null ? round2(totalLabaRugiBasis + komisiSurjal) : null;

    return {
        susut, totalPenjualan, pajak, jumlahDana, selisihDana,
        labaRugiBasis, totalLabaRugiBasis, labaTotal,
    };
});

const fmt = (n) => n === null || n === undefined || n === '' ? '' : new Intl.NumberFormat('id-ID').format(n);
</script>

<template>
    <LayoutUtama :title="isEdit ? 'Edit Rekap Surat Jalan' : 'Tambah Rekap Surat Jalan'">
        <div class="space-y-4 max-w-5xl">
            <Link href="/rekap-surat-jalan" class="inline-flex items-center gap-1.5 text-sm font-medium text-wap-green-dark hover:underline">
                ← Kembali ke Rekap Surat Jalan
            </Link>

            <h1 class="text-lg font-bold text-wap-green-dark">
                {{ isEdit ? '✏️ Edit Rekap Surat Jalan' : '➕ Tambah Rekap Surat Jalan' }}
            </h1>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- ══ CARD 1: REKAP KONTRAK WAP ══ -->
                <div class="bg-white rounded-2xl border border-wap-silver-border shadow-sm overflow-hidden">
                    <div class="px-5 py-3 bg-wap-green-dark text-white font-bold text-sm">
                        Rekap Kontrak WAP
                    </div>
                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">FP</label>
                            <input v-model="form.fp" type="text" placeholder="Nomor FP"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.fp" class="text-red-500 text-xs mt-1">{{ form.errors.fp }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Nama Gudang <span class="text-red-500">*</span></label>
                            <input v-model="form.nama_gudang" type="text" required placeholder="LDC / ASI / SKA"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.nama_gudang" class="text-red-500 text-xs mt-1">{{ form.errors.nama_gudang }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Status Kontrak <span class="text-red-500">*</span></label>
                            <select v-model="form.status_kontrak" required
                                    class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-white focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20">
                                <option value="" disabled>-- Pilih --</option>
                                <option v-for="s in statusList" :key="s" :value="s">{{ s }}</option>
                            </select>
                            <p v-if="form.errors.status_kontrak" class="text-red-500 text-xs mt-1">{{ form.errors.status_kontrak }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Batas Kontrak</label>
                            <input v-model="form.batas_kontrak" type="date"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.batas_kontrak" class="text-red-500 text-xs mt-1">{{ form.errors.batas_kontrak }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Total Kontrak (Kg)</label>
                            <input v-model="mTotalKontrakKg" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.total_kontrak_kg" class="text-red-500 text-xs mt-1">{{ form.errors.total_kontrak_kg }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Pemilik Kontrak</label>
                            <input v-model="form.pemilik_kontrak" type="text" placeholder="Nama pemilik kontrak"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.pemilik_kontrak" class="text-red-500 text-xs mt-1">{{ form.errors.pemilik_kontrak }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">WAP Basis (Rp)</label>
                            <input v-model="mWapBasis" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.wap_basis" class="text-red-500 text-xs mt-1">{{ form.errors.wap_basis }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Suplaayer Basis (Rp)</label>
                            <input v-model="mSuplaayerBasis" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.suplaayer_basis" class="text-red-500 text-xs mt-1">{{ form.errors.suplaayer_basis }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Kontrak Suplaayer (Kg)</label>
                            <input v-model="mKontrakSuplaayerKg" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.kontrak_suplaayer_kg" class="text-red-500 text-xs mt-1">{{ form.errors.kontrak_suplaayer_kg }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tgl Masuk</label>
                            <input v-model="form.tgl_masuk" type="date"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.tgl_masuk" class="text-red-500 text-xs mt-1">{{ form.errors.tgl_masuk }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Truk</label>
                            <input v-model="form.truk" type="text" placeholder="Nomor / nama truk"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.truk" class="text-red-500 text-xs mt-1">{{ form.errors.truk }}</p>
                        </div>
                        <div></div>

                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Kuantiti Awal (Kg)</label>
                            <input v-model="mKuantitiAwal" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.kuantiti_awal" class="text-red-500 text-xs mt-1">{{ form.errors.kuantiti_awal }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Kuantiti Akhir (Kg)</label>
                            <input v-model="mKuantitiAkhir" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.kuantiti_akhir" class="text-red-500 text-xs mt-1">{{ form.errors.kuantiti_akhir }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Susut (Kg)</label>
                            <input :value="fmt(auto.susut)" type="text" readonly disabled placeholder="0"
                                   title="Dihitung otomatis"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-wap-silver text-wap-text-muted cursor-not-allowed" />
                            <p class="text-xs text-wap-text-muted mt-1">⚙️ Otomatis: Kuantiti Awal − Kuantiti Akhir</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Rend (%)</label>
                            <div class="relative">
                                <input v-model="mRend" type="text" inputmode="decimal" placeholder="0"
                                       class="w-full text-sm px-3 py-2 pr-8 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-wap-text-muted text-sm">%</span>
                            </div>
                            <p v-if="form.errors.rend" class="text-red-500 text-xs mt-1">{{ form.errors.rend }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Sisa Kontrak (Kg)</label>
                            <input v-model="mSisaKontrak" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.sisa_kontrak" class="text-red-500 text-xs mt-1">{{ form.errors.sisa_kontrak }}</p>
                        </div>
                    </div>
                </div>

                <!-- ══ CARD 2: REKAP DANA ══ -->
                <div class="bg-white rounded-2xl border border-wap-silver-border shadow-sm overflow-hidden">
                    <div class="px-5 py-3 bg-wap-green-mid text-white font-bold text-sm">
                        Rekap Dana
                    </div>
                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Urutan Pengisian</label>
                            <input v-model="form.urutan_pengisian" type="text" placeholder="Mis. 1, 2, 3..."
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.urutan_pengisian" class="text-red-500 text-xs mt-1">{{ form.errors.urutan_pengisian }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Harga Jual (Rp)</label>
                            <input v-model="mHargaJual" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.harga_jual" class="text-red-500 text-xs mt-1">{{ form.errors.harga_jual }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Total Penjualan (Rp)</label>
                            <input :value="fmt(auto.totalPenjualan)" type="text" readonly disabled placeholder="0"
                                   title="Dihitung otomatis"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-wap-silver text-wap-text-muted cursor-not-allowed" />
                            <p class="text-xs text-wap-text-muted mt-1">⚙️ Otomatis: Harga Jual × Kuantiti Akhir</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Pajak (Rp)</label>
                            <input :value="fmt(auto.pajak)" type="text" readonly disabled placeholder="0"
                                   title="Dihitung otomatis"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-wap-silver text-wap-text-muted cursor-not-allowed" />
                            <p class="text-xs text-wap-text-muted mt-1">⚙️ Otomatis: Total Penjualan × 0,25%</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Tambahan Harga (Rp)</label>
                            <input v-model="mTambahanHarga" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.tambahan_harga" class="text-red-500 text-xs mt-1">{{ form.errors.tambahan_harga }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Jumlah Dana (Rp)</label>
                            <input :value="fmt(auto.jumlahDana)" type="text" readonly disabled placeholder="0"
                                   title="Dihitung otomatis"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-wap-silver text-wap-text-muted cursor-not-allowed" />
                            <p class="text-xs text-wap-text-muted mt-1">⚙️ Otomatis: Total Penjualan − Pajak + Tambahan Harga</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Dana Masuk (Rp)</label>
                            <input v-model="mDanaMasuk" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.dana_masuk" class="text-red-500 text-xs mt-1">{{ form.errors.dana_masuk }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Selisih Dana (Rp)</label>
                            <input :value="fmt(auto.selisihDana)" type="text" readonly disabled placeholder="0"
                                   title="Dihitung otomatis"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-wap-silver text-wap-text-muted cursor-not-allowed" />
                            <p class="text-xs text-wap-text-muted mt-1">⚙️ Otomatis: Jumlah Dana − Dana Masuk</p>
                        </div>
                    </div>
                </div>

                <!-- ══ CARD 3: REKAP SURAT JALAN ══ -->
                <div class="bg-white rounded-2xl border border-wap-silver-border shadow-sm overflow-hidden">
                    <div class="px-5 py-3 bg-wap-green text-white font-bold text-sm">
                        Rekap Surat Jalan
                    </div>
                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Harga Suplaayer (Rp)</label>
                            <input v-model="mHargaSuplaayer" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.harga_suplaayer" class="text-red-500 text-xs mt-1">{{ form.errors.harga_suplaayer }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Komisi Surjal (Rp)</label>
                            <input v-model="mKomisiSurjal" type="text" inputmode="decimal" placeholder="0"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border focus:outline-none focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20" />
                            <p v-if="form.errors.komisi_surjal" class="text-red-500 text-xs mt-1">{{ form.errors.komisi_surjal }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Laba Rugi Basis (Rp)</label>
                            <input :value="fmt(auto.labaRugiBasis)" type="text" readonly disabled placeholder="0"
                                   title="Dihitung otomatis"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-wap-silver text-wap-text-muted cursor-not-allowed" />
                            <p class="text-xs text-wap-text-muted mt-1">⚙️ Otomatis: Harga Jual − Harga Suplaayer</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Total Laba Rugi Basis (Rp)</label>
                            <input :value="fmt(auto.totalLabaRugiBasis)" type="text" readonly disabled placeholder="0"
                                   title="Dihitung otomatis"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-wap-silver text-wap-text-muted cursor-not-allowed" />
                            <p class="text-xs text-wap-text-muted mt-1">⚙️ Otomatis: Laba Rugi Basis × Kuantiti Akhir</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide mb-1">Laba Total (Rp)</label>
                            <input :value="fmt(auto.labaTotal)" type="text" readonly disabled placeholder="0"
                                   title="Dihitung otomatis"
                                   class="w-full text-sm px-3 py-2 rounded-xl border border-wap-silver-border bg-wap-silver text-wap-text-muted cursor-not-allowed font-semibold" />
                            <p class="text-xs text-wap-text-muted mt-1">⚙️ Otomatis: Total Laba Rugi Basis + Komisi Surjal</p>
                        </div>
                    </div>
                </div>

                <!-- Tombol -->
                <div class="flex gap-2 justify-end pb-6">
                    <Link href="/rekap-surat-jalan"
                          class="px-5 py-2.5 rounded-xl text-sm font-medium bg-wap-silver text-wap-text hover:bg-wap-silver-border transition-colors">
                        Batal
                    </Link>
                    <button type="submit" :disabled="form.processing"
                            class="px-6 py-2.5 rounded-xl text-sm font-semibold bg-wap-green hover:bg-wap-green-dark text-white transition-colors disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </button>
                </div>
            </form>
        </div>
    </LayoutUtama>
</template>
