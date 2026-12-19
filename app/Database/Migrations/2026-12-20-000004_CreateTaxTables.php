<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\BaseMigration;

/** Mesin pajak yang bisa diatur: jenis, aturan, tarif bertingkat, setoran, hasil hitung per transaksi. */
class CreateTaxTables extends BaseMigration
{
    public function up(): void
    {
        // kind: withheld (dipotong/dipungut) atau added (ditambahkan di atas harga)
        $this->make('tax_types', [
            'code'          => $this->str(20),
            'name'          => $this->str(100),
            'kind'          => $this->str(10, false, 'withheld'),
            'deposit_group' => $this->str(20, true),
            'sort_order'    => $this->small(false, 0),
            'is_active'     => $this->flag(1),
        ], unique: [['code', 'uq_tax_types_code']]);

        /*
         * method: extract_from_inclusive | percent_of_gross | percent_of_dpp | dpp_nilai_lain | tiered | fixed
         * conditions (json): {"category":["b"],"payee_kind":["toko"],"has_npwp":true,"tax_group":["PNS_IV"]}
         * min_amount: aturan hanya berlaku bila nilai transaksi LEBIH BESAR dari angka ini.
         * Aturan yang sudah dipakai transaksi tidak diedit; akhiri (valid_to) lalu buat aturan baru (BR-13).
         */
        $this->make('tax_rules', [
            'tax_type_id'        => $this->ref(),
            'code'               => $this->str(40),
            'name'               => $this->str(150),
            'conditions'         => $this->json(false),
            'method'             => $this->str(30),
            'rate'               => ['type' => 'DECIMAL', 'constraint' => '8,4', 'null' => false, 'default' => 0],
            'factor'             => ['type' => 'DECIMAL', 'constraint' => '9,6', 'null' => false, 'default' => 1],
            'price_includes_tax' => $this->flag(0),
            'rounding'           => $this->small(false, 2),
            'min_amount'         => $this->money(false, 0),
            'valid_from'         => $this->date(),
            'valid_to'           => $this->date(true),
            'priority'           => ['type' => 'INT', 'null' => false, 'default' => 100],
            'is_active'          => $this->flag(1),
            'needs_confirmation' => $this->flag(1),
            'source_note'        => $this->text(),
            'confirmed_by'       => $this->str(150, true),
            'confirmed_at'       => $this->stamp(),
        ],
            unique: [['code', 'uq_tax_rules_code']],
            indexes: [[['tax_type_id', 'is_active', 'valid_from'], 'idx_tax_rules_lookup']],
            fks: [['tax_type_id', 'tax_types', 'id']]);

        $this->make('tax_rule_tiers', [
            'rule_id'     => $this->ref(),
            'from_amount' => $this->money(),
            'to_amount'   => $this->money(true, null),
            'rate'        => ['type' => 'DECIMAL', 'constraint' => '8,4', 'null' => false],
        ], fks: [['rule_id', 'tax_rules', 'id', 'CASCADE']]);

        // status: draft, deposited
        $this->make('tax_deposits', [
            'program_id'   => $this->ref(),
            'tax_type_id'  => $this->ref(),
            'masa_pajak'   => $this->str(7),          // YYYY-MM
            'amount'       => $this->money(),
            'ntpn'         => $this->str(30, true),
            'billing_code' => $this->str(30, true),
            'deposit_date' => $this->date(true),
            'status'       => $this->str(10, false, 'draft'),
            'created_by'   => $this->ref(true),
        ], indexes: [[['program_id', 'tax_type_id', 'masa_pajak'], 'idx_tax_deposits_masa']],
            fks: [['program_id', 'programs', 'id'], ['tax_type_id', 'tax_types', 'id'], ['created_by', 'users', 'id']]);

        // Hasil hitung disimpan lengkap dengan salinan aturan (rule_snapshot) supaya laporan lama tidak berubah.
        $this->make('transaction_taxes', [
            'transaction_id' => $this->ref(),
            'tax_type_id'    => $this->ref(),
            'rule_id'        => $this->ref(true),
            'rule_snapshot'  => $this->json(true),
            'base_amount'    => $this->money(),
            'rate'           => ['type' => 'DECIMAL', 'constraint' => '8,4', 'null' => false, 'default' => 0],
            'tax_amount'     => $this->money(),
            'is_overridden'  => $this->flag(0),
            'override_reason' => $this->text(),
            'overridden_by'  => $this->ref(true),
            'deposit_id'     => $this->ref(true),
        ],
            unique: [[['transaction_id', 'tax_type_id'], 'uq_txn_taxes']],
            indexes: [['deposit_id', 'idx_txn_taxes_deposit']],
            fks: [
                ['transaction_id', 'transactions', 'id', 'CASCADE'],
                ['tax_type_id', 'tax_types', 'id'],
                ['rule_id', 'tax_rules', 'id'],
                ['overridden_by', 'users', 'id'],
                ['deposit_id', 'tax_deposits', 'id'],
            ]);
    }

    public function down(): void
    {
        $this->dropAll('transaction_taxes', 'tax_deposits', 'tax_rule_tiers', 'tax_rules', 'tax_types');
    }
}
