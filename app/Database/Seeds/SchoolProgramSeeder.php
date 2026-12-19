<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Data kasus Anda: SMK Negeri 2 Pekalongan, Program Revitalisasi Sekolah 2026 (sumber: sheet INPUT DATA,
 * BUKU BANK, HONOR PANITIA, Pembiayaan Manajemen).
 *
 * Sengaja TIDAK dimasukkan: NIK, NPWP, dan nomor rekening. Isi sendiri lewat aplikasi.
 * Kata sandi pengguna: dari env SEED_PASSWORD, atau dibuat acak dan ditampilkan sekali di layar.
 */
class SchoolProgramSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $db  = $this->db;

        if ($db->table('schools')->where('npsn', '20329512')->countAllResults() > 0) {
            CLI::write('Sekolah 20329512 sudah ada, SchoolProgramSeeder dilewati.', 'yellow');

            return;
        }

        $db->transStart();

        // --- Sekolah ---
        $db->table('schools')->insert([
            'npsn' => '20329512', 'name' => 'SMK Negeri 2 Pekalongan', 'kabupaten' => 'Pekalongan',
            'provinsi' => 'Jawa Tengah', 'signature_city' => 'Pekalongan', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $schoolId = (int) $db->insertID();

        // --- Pengguna (password hash; jangan simpan password di kode) ---
        $password = getenv('SEED_PASSWORD') ?: bin2hex(random_bytes(6));
        $hash     = password_hash($password, PASSWORD_DEFAULT);
        $users    = [
            ['admin@contoh.test', 'Admin Sistem', 'admin'],
            ['bendahara@contoh.test', 'Elinda Dewi Efriliani, S.Pd', 'bendahara'],
            ['ketua.p2sp@contoh.test', 'Ath Thoriq Avip, M.Pd.', 'ketua_p2sp'],
            ['kepsek@contoh.test', 'Yeni Pujiastuti, S.Pd., M.Pd.', 'kepsek'],
        ];
        $uid = [];
        foreach ($users as [$email, $name, $role]) {
            $db->table('users')->insert(['name' => $name, 'email' => $email, 'password_hash' => $hash, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $uid[$role] = (int) $db->insertID();
            $db->table('school_users')->insert(['school_id' => $schoolId, 'user_id' => $uid[$role], 'role' => $role, 'created_at' => $now, 'updated_at' => $now]);
        }

        // --- Program ---
        $total = '1182056000';
        $db->table('programs')->insert([
            'school_id' => $schoolId, 'name' => 'Revitalisasi Sekolah 2026', 'committee_name' => 'Panitia Pembangunan Satuan Pendidikan (P2SP)',
            'fiscal_year' => 2026, 'total_budget' => $total, 'status' => 'active', 'funding_source' => 'Direktorat PSMP',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $pid = (int) $db->insertID();

        $officials = [
            ['kepala_sekolah', 'Yeni Pujiastuti, S.Pd., M.Pd.', '19690629 199802 2 001'],
            ['ketua_p2sp', 'Ath Thoriq Avip, M.Pd.', '19851208 201001 1 010'],
            ['bendahara', 'Elinda Dewi Efriliani, S.Pd', '19840406 202221 2 031'],
            ['perencana', 'Dian Mandala Putra, S.Ars', null],
            ['pengawas', 'Jeffri Afudin, S.T.', null],
            ['pelaksana', 'Wasmaul Khusna', null],
        ];
        foreach ($officials as [$role, $name, $nip]) {
            $db->table('program_officials')->insert(['program_id' => $pid, 'role' => $role, 'name' => $name, 'nip' => $nip, 'created_at' => $now, 'updated_at' => $now]);
        }

        // --- Tahap dana: 70% / 30% (BUKU BANK J16, J17) ---
        $t1 = bcdiv(bcmul($total, '70', 2), '100', 2);
        $db->table('fund_tranches')->insertBatch([
            ['program_id' => $pid, 'tranche_no' => 1, 'percentage' => '70', 'planned_amount' => $t1, 'received_amount' => $t1, 'received_date' => '2026-11-23', 'status' => 'received', 'created_at' => $now, 'updated_at' => $now],
            ['program_id' => $pid, 'tranche_no' => 2, 'percentage' => '30', 'planned_amount' => bcsub($total, $t1, 2), 'received_amount' => '0', 'received_date' => null, 'status' => 'planned', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // --- Rekening: saldo awal 0 (dana masuk dicatat sebagai transaksi) ---
        $db->table('accounts')->insertBatch([
            ['program_id' => $pid, 'type' => 'BANK', 'name' => 'Rekening Revitalisasi SMK', 'bank_name' => null, 'account_no' => null, 'opening_balance' => '0', 'opening_date' => '2026-11-01', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['program_id' => $pid, 'type' => 'CASH', 'name' => 'Kas Tunai Bendahara', 'bank_name' => null, 'account_no' => null, 'opening_balance' => '0', 'opening_date' => '2026-11-01', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // --- Periode: November dan Desember 2026 (terbuka) ---
        foreach ([[2026, 11], [2026, 12]] as [$y, $m]) {
            $db->table('periods')->insert(['program_id' => $pid, 'year' => $y, 'month' => $m, 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        }

        // --- Panitia dan honor (HONOR PANITIA): tax_group menentukan aturan PPh 21 ---
        $committee = [
            ['Yeni Pujiastuti, S.Pd., M.Pd.', '196906291998022001', 'Penanggung Jawab', 'IV/C Pembina Utama Muda', 'PNS_IV', 250000],
            ['Ath Thoriq Avip, M.Pd.', '198512082010011010', 'Ketua', 'III/D Penata Tk. I', 'PNS_III', 200000],
            ['Lina Suherlina, S.Pd, M.Pd', '197112272002122002', 'Sekretaris/Logistik', 'IV/B Pembina Tk. I', 'PNS_IV', 200000],
            ['Elinda Dewi Efriliani, S.Pd', '198404062022212031', 'Bendahara', 'Golongan IX', 'NON_PNS', 200000],
            ['Wasmaul Khusna', null, 'Kepala Pelaksana', 'Non PNS', 'NON_PNS', 175000],
            ['Casbari', '196901141995121001', 'Keamanan', 'IV/B Pembina Tk. I', 'PNS_IV', 175000],
        ];
        foreach ($committee as $i => [$name, $nip, $pos, $gol, $grp, $honor]) {
            $db->table('committee_members')->insert([
                'program_id' => $pid, 'name' => $name, 'nip' => $nip, 'position' => $pos, 'rank_gol' => $gol,
                'tax_group' => $grp, 'monthly_honor' => $honor, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // --- Pagu biaya manajemen (Pembiayaan Manajemen). Total seksi di bawah adalah CONTOH dari Excel. ---
        $sections = [
            'pengelolaan' => [15000000, [
                ['A.1', 'Honorarium Tim P2S', '0.30'], ['A.2', 'Perjalanan dinas', '0.25'], ['A.3a', 'Konsumsi rapat', '0.25'],
                ['A.3b', 'Biaya PBL SMK', '0.10'], ['A.3c', 'Penyusunan laporan', '0.04'], ['A.4', 'Dokumentasi', '0.04'],
                ['A.5', 'Persiapan dan pengiriman administrasi dan BAST', '0.02'],
            ]],
            'perencanaan' => [50000000, [
                ['B.1a', 'Penyusunan dokumen: DED', '0.44'], ['B.1b', 'Penyusunan dokumen: RAB', '0.31'],
                ['B.2', 'Materi dan penggandaan laporan', '0.19'], ['B.3', 'Survei lokasi dan pengukuran', '0.06'],
            ]],
            'pengawasan' => [35000000, [
                ['C.1', 'Honorarium tim pengawas', '0.62'], ['C.2', 'Penyusunan laporan pengawasan dan pengadaan', '0.13'],
                ['C.3', 'Perjalanan lokal maupun luar kota', '0.25'],
            ]],
        ];
        foreach ($sections as $section => [$sectionTotal, $lines]) {
            $db->table('management_budget_sections')->insert([
                'program_id' => $pid, 'section' => $section, 'total_amount' => $sectionTotal,
                'note' => 'CONTOH dari sheet Pembiayaan Manajemen. Ganti dengan pagu sebenarnya dari RAB.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $sid = (int) $db->insertID();
            foreach ($lines as $n => [$code, $desc, $weight]) {
                $db->table('management_budget_lines')->insert(['section_id' => $sid, 'code' => $code, 'description' => $desc, 'weight' => $weight, 'sort_order' => $n + 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        $db->transComplete();

        CLI::write('Sekolah, program, pejabat, tahap dana, rekening, periode, panitia, pagu manajemen: selesai.', 'green');
        CLI::write('Login contoh : admin@contoh.test | bendahara@contoh.test | ketua.p2sp@contoh.test | kepsek@contoh.test', 'cyan');
        if (! getenv('SEED_PASSWORD')) {
            CLI::write("Kata sandi (dibuat acak, catat sekarang, tidak ditampilkan lagi): {$password}", 'yellow');
        }
    }
}
