<?php

declare(strict_types=1);

namespace App\Database;

use CodeIgniter\Database\Migration;

/**
 * Base class untuk semua migrasi sistem keuangan revitalisasi.
 * Ditulis dengan Forge CI4 agar jalan di PostgreSQL (utama) dan MySQL 8.
 * Hal yang khusus PostgreSQL (trigger, fungsi) ada di migrasi terakhir.
 */
abstract class BaseMigration extends Migration
{
    protected function isPg(): bool
    {
        return $this->db->DBDriver === 'Postgre';
    }

    protected function isMySql(): bool
    {
        return in_array($this->db->DBDriver, ['MySQLi', 'PDO'], true);
    }

    /** Kolom primary key bigint auto increment. */
    protected function id(): array
    {
        return ['type' => 'BIGINT', 'auto_increment' => true];
    }

    /** Kolom foreign key bigint. */
    protected function ref(bool $null = false): array
    {
        return ['type' => 'BIGINT', 'null' => $null];
    }

    /** Nilai uang: numeric(18,2). Jangan pernah pakai float. */
    protected function money(bool $null = false, string|int|null $default = 0): array
    {
        $f = ['type' => 'DECIMAL', 'constraint' => '18,2', 'null' => $null];
        if ($default !== null) {
            $f['default'] = $default;
        }

        return $f;
    }

    protected function str(int $len, bool $null = false, ?string $default = null): array
    {
        $f = ['type' => 'VARCHAR', 'constraint' => $len, 'null' => $null];
        if ($default !== null) {
            $f['default'] = $default;
        }

        return $f;
    }

    protected function text(bool $null = true): array
    {
        return ['type' => 'TEXT', 'null' => $null];
    }

    protected function date(bool $null = false): array
    {
        return ['type' => 'DATE', 'null' => $null];
    }

    protected function stamp(): array
    {
        return ['type' => $this->isMySql() ? 'DATETIME' : 'TIMESTAMP', 'null' => true];
    }

    protected function small(bool $null = false, ?int $default = null): array
    {
        $f = ['type' => 'SMALLINT', 'null' => $null];
        if ($default !== null) {
            $f['default'] = $default;
        }

        return $f;
    }

    /** Penanda 0/1 (dibuat SMALLINT supaya portabel antar database). */
    protected function flag(int $default = 1): array
    {
        return $this->small(false, $default);
    }

    protected function json(bool $null = true): array
    {
        return ['type' => $this->isPg() ? 'JSONB' : 'JSON', 'null' => $null];
    }

    /** created_at dan updated_at. */
    protected function timestamps(): array
    {
        return ['created_at' => $this->stamp(), 'updated_at' => $this->stamp()];
    }

    /**
     * Buat tabel dengan primary key `id`.
     *
     * @param array<string,array> $fields   definisi kolom (tanpa id)
     * @param list<array{0:string|list<string>,1:string}> $unique  [kolom, nama]
     * @param list<array{0:string|list<string>,1:string}> $indexes [kolom, nama]
     * @param list<array{0:string,1:string,2:string,3?:string}> $fks [kolom, tabel, kolom_tujuan, onDelete]
     */
    protected function make(string $table, array $fields, array $unique = [], array $indexes = [], array $fks = [], bool $timestamps = true): void
    {
        $cols = ['id' => $this->id()] + $fields + ($timestamps ? $this->timestamps() : []);
        $this->forge->addField($cols);
        $this->forge->addKey('id', true);

        foreach ($unique as [$cols_, $name]) {
            $this->forge->addUniqueKey($cols_, $name);
        }

        foreach ($indexes as [$cols_, $name]) {
            $this->forge->addKey($cols_, false, false, $name);
        }

        foreach ($fks as $fk) {
            $this->forge->addForeignKey($fk[0], $fk[1], $fk[2], 'CASCADE', $fk[3] ?? 'RESTRICT');
        }

        $attributes = $this->isMySql() ? ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'] : [];
        $this->forge->createTable($table, true, $attributes);
    }

    /** Hapus tabel-tabel (urutan sudah harus dari anak ke induk). */
    protected function dropAll(string ...$tables): void
    {
        foreach ($tables as $t) {
            $this->forge->dropTable($t, true, true);
        }
    }
}
