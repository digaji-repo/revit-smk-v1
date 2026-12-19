<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\BaseMigration;

/** Master: sekolah, pengguna, program, pejabat, tahap dana, rekening, kategori biaya, penerima, periode, penomoran. */
class CreateCoreTables extends BaseMigration
{
    public function up(): void
    {
        $this->make('schools', [
            'npsn'           => $this->str(20),
            'name'           => $this->str(150),
            'address'        => $this->text(),
            'kecamatan'      => $this->str(100, true),
            'kabupaten'      => $this->str(100),
            'provinsi'       => $this->str(100),
            'signature_city' => $this->str(100, true), // kota di tanda tangan laporan: "Pekalongan, 30 November 2026"
        ], unique: [['npsn', 'uq_schools_npsn']]);

        $this->make('users', [
            'name'          => $this->str(150),
            'email'         => $this->str(150),
            'password_hash' => $this->str(255),
            'is_active'     => $this->flag(1),
            'last_login_at' => $this->stamp(),
        ], unique: [['email', 'uq_users_email']]);

        // Peran: admin, bendahara, ketua_p2sp, kepsek, perencana, pengawas, auditor
        $this->make('school_users', [
            'school_id' => $this->ref(),
            'user_id'   => $this->ref(),
            'role'      => $this->str(20),
        ], unique: [[['school_id', 'user_id'], 'uq_school_users']],
            fks: [['school_id', 'schools', 'id'], ['user_id', 'users', 'id']]);

        $this->make('programs', [
            'school_id'      => $this->ref(),
            'name'           => $this->str(200),
            'committee_name' => $this->str(200, true),
            'fiscal_year'    => $this->small(),
            'total_budget'   => $this->money(),
            'status'         => $this->str(15, false, 'active'),
            'start_date'     => $this->date(true),
            'end_date'       => $this->date(true),
            'funding_source' => $this->str(150, true),
            'doc_no_format'  => $this->str(60, false, '{seq}/BK/{year}'),
            'require_approval' => $this->flag(0),
        ], unique: [[['school_id', 'name', 'fiscal_year'], 'uq_programs']],
            fks: [['school_id', 'schools', 'id']]);

        // Role: kepala_sekolah, ketua_p2sp, bendahara, perencana, pengawas, pelaksana
        $this->make('program_officials', [
            'program_id' => $this->ref(),
            'role'       => $this->str(20),
            'name'       => $this->str(150),
            'nip'        => $this->str(30, true),
            'npwp'       => $this->str(30, true),
        ], unique: [[['program_id', 'role'], 'uq_program_officials']],
            fks: [['program_id', 'programs', 'id']]);

        $this->make('fund_tranches', [
            'program_id'      => $this->ref(),
            'tranche_no'      => $this->small(),
            'percentage'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => false],
            'planned_amount'  => $this->money(),
            'received_amount' => $this->money(),
            'received_date'   => $this->date(true),
            'status'          => $this->str(12, false, 'planned'),
        ], unique: [[['program_id', 'tranche_no'], 'uq_fund_tranches']],
            fks: [['program_id', 'programs', 'id']]);

        // type: BANK atau CASH
        $this->make('accounts', [
            'program_id'      => $this->ref(),
            'type'            => $this->str(6),
            'name'            => $this->str(100),
            'bank_name'       => $this->str(100, true),
            'account_no'      => $this->str(40, true),
            'opening_balance' => $this->money(),
            'opening_date'    => $this->date(true),
            'is_active'       => $this->flag(1),
        ], unique: [[['program_id', 'name'], 'uq_accounts']],
            fks: [['program_id', 'programs', 'id']]);

        // Kategori biaya bisa diatur Admin. Bawaan: a upah, b bahan, c alat, d operasional.
        $this->make('cost_categories', [
            'code'        => $this->str(10),
            'name'        => $this->str(100),
            'description' => $this->text(),
            'sort_order'  => $this->small(false, 0),
            'is_active'   => $this->flag(1),
        ], unique: [['code', 'uq_cost_categories_code']]);

        // kind: toko, jasa, tenaga_ahli, pekerja, panitia, pegawai, lainnya
        $this->make('payees', [
            'school_id'    => $this->ref(),
            'name'         => $this->str(150),
            'owner_name'   => $this->str(150, true),
            'kind'         => $this->str(20, false, 'toko'),
            'nik'          => $this->str(20, true),
            'address'      => $this->text(),
            'bank_account' => $this->str(60, true),
            'note'         => $this->text(),
        ], unique: [[['school_id', 'name'], 'uq_payees']],
            fks: [['school_id', 'schools', 'id']]);

        $this->make('payee_tax_profiles', [
            'payee_id'        => $this->ref(),
            'has_npwp'        => $this->flag(0),
            'npwp'            => $this->str(30, true),
            'tax_group'       => $this->str(20, true), // PNS_IV, PNS_III, NON_PNS (untuk PPh 21)
            'business_type'   => $this->str(60, true),
            'exempt_reason'   => $this->text(),
        ], unique: [['payee_id', 'uq_payee_tax_profiles']],
            fks: [['payee_id', 'payees', 'id', 'CASCADE']]);

        $this->make('periods', [
            'program_id'    => $this->ref(),
            'year'          => $this->small(),
            'month'         => $this->small(),
            'status'        => $this->str(10, false, 'open'),
            'closed_by'     => $this->ref(true),
            'closed_at'     => $this->stamp(),
            'reopen_reason' => $this->text(),
        ], unique: [[['program_id', 'year', 'month'], 'uq_periods']],
            fks: [['program_id', 'programs', 'id'], ['closed_by', 'users', 'id']]);

        // Penghitung nomor bukti. Ambil dengan kunci baris (SELECT ... FOR UPDATE).
        $this->make('document_sequences', [
            'program_id' => $this->ref(),
            'doc_type'   => $this->str(10),
            'year'       => $this->small(),
            'last_no'    => ['type' => 'INT', 'null' => false, 'default' => 0],
        ], unique: [[['program_id', 'doc_type', 'year'], 'uq_document_sequences']],
            fks: [['program_id', 'programs', 'id']]);
    }

    public function down(): void
    {
        $this->dropAll('document_sequences', 'periods', 'payee_tax_profiles', 'payees', 'cost_categories',
            'accounts', 'fund_tranches', 'program_officials', 'programs', 'school_users', 'users', 'schools');
    }
}
