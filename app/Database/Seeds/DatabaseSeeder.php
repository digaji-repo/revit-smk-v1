<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * php spark db:seed DatabaseSeeder
 * Urutan: data acuan -> sekolah/program -> transaksi Nov-Des 2026.
 * Untuk produksi tanpa data kasus: php spark db:seed ReferenceSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call('ReferenceSeeder');
        $this->call('SchoolProgramSeeder');
        $this->call('TransactionSeeder');
    }
}
