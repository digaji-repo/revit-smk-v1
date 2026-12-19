<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\BaseMigration;

/** Inti keuangan: transaksi, rincian barang, lampiran. */
class CreateTransactionTables extends BaseMigration
{
    public function up(): void
    {
        // direction: IN / OUT
        // txn_type : tranche_receipt, cash_withdrawal, expense, payroll, honorarium, tax_payment, adjustment, reversal
        // status   : draft, posted  (posted tidak boleh diubah/dihapus; koreksi lewat reversal)
        $this->make('transactions', [
            'program_id'        => $this->ref(),
            'account_id'        => $this->ref(),
            'period_id'         => $this->ref(),
            'txn_date'          => $this->date(),
            'direction'         => $this->str(3),
            'txn_type'          => $this->str(20),
            'category_id'       => $this->ref(true),   // diisi bila semua rincian satu kategori
            'doc_no'            => $this->str(30, true),
            'seq_no'            => ['type' => 'INT', 'null' => false, 'default' => 0],
            'description'       => $this->text(false),
            'amount'            => $this->money(false, null),
            'payee_id'          => $this->ref(true),
            'transfer_group_id' => $this->str(36, true), // pasangan penarikan tunai (bank OUT + kas IN)
            'reversal_of_id'    => $this->ref(true),
            'status'            => $this->str(10, false, 'draft'),
            'created_by'        => $this->ref(true),
            'approved_by'       => $this->ref(true),
            'posted_at'         => $this->stamp(),
            'notes'             => $this->text(),
        ],
            unique: [[['program_id', 'account_id', 'doc_no'], 'uq_txn_doc_no']],
            indexes: [
                [['account_id', 'txn_date', 'seq_no'], 'idx_txn_account_date'],
                [['program_id', 'period_id', 'category_id'], 'idx_txn_program_period_cat'],
                ['transfer_group_id', 'idx_txn_transfer_group'],
                ['payee_id', 'idx_txn_payee'],
            ],
            fks: [
                ['program_id', 'programs', 'id'],
                ['account_id', 'accounts', 'id'],
                ['period_id', 'periods', 'id'],
                ['category_id', 'cost_categories', 'id'],
                ['payee_id', 'payees', 'id'],
                ['created_by', 'users', 'id'],
                ['approved_by', 'users', 'id'],
            ]);

        // Rincian barang: jumlah x harga satuan. Kategori ada di tingkat rincian (sama seperti kolom Jenis di BKU).
        $this->make('transaction_items', [
            'transaction_id' => $this->ref(),
            'line_no'        => $this->small(false, 1),
            'category_id'    => $this->ref(true),
            'item_name'      => $this->str(255),
            'qty'            => ['type' => 'DECIMAL', 'constraint' => '14,3', 'null' => false, 'default' => 1],
            'unit'           => $this->str(20, true),
            'unit_price'     => $this->money(false, null),
            'line_total'     => $this->money(false, null),
            'is_asset'       => $this->flag(0),
            'rpd_item_id'    => $this->ref(true),
        ],
            unique: [[['transaction_id', 'line_no'], 'uq_txn_items_line']],
            indexes: [['category_id', 'idx_txn_items_category']],
            fks: [
                ['transaction_id', 'transactions', 'id', 'CASCADE'],
                ['category_id', 'cost_categories', 'id'],
                ['rpd_item_id', 'rpd_items', 'id'],
            ]);

        $this->make('attachments', [
            'entity_type'   => $this->str(30),
            'entity_id'     => $this->ref(),
            'file_path'     => $this->str(255),
            'original_name' => $this->str(255, true),
            'mime'          => $this->str(100, true),
            'size_bytes'    => $this->ref(true),
            'sha256'        => $this->str(64, true),
            'uploaded_by'   => $this->ref(true),
        ], indexes: [[['entity_type', 'entity_id'], 'idx_attachments_entity']],
            fks: [['uploaded_by', 'users', 'id']], timestamps: true);
    }

    public function down(): void
    {
        $this->dropAll('attachments', 'transaction_items', 'transactions');
    }
}
