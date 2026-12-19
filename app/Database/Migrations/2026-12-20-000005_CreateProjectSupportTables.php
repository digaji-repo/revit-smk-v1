<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\BaseMigration;

/** Pendukung proyek: panitia dan honor, pekerja dan upah mingguan, inventaris. */
class CreateProjectSupportTables extends BaseMigration
{
    public function up(): void
    {
        $this->make('committee_members', [
            'program_id'    => $this->ref(),
            'name'          => $this->str(150),
            'nip'           => $this->str(30, true),
            'position'      => $this->str(100),
            'rank_gol'      => $this->str(60, true),
            'tax_group'     => $this->str(20, true),   // PNS_IV, PNS_III, NON_PNS
            'npwp'          => $this->str(30, true),
            'bank_account'  => $this->str(60, true),
            'monthly_honor' => $this->money(),
            'sort_order'    => $this->small(false, 0),
        ], fks: [['program_id', 'programs', 'id']]);

        $this->make('honorariums', [
            'program_id'     => $this->ref(),
            'period_id'      => $this->ref(),
            'member_id'      => $this->ref(),
            'gross'          => $this->money(),
            'tax_amount'     => $this->money(),
            'net'            => $this->money(),
            'transaction_id' => $this->ref(true),
            'status'         => $this->str(10, false, 'draft'),
        ], unique: [[['period_id', 'member_id'], 'uq_honorariums']],
            fks: [
                ['program_id', 'programs', 'id'], ['period_id', 'periods', 'id'],
                ['member_id', 'committee_members', 'id'], ['transaction_id', 'transactions', 'id'],
            ]);

        // role_code: M mandor, T tukang, P pekerja. residence: dalam_desa / luar_desa
        $this->make('workers', [
            'program_id' => $this->ref(),
            'name'       => $this->str(150),
            'gender'     => $this->str(1, true),
            'residence'  => $this->str(12, true),
            'role_code'  => $this->str(1),
            'daily_rate' => $this->money(),
            'nik'        => $this->str(20, true),
        ], fks: [['program_id', 'programs', 'id']]);

        $this->make('work_weeks', [
            'program_id'   => $this->ref(),
            'week_no'      => $this->small(),
            'start_date'   => $this->date(),
            'end_date'     => $this->date(),
            'work_package' => $this->str(200, true),
        ], unique: [[['program_id', 'week_no'], 'uq_work_weeks']],
            fks: [['program_id', 'programs', 'id']]);

        $this->make('attendances', [
            'work_week_id' => $this->ref(),
            'worker_id'    => $this->ref(),
            'work_date'    => $this->date(),
            'hok'          => ['type' => 'DECIMAL', 'constraint' => '3,1', 'null' => false, 'default' => 1],
        ], unique: [[['worker_id', 'work_date'], 'uq_attendances']],
            fks: [['work_week_id', 'work_weeks', 'id', 'CASCADE'], ['worker_id', 'workers', 'id']]);

        $this->make('payroll_lines', [
            'work_week_id'   => $this->ref(),
            'worker_id'      => $this->ref(),
            'total_hok'      => ['type' => 'DECIMAL', 'constraint' => '6,1', 'null' => false, 'default' => 0],
            'gross'          => $this->money(),
            'tax_amount'     => $this->money(),
            'transaction_id' => $this->ref(true),
        ], unique: [[['work_week_id', 'worker_id'], 'uq_payroll_lines']],
            fks: [['work_week_id', 'work_weeks', 'id'], ['worker_id', 'workers', 'id'], ['transaction_id', 'transactions', 'id']]);

        $this->make('assets', [
            'program_id'          => $this->ref(),
            'acquired_date'       => $this->date(),
            'bast_no'             => $this->str(60, true),
            'name'                => $this->str(255),
            'brand'               => $this->str(100, true),
            'spec'                => $this->text(),
            'qty'                 => ['type' => 'DECIMAL', 'constraint' => '14,3', 'null' => false, 'default' => 1],
            'unit'                => $this->str(20, true),
            'unit_price'          => $this->money(),
            'acquisition_value'   => $this->money(),
            'condition'           => $this->str(20, false, 'Baik'),
            'transaction_item_id' => $this->ref(true),
        ], fks: [['program_id', 'programs', 'id'], ['transaction_item_id', 'transaction_items', 'id']]);

        $this->make('audit_logs', [
            'user_id'   => $this->ref(true),
            'entity'    => $this->str(40),
            'entity_id' => $this->ref(true),
            'action'    => $this->str(20),
            'before'    => $this->json(true),
            'after'     => $this->json(true),
            'ip'        => $this->str(45, true),
        ], indexes: [[['entity', 'entity_id'], 'idx_audit_entity'], ['user_id', 'idx_audit_user']],
            fks: [['user_id', 'users', 'id']]);
    }

    public function down(): void
    {
        $this->dropAll('audit_logs', 'assets', 'payroll_lines', 'attendances', 'work_weeks', 'workers', 'honorariums', 'committee_members');
    }
}
