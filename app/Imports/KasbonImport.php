<?php

namespace App\Imports;

use App\Models\Kasbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KasbonImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;
    public int $skipped  = 0;

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $nama  = trim($row['nama'] ?? '');
                $total = $row['total_kasbon'] ?? null;

                if ($nama === '' || $total === null || $total <= 0) {
                    $this->skipped++;
                    continue;
                }

                Kasbon::create([
                    'nama'         => $nama,
                    'total_kasbon' => (float) $total,
                    'total_bayar'  => 0,
                    'keterangan'   => trim($row['keterangan'] ?? ''),
                ]);

                $this->imported++;
            }
        });
    }
}
