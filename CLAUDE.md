# CLAUDE.md — Wijaya Agro Perkasa ERP

Panduan untuk melanjutkan development project ini. Baca seluruh file ini sebelum mulai coding.

**Bahasa komunikasi:** Selalu balas ke user dalam Bahasa Indonesia (bukan cuma teks UI-nya saja).

---

## Stack Teknologi

| Layer      | Library / Version               |
|------------|---------------------------------|
| Backend    | PHP 8.3, Laravel 13.8           |
| Frontend   | Vue 3.4 + Composition API (`<script setup>`) |
| Bridge     | Inertia.js v2 (inertiajs/inertia-laravel ^2.0) |
| Styling    | Tailwind CSS 3.2 + @tailwindcss/forms |
| Build      | Vite 8.0 + laravel-vite-plugin  |
| Excel      | maatwebsite/excel 3.1           |
| Auth       | Laravel Breeze (scaffolded)     |
| Permission | spatie/laravel-permission 8.0 (**installed, belum dipakai**) |
| Routes     | Ziggy (route() helper di Vue)   |
| Icons      | Tabler Icons (`ti-*` classes via CDN di blade) |
| Font       | Figtree (Tailwind sans default) |

**Run dev:** `composer run dev` (jalankan Laravel + Vite concurrently)  
**Build Vue:** `npm run build` — **wajib setelah setiap perubahan Vue sebelum test di browser**

---

## Warna Brand (WAP Color Palette)

Selalu gunakan class Tailwind berikut, jangan hardcode hex.

```
wap-green-dark:    #1B5E20   → header, sidebar bg, teks bold
wap-green:         #2E7D32   → tombol primary
wap-green-mid:     #43A047   → aksen, badge, active indicator
wap-green-light:   #E8F5E9   → background row aktif, banner info
wap-silver:        #ECEFF1   → background tabel header, filter bar
wap-silver-border: #B0BEC5   → border umum
wap-silver-dark:   #607D8B   → teks tombol secondary
wap-text:          #1B2E1C   → teks utama
wap-text-muted:    #546E57   → teks sekunder / label
```

---

## Daftar Modul & Status

| Modul          | Route           | Status     | Catatan                                           |
|----------------|-----------------|------------|---------------------------------------------------|
| Barang         | /barang         | ✅ Selesai  | CRUD + Import/Export Excel                        |
| Kontak         | /kontak         | ✅ Selesai  | CRUD + Import/Export Excel, filter by tipe        |
| Pembelian      | /pembelian      | ✅ Selesai  | Split payment, CRUD, Export Excel                 |
| Penjualan      | /penjualan      | ✅ Selesai  | Single metode, DP flow, Lunasi DP, Export Excel   |
| Kasbon         | /kasbon         | ✅ Selesai  | CRUD + Bayar + Import/Export + filter status      |
| Pengeluaran    | /pengeluaran    | ✅ Selesai  | CRUD + rekap per bulan + Export                   |
| Catatan Kerja  | /catatan-kerja  | ✅ Selesai  | CRUD + Export Excel                               |
| Rekap Surat Jalan | /rekap-surat-jalan | ✅ Selesai | CRUD (form halaman terpisah) + Import/Export Excel + rumus auto-hitung |
| Dashboard      | /dashboard      | ⚠️ Placeholder | Stats hardcoded 0, Quick Actions href '#'       |
| Laporan        | —               | ❌ Belum ada | Link di sidebar masih '#'                        |
| Akun/Profile   | /profile        | ⚠️ Parsial  | Update profile & password ada, role belum aktif  |
| Role/Permission| —               | ❌ Belum ada | Spatie sudah install, migration ada, belum diimpl|

---

## Struktur Model & Relasi

```
Kontak
├── hasMany Kasbon (via kontak_id — NULLABLE, bisa tanpa kontak)
├── hasMany Penjualan (kontak_id, restrictOnDelete)
└── hasMany Pembelian (kontak_id)
    tipe: 'supplier' | 'buyer' | 'keduanya'

Barang
    (tidak ada relasi Eloquent — stok di-update manual via increment/decrement)
    stok: float (bisa pecahan, misal 0.5 kg)

Kasbon
├── belongsTo Kontak (nullable — kasbon bisa tanpa kontak terdaftar)
└── hasMany PembayaranKasbon
    fields: kontak_id, nama, keterangan, total_kasbon, total_bayar
    computed: sisa = total_kasbon - total_bayar  (via $appends)
    status: aktif jika total_kasbon > total_bayar

PembayaranKasbon
└── belongsTo Kasbon
    fields: kasbon_id, penjualan_id (nullable), pembelian_id (nullable),
            jumlah_bayar, keterangan, tanggal_bayar

Penjualan
├── belongsTo Kontak
└── hasMany PenjualanDetail
    fields: nomor_faktur, tanggal, kontak_id, metode_bayar, keterangan,
            total, kasbon_potongan (legacy), dp_jumlah, tujuan_kas, dp_lunas
    metode_bayar enum: cash | transfer | qris | kasbon | hutang | dp

PenjualanDetail
├── belongsTo Penjualan
└── belongsTo Barang
    fields: penjualan_id, barang_id, nama_barang*, jumlah, satuan, harga_satuan, subtotal
    *nama_barang disimpan redundan sebagai snapshot harga saat transaksi

Pembelian
├── belongsTo Kontak
├── hasMany PembelianDetail
└── hasMany PembelianPembayaran   ← split payment
    fields: nomor_faktur, tanggal, kontak_id, keterangan, total

PembelianDetail
├── belongsTo Pembelian
└── belongsTo Barang
    fields: pembelian_id, barang_id, nama_barang*, jumlah, satuan, harga_satuan, subtotal

PembelianPembayaran              ← tabel baru (refactor split payment Juni 2026)
└── belongsTo Pembelian
    fields: pembelian_id, metode (cash|transfer|qris|kasbon|kasir|brankas), jumlah

CatatanKerja
    fields: nama_karyawan, tanggal, jenis_pekerjaan, nominal, keterangan
    (standalone, tidak ada relasi)

Pengeluaran
    fields: tanggal, kategori, keterangan, nominal
    (standalone, tidak ada relasi)

RekapSuratJalan                  ← modul baru (Juli 2026), gabungan rekap kontrak WAP + dana + surat jalan
    (belum ada relasi Eloquent — standalone, satu baris = satu perjalanan/pengiriman)
    fields Rekap Kontrak WAP: fp, nama_gudang (LDC/ASI/SKA, bebas teks), status_kontrak
            (KONTRAK|NON KONTRAK|CTR|NON CTR — const STATUS_KONTRAK_LIST), batas_kontrak,
            total_kontrak_kg, wap_basis, suplaayer_basis, pemilik_kontrak, kontrak_suplaayer_kg,
            tgl_masuk, truk, kuantiti_awal, kuantiti_akhir, susut(auto), rend, sisa_kontrak
    fields Rekap Dana: urutan_pengisian, harga_jual, total_penjualan(auto), pajak(auto),
            tambahan_harga, jumlah_dana(auto), dana_masuk, selisih_dana(auto)
    fields Rekap Surat Jalan: harga_suplaayer, komisi_surjal, laba_rugi_basis(auto),
            total_laba_rugi_basis(auto), laba_total(auto)
    Semua kolom (auto) DIHITUNG DI SERVER lewat RekapSuratJalan::hitungOtomatis() (static, dipakai
            bareng oleh Controller store()/update() DAN RekapSuratJalanImport) — nilai dari client
            selalu diabaikan/ditimpa. Vue Form.vue punya cermin rumus yang sama utk preview realtime
            (readonly), tapi bukan sumber kebenaran.
    Rumus: susut = kuantiti_awal - kuantiti_akhir
           total_penjualan = harga_jual * kuantiti_akhir
           pajak = total_penjualan * 0.0025
           jumlah_dana = total_penjualan - pajak + tambahan_harga (tambahan_harga null → 0)
           selisih_dana = jumlah_dana - dana_masuk
           laba_rugi_basis = harga_jual - harga_suplaayer
           total_laba_rugi_basis = laba_rugi_basis * kuantiti_akhir
           laba_total = total_laba_rugi_basis + komisi_surjal (komisi_surjal null → 0)
           tiap rumus butuh SEMUA operand non-adjustment-nya terisi, kalau tidak hasilnya null
```

---

## Business Logic Penting — Kasbon

### Arah kasbon (KRITIS — jangan salah arah)

**Penjualan → MENAMBAH kasbon buyer:**
- `metode_bayar = kasbon` → buyer ambil barang on credit, kasbon buyer bertambah
- `metode_bayar = hutang` → buyer belum bayar, kasbon buyer bertambah sebesar `total`
- `metode_bayar = dp` → buyer bayar sebagian, kasbon buyer bertambah sebesar `total - dp_jumlah`

**Pembelian → MENGURANGI kasbon supplier:**
- Payment `metode = kasbon` → mengurangi kasbon supplier yang ada via `PembayaranKasbon`

### upsertKasbon (PenjualanController — private method)

Dipakai untuk menambah kasbon buyer dari penjualan. Cari kasbon existing dulu:
```php
Kasbon::where(kontak_id = $kontakId)
  ->orWhere(kontak_id IS NULL AND LOWER(nama) = LOWER($nama))
->lockForUpdate()->first()
```
Jika ada → `increment('total_kasbon', $jumlah)`. Jika tidak ada → `create()`.

### Lookup kasbon di PembelianController::index (untuk dropdown supplier)
```php
Kasbon::where(kontak_id = $s->id OR (kontak_id IS NULL AND LOWER(nama) = LOWER($s->nama)))
  ->whereRaw('total_kasbon > total_bayar')
  ->sum('total_kasbon - total_bayar')
```

### Lunasi DP (Penjualan)
Route: `POST /penjualan/{id}/lunasi-dp`  
Membayar sisa DP via `PembayaranKasbon`, kemudian set `dp_lunas = true` di penjualan.

---

## Pola Coding yang Dipakai

### Backend (Laravel)
- Semua write operation wajib pakai `DB::transaction()`
- Kasbon write pakai `lockForUpdate()` untuk hindari race condition
- Nomor faktur sequential pakai `lockForUpdate()` pada query last faktur
  - Penjualan: `PJL-{Ymd}-0001`
  - Pembelian: `PBL-{Ymd}-0001`
- Validasi stok di penjualan: `Barang::lockForUpdate()->findOrFail()` lalu cek stok
- Stok naik saat Pembelian `store()`, turun saat Penjualan `store()`
- Stok dikembalikan saat `destroy()` masing-masing
- `back()->with('success', '...')` atau `back()->with('error', '...')` untuk flash message

### Frontend (Vue / Inertia)
- Semua halaman pakai `<script setup>` (Composition API)
- Form submit pakai `useForm` dari Inertia: `formTambah.post('/route')`oke 
- Filters pakai `reactive(filt)` + `watch` dengan debounce 400ms → `router.get()`
- Semua modal via `<Teleport to="body">`
- Flash message dibaca dari `usePage().props.flash.success/error`
- Format angka: `new Intl.NumberFormat('id-ID').format(n)` — alias `fmt(n)`
- Format tanggal: manual split string ke format `d Mon Y` dalam Bahasa Indonesia
- Setelah build: `npm run build` — tidak ada hot reload di production

### Konvensi Naming
- Controller method: `index, store, update, destroy, export, import, template, bayar, lunasiDp`
- Route file: semua di `routes/web.php`, semua di bawah middleware `auth`
- Vue pages: `resources/js/Pages/{Module}/Index.vue`
- Semua text UI dalam Bahasa Indonesia

---

## Bug / Hal yang Perlu Difix

### 1. PembelianExport masih pakai kolom lama
`app/Exports/PembelianExport.php` masih menggunakan:
```php
->when($this->filters['metode_bayar'] ?? null, ...)  // filter lama
'metode_bayar' => strtoupper($p->metode_bayar),       // kolom sudah dihapus
```
Perlu diupdate ke join `pembelian_pembayarans` untuk tampilkan metode payment.

### 2. Dashboard stats hardcoded 0
`resources/js/Pages/Dashboard.vue` — semua stat card menampilkan nilai statis.
Perlu dihubungkan ke data real dari controller.

### 3. Quick Actions di Dashboard belum aktif
`href: '#'` semua — belum ada navigasi / modal trigger.

---

## Hal yang Belum Diimplementasi

### spatie/laravel-permission
Sudah terinstall dan migration sudah ada (`2026_06_06_051045_create_permission_tables.php`).  
Belum ada Role/Permission yang di-assign ke user.  
Semua route saat ini hanya dilindungi `auth` middleware, belum per-role.

### Laporan
Tidak ada halaman laporan. Link di sidebar bottom nav masih `href: '#'`.  
Kandidat fitur: laporan laba-rugi, rekap penjualan/pembelian per periode.

### Validasi total payment vs total pembelian
Di modul Pembelian, user bebas input payment berapapun (tidak harus sama dengan total barang).  
Belum ada keputusan apakah akan dienforce atau dibiarkan fleksibel.

---

## Struktur File Penting

```
app/
  Http/Controllers/
    BarangController.php       — CRUD + import/export
    KontakController.php       — CRUD + import/export
    PembelianController.php    — split payment, kasbon supplier
    PenjualanController.php    — single metode, upsertKasbon(), lunasiDp()
    KasbonController.php       — CRUD + bayar + import/export + template
    PengeluaranController.php  — CRUD + rekap bulanan
    CatatanKerjaController.php — CRUD
    RekapSuratJalanController.php — CRUD (create/edit halaman terpisah) + export/import/template
  Models/
    Barang.php, Kontak.php
    Kasbon.php                 — appends: sisa
    PembayaranKasbon.php       — pivot kasbon ↔ penjualan/pembelian
    Penjualan.php, PenjualanDetail.php
    Pembelian.php, PembelianDetail.php, PembelianPembayaran.php
    RekapSuratJalan.php        — const STATUS_KONTRAK_LIST, static hitungOtomatis()
  Exports/  — PembelianExport (perlu update!), PenjualanExport, KasbonExport, RekapSuratJalanExport (header 3 level), dll
  Imports/  — BarangImport, KontakImport, KasbonImport, RekapSuratJalanImport

resources/js/
  Layouts/
    LayoutUtama.vue            — sidebar desktop + mobile drawer + bottom nav
  Pages/
    Dashboard.vue              — placeholder (stats hardcoded)
    Barang/Index.vue
    Kontak/Index.vue
    Pembelian/Index.vue        — split payment UI
    Penjualan/Index.vue        — dp, kasbon, hutang flow
    Kasbon/Index.vue           — filter aktif/lunas
    Pengeluaran/Index.vue      — rekap per bulan
    CatatanKerja/Index.vue
    RekapSuratJalan/Index.vue  — tabel lebar sticky-column + header 3 level, filter, import/export
    RekapSuratJalan/Form.vue   — shared tambah & edit (mode='create'|'edit'), 3 card section, preview auto realtime

database/migrations/          — semua sudah di-run
  ...create_kasbons_table.php
  ...kasbon_penjualan_link.php        — tambah kontak_id ke kasbons
  ...add_dp_lunas_to_penjualan.php    — dp_lunas boolean di penjualans
  ...refactor_pembelian_split_payment — buat pembelian_pembayarans, drop kolom lama
  ...create_rekap_surat_jalans_table.php — rekap kontrak WAP + dana + surat jalan (Juli 2026)

routes/web.php                — semua route app di sini
tailwind.config.js            — definisi warna wap-*
```

---

## Quick Reference: Tambah Modul Baru

1. Buat migration → `php artisan migrate`
2. Buat Model di `app/Models/`
3. Buat Controller di `app/Http/Controllers/`
4. Tambah route di `routes/web.php` (di dalam group `auth`)
5. Tambah nav item di `resources/js/Layouts/LayoutUtama.vue` → array `navGroups`
6. Buat `resources/js/Pages/{NamaModul}/Index.vue`
7. `npm run build`
