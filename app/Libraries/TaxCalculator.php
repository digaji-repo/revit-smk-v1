<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Mesin pajak berbasis aturan (tabel tax_rules). Tidak ada tarif yang ditulis di kode.
 *
 * Konteks (ctx):
 *   txn_date   string Y-m-d
 *   amount     string|int|float   nilai transaksi (bruto, sesuai kuitansi)
 *   category   string             kode kategori biaya (a/b/c/d)
 *   payee_kind string|null        toko, jasa, tenaga_ahli, ...
 *   has_npwp   bool
 *   tax_group  string|null        PNS_IV, PNS_III, NON_PNS (PPh 21)
 *
 * Perhitungan memakai BCMath (desimal tepat) dan pembulatan half-up per langkah,
 * sama dengan ROUND(x, 2) di Excel.
 */
final class TaxCalculator
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    /** @return list<array{tax_type_id:int,tax_code:string,rule_id:int,rule_snapshot:array,base_amount:string,rate:string,tax_amount:string}> */
    public function calculate(array $ctx): array
    {
        $amount = $this->dec($ctx['amount']);
        $rules  = $this->selectRules($ctx, $amount);

        // DPP ditentukan lebih dulu oleh aturan "harga sudah termasuk pajak" (PPN), dipakai aturan lain.
        $dpp = null;
        foreach ($rules as $r) {
            if ($r['method'] === 'extract_from_inclusive') {
                $dpp = $this->round(bcdiv(bcmul($amount, '100', 12), bcadd('100', $r['rate'], 12), 12), (int) $r['rounding']);
            }
        }

        $lines = [];
        foreach ($rules as $r) {
            [$base, $tax] = $this->compute($r, $amount, $dpp);
            $lines[] = [
                'tax_type_id'   => (int) $r['tax_type_id'],
                'tax_code'      => $r['tax_code'],
                'rule_id'       => (int) $r['id'],
                'rule_snapshot' => [
                    'code' => $r['code'], 'name' => $r['name'], 'method' => $r['method'], 'rate' => $r['rate'],
                    'factor' => $r['factor'], 'rounding' => (int) $r['rounding'], 'min_amount' => $r['min_amount'],
                    'conditions' => json_decode((string) $r['conditions'], true), 'valid_from' => $r['valid_from'],
                    'needs_confirmation' => (int) $r['needs_confirmation'],
                ],
                'base_amount' => $base,
                'rate'        => $r['rate'],
                'tax_amount'  => $tax,
            ];
        }

        return $lines;
    }

    /** Satu aturan per jenis pajak: prioritas tertinggi. Seri = galat (BR-15). */
    private function selectRules(array $ctx, string $amount): array
    {
        $date = $ctx['txn_date'];
        $rows = $this->db->query(
            'SELECT r.*, t.code AS tax_code FROM tax_rules r JOIN tax_types t ON t.id = r.tax_type_id
             WHERE r.is_active = 1 AND t.is_active = 1 AND r.valid_from <= ? AND (r.valid_to IS NULL OR r.valid_to >= ?)
             ORDER BY t.sort_order, r.priority DESC, r.id',
            [$date, $date]
        )->getResultArray();

        $byType = [];
        foreach ($rows as $r) {
            if ($this->matches($r, $ctx, $amount)) {
                $byType[$r['tax_type_id']][] = $r;
            }
        }

        $out = [];
        foreach ($byType as $list) {
            if (isset($list[1]) && (int) $list[0]['priority'] === (int) $list[1]['priority']) {
                throw new RuntimeException(sprintf(
                    'Aturan pajak bentrok untuk %s: "%s" dan "%s" cocok dengan prioritas sama. Perbaiki aturan atau pilih manual.',
                    $list[0]['tax_code'], $list[0]['code'], $list[1]['code']
                ));
            }
            $out[] = $list[0];
        }

        return $out;
    }

    private function matches(array $r, array $ctx, string $amount): bool
    {
        if (bccomp($amount, (string) $r['min_amount'], 2) <= 0) {
            return false; // berlaku hanya bila nilai LEBIH BESAR dari min_amount
        }

        $cond = json_decode((string) $r['conditions'], true) ?: [];
        foreach ($cond as $key => $want) {
            $have = $ctx[$key] ?? null;
            if ($have === null) {
                return false; // data tidak ada: tidak cocok (aman)
            }
            if (is_bool($want)) {
                if ((bool) $have !== $want) {
                    return false;
                }
            } elseif (! in_array($have, (array) $want, true)) {
                return false;
            }
        }

        return true;
    }

    /** @return array{0:string,1:string} [base_amount, tax_amount] */
    private function compute(array $r, string $amount, ?string $dpp): array
    {
        $scale = (int) $r['rounding'];
        $rate  = (string) $r['rate'];

        switch ($r['method']) {
            case 'extract_from_inclusive':
                $base = $dpp ?? $this->round(bcdiv(bcmul($amount, '100', 12), bcadd('100', $rate, 12), 12), $scale);
                $tax  = $this->round(bcdiv(bcmul($amount, $rate, 12), bcadd('100', $rate, 12), 12), $scale);
                return [$base, $tax];

            case 'percent_of_gross':
                return [$amount, $this->round(bcdiv(bcmul($amount, $rate, 12), '100', 12), $scale)];

            case 'percent_of_dpp':
                $base = $dpp ?? $amount;
                return [$base, $this->round(bcdiv(bcmul($base, $rate, 12), '100', 12), $scale)];

            case 'dpp_nilai_lain':
                $base = $this->round(bcmul($dpp ?? $amount, (string) $r['factor'], 12), $scale);
                return [$base, $this->round(bcdiv(bcmul($base, $rate, 12), '100', 12), $scale)];

            case 'fixed':
                return [$amount, $this->round($rate, $scale)];

            case 'tiered':
                $tiers = $this->db->query('SELECT from_amount, to_amount, rate FROM tax_rule_tiers WHERE rule_id = ? ORDER BY from_amount', [$r['id']])->getResultArray();
                $tax = '0';
                foreach ($tiers as $t) {
                    if (bccomp($amount, (string) $t['from_amount'], 2) <= 0) {
                        break;
                    }
                    $upper = $t['to_amount'] === null || bccomp($amount, (string) $t['to_amount'], 2) < 0 ? $amount : (string) $t['to_amount'];
                    $slice = bcsub($upper, (string) $t['from_amount'], 2);
                    $tax   = bcadd($tax, bcdiv(bcmul($slice, (string) $t['rate'], 12), '100', 12), 12);
                }
                return [$amount, $this->round($tax, $scale)];
        }

        throw new RuntimeException('Metode pajak tidak dikenal: ' . $r['method']);
    }

    /** Pembulatan half-up (untuk nilai positif), sama dengan ROUND() Excel. */
    private function round(string $v, int $scale): string
    {
        $half = '0.' . str_repeat('0', $scale) . '5';

        return bcadd(bcadd($v, $half, $scale + 8), '0', $scale);
    }

    private function dec(string|int|float $v): string
    {
        return is_float($v) ? sprintf('%.2F', $v) : bcadd((string) $v, '0', 2);
    }
}
