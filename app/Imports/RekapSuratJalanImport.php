<?php

namespace App\Imports;

use App\Models\RekapSuratJalan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class RekapSuratJalanImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;
    public int $skipped = 0;

    private const NUMERIC_FIELDS = [
        'total_kontrak_kg', 'wap_basis', 'suplaayer_basis', 'kontrak_suplaayer_kg',
        'kuantiti_awal', 'kuantiti_akhir', 'rend', 'sisa_kontrak',
        'harga_jual', 'tambahan_harga', 'dana_masuk', 'harga_suplaayer', 'komisi_surjal',
    ];

    private const DATE_FIELDS = ['batas_kontrak', 'tgl_masuk'];

    private const STRING_FIELDS = ['fp', 'pemilik_kontrak', 'truk', 'urutan_pengisian'];

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $namaGudang = trim((string) ($row['nama_gudang'] ?? ''));
                $statusKontrak = trim((string) ($row['status_kontrak'] ?? ''));

                if ($namaGudang === '' || !in_array($statusKontrak, RekapSuratJalan::STATUS_KONTRAK_LIST, true)) {
                    $this->skipped++;
                    continue;
                }

                $data = [
                    'nama_gudang'    => $namaGudang,
                    'status_kontrak' => $statusKontrak,
                ];

                foreach (self::STRING_FIELDS as $field) {
                    $data[$field] = isset($row[$field]) && trim((string) $row[$field]) !== '' ? trim((string) $row[$field]) : null;
                }

                foreach (self::NUMERIC_FIELDS as $field) {
                    $data[$field] = isset($row[$field]) && $row[$field] !== '' ? (float) $row[$field] : null;
                }

                foreach (self::DATE_FIELDS as $field) {
                    $data[$field] = isset($row[$field]) && trim((string) $row[$field]) !== '' ? $row[$field] : null;
                }

                RekapSuratJalan::create(RekapSuratJalan::hitungOtomatis($data));

                $this->imported++;
            }
        });
    }
}
