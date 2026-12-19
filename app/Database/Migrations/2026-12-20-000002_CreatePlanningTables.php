<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\BaseMigration;

/** Perencanaan: RPD dan pagu biaya manajemen. */
class CreatePlanningTables extends BaseMigration
{
    public function up(): void
    {
        $this->make('rpd', [
            'program_id' => $this->ref(),
            'rpd_no'     => $this->small(),
            'tranche_id' => $this->ref(true),
            'title'      => $this->str(200, true),
            'status'     => $this->str(12, false, 'draft'),
        ], unique: [[['program_id', 'rpd_no'], 'uq_rpd']],
            fks: [['program_id', 'programs', 'id'], ['tranche_id', 'fund_tranches', 'id']]);

        // parent_id (self reference) ditambahkan di migrasi constraint
        $this->make('rpd_items', [
            'rpd_id'      => $this->ref(),
            'parent_id'   => $this->ref(true),
            'code'        => $this->str(15, true),
            'description' => $this->text(false),
            'volume'      => ['type' => 'DECIMAL', 'constraint' => '14,3', 'null' => true],
            'unit'        => $this->str(20, true),
            'unit_price'  => $this->money(true, null),
            'amount'      => $this->money(),
            'sort_order'  => ['type' => 'INT', 'null' => false, 'default' => 0],
        ], indexes: [[['rpd_id', 'sort_order'], 'idx_rpd_items_rpd']],
            fks: [['rpd_id', 'rpd', 'id', 'CASCADE']]);

        // section: pengelolaan, perencanaan, pengawasan
        $this->make('management_budget_sections', [
            'program_id'   => $this->ref(),
            'section'      => $this->str(15),
            'total_amount' => $this->money(),
            'note'         => $this->text(),
        ], unique: [[['program_id', 'section'], 'uq_mgmt_sections']],
            fks: [['program_id', 'programs', 'id']]);

        // Pagu baris = weight x total_amount seksi (lihat view v_management_budget)
        $this->make('management_budget_lines', [
            'section_id'  => $this->ref(),
            'code'        => $this->str(15, true),
            'description' => $this->str(255),
            'weight'      => ['type' => 'DECIMAL', 'constraint' => '7,4', 'null' => false, 'default' => 0],
            'sort_order'  => ['type' => 'INT', 'null' => false, 'default' => 0],
        ], indexes: [['section_id', 'idx_mgmt_lines_section']],
            fks: [['section_id', 'management_budget_sections', 'id', 'CASCADE']]);
    }

    public function down(): void
    {
        $this->dropAll('management_budget_lines', 'management_budget_sections', 'rpd_items', 'rpd');
    }
}
