<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data acuan yang aman untuk produksi: kategori biaya, jenis pajak, dan aturan pajak awal.
 * Semua aturan pajak bertanda needs_confirmation = 1 sampai dikonfirmasi konsultan pajak/KPP.
 * Idempotent: aman dijalankan berulang (berdasarkan kolom code).
 */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // --- Kategori biaya (sheet INPUT DATA, "Keterangan Jenis") ---
        $cats = [
            ['a', 'Upah', 'Pembayaran upah tenaga kerja (tukang, pekerja, mandor).', 1],
            ['b', 'Bahan', 'Pembelian bahan material bangunan.', 2],
            ['c', 'Alat', 'Sewa atau pembelian alat konstruksi.', 3],
            ['d', 'Operasional', 'Barang operasional panitia: konsumsi, ATK, transport, biaya perencanaan dan pengawasan.', 4],
        ];
        foreach ($cats as [$code, $name, $desc, $ord]) {
            $this->upsert('cost_categories', 'code', $code, [
                'code' => $code, 'name' => $name, 'description' => $desc, 'sort_order' => $ord,
                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // --- Jenis pajak ---
        $types = [
            ['PPN', 'Pajak Pertambahan Nilai', 'withheld', 'PPN', 1],
            ['PPH22', 'PPh Pasal 22', 'withheld', 'PPH22', 2],
            ['PPH4_2', 'PPh Pasal 4 ayat 2', 'withheld', 'PPH4_2', 3],
            ['PPH23', 'PPh Pasal 23', 'withheld', 'PPH23', 4],
            ['PPH21', 'PPh Pasal 21', 'withheld', 'PPH21', 5],
        ];
        $typeId = [];
        foreach ($types as [$code, $name, $kind, $group, $ord]) {
            $typeId[$code] = $this->upsert('tax_types', 'code', $code, [
                'code' => $code, 'name' => $name, 'kind' => $kind, 'deposit_group' => $group,
                'sort_order' => $ord, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // --- Aturan pajak awal (dari INPUT DATA dan pola di PAJAK-NOV / PAJAK-DES) ---
        $from = '2026-01-01';
        $thr  = 'Ambang Rp 2.000.000 disimpulkan dari data: transaksi di bawahnya (500 rb, 1,235 jt, 1,851 jt) tidak dipotong di PAJAK-NOV/DES, yang di atasnya dipotong. Perlu konfirmasi.';
        $rules = [
            // code, type, name, conditions, method, rate, factor, inclusive, min, active, note
            ['PPN_11_INKLUSIF', 'PPN', 'PPN 11% dari harga termasuk pajak',
                ['category' => ['b', 'c', 'd'], 'payee_kind' => ['toko', 'jasa']], 'extract_from_inclusive', '11', '1', 1, 2000000, 1,
                'DPP = 100/111 x harga, PPN = 11/111 x harga (PAJAK-NOV/DES). ' . $thr],
            ['PPN_12_DPP_NILAI_LAIN', 'PPN', 'PPN 12% DPP nilai lain (CONTOH, nonaktif)',
                ['category' => ['b', 'c', 'd'], 'payee_kind' => ['toko', 'jasa']], 'dpp_nilai_lain', '12', '0.916667', 0, 2000000, 0,
                'INPUT DATA menyebut "PPN 12%" dengan 11/12 (sel E53). Dinonaktifkan: metode dan tanggal berlaku belum jelas. Aktifkan hanya setelah dikonfirmasi.'],
            ['PPH22_NPWP', 'PPH22', 'PPh 22 ber-NPWP 1,5%',
                ['category' => ['b', 'd'], 'payee_kind' => ['toko'], 'has_npwp' => true], 'percent_of_dpp', '1.5', '1', 0, 2000000, 1,
                'Bahan (b) dan barang operasional (d). 1,5% x DPP. ' . $thr],
            ['PPH22_NON_NPWP', 'PPH22', 'PPh 22 tanpa NPWP 3%',
                ['category' => ['b', 'd'], 'payee_kind' => ['toko'], 'has_npwp' => false], 'percent_of_dpp', '3', '1', 0, 2000000, 1,
                'Tarif tanpa NPWP dua kali lipat (INPUT DATA). ' . $thr],
            ['PPH4_2_TA_NPWP', 'PPH4_2', 'PPh 4(2) perencana/pengawas ber-NPWP 3,5%',
                ['payee_kind' => ['tenaga_ahli'], 'has_npwp' => true], 'percent_of_gross', '3.5', '1', 0, 0, 1,
                'Biaya perencanaan dan pengawasan: 3,5% x bruto, tanpa PPN (3/BK/2026 dan 4/BK/2026).'],
            ['PPH4_2_TA_NON_NPWP', 'PPH4_2', 'PPh 4(2) perencana/pengawas tanpa NPWP 6%',
                ['payee_kind' => ['tenaga_ahli'], 'has_npwp' => false], 'percent_of_gross', '6', '1', 0, 0, 1,
                'Tarif tanpa NPWP. Perlu konfirmasi.'],
            ['PPH4_2_UPAH', 'PPH4_2', 'PPh 4(2) upah (NONAKTIF)',
                ['category' => ['a'], 'payee_kind' => ['pekerja', 'tenaga_ahli']], 'percent_of_gross', '3.5', '1', 0, 0, 0,
                'INPUT DATA menyebut upah (kode a) kena PPh 4(2), tetapi upah mingguan tidak dipotong di PAJAK-NOV/DES. Nonaktif sampai ada keputusan.'],
            ['PPH23_NPWP', 'PPH23', 'PPh 23 sewa alat ber-NPWP 2%',
                ['category' => ['c'], 'payee_kind' => ['jasa'], 'has_npwp' => true], 'percent_of_gross', '2', '1', 0, 0, 1,
                'Sewa alat konstruksi (kode c). 2% x bruto.'],
            ['PPH23_NON_NPWP', 'PPH23', 'PPh 23 sewa alat tanpa NPWP 4%',
                ['category' => ['c'], 'payee_kind' => ['jasa'], 'has_npwp' => false], 'percent_of_gross', '4', '1', 0, 0, 1,
                'Tarif tanpa NPWP dua kali lipat.'],
            ['PPH21_PNS_GOL_IV', 'PPH21', 'PPh 21 honor PNS golongan IV 15%',
                ['tax_group' => ['PNS_IV']], 'percent_of_gross', '15', '1', 0, 0, 1,
                'HONOR PANITIA: honor x 15% untuk golongan IV.'],
            ['PPH21_PNS_GOL_III', 'PPH21', 'PPh 21 honor PNS golongan III 5%',
                ['tax_group' => ['PNS_III']], 'percent_of_gross', '5', '1', 0, 0, 1,
                'HONOR PANITIA: honor x 5% untuk golongan III.'],
            ['PPH21_NON_PNS', 'PPH21', 'PPh 21 honor non-PNS: 5% x 50% bruto',
                ['tax_group' => ['NON_PNS']], 'dpp_nilai_lain', '5', '0.5', 0, 0, 1,
                'HONOR PANITIA: honor x 50% x 5% untuk non-PNS (Bendahara, Kepala Pelaksana).'],
        ];

        foreach ($rules as [$code, $type, $name, $cond, $method, $rate, $factor, $incl, $min, $active, $note]) {
            $this->upsert('tax_rules', 'code', $code, [
                'tax_type_id' => $typeId[$type], 'code' => $code, 'name' => $name,
                'conditions' => json_encode($cond, JSON_UNESCAPED_UNICODE), 'method' => $method,
                'rate' => $rate, 'factor' => $factor, 'price_includes_tax' => $incl, 'rounding' => 2,
                'min_amount' => $min, 'valid_from' => $from, 'valid_to' => null, 'priority' => 100,
                'is_active' => $active, 'needs_confirmation' => 1, 'source_note' => $note,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /** Sisipkan bila belum ada (berdasarkan kolom unik); kembalikan id. */
    private function upsert(string $table, string $keyCol, string $key, array $row): int
    {
        $found = $this->db->table($table)->select('id')->where($keyCol, $key)->get()->getRowArray();
        if ($found) {
            return (int) $found['id'];
        }
        $this->db->table($table)->insert($row);

        return (int) $this->db->insertID();
    }
}
