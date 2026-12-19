<?php

declare(strict_types=1);

use App\Libraries\Policy;
use App\Libraries\TaxCalculator;
use CodeIgniter\Test\CIUnitTestCase;

final class TaxAndFormatTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper(['format', 'icon']);
    }

    public function testRupiahAndParseMoneyAreExactWithoutFloatError(): void
    {
        $this->assertSame('Rp 1.234.567,00', rupiah('1234567'));
        $this->assertSame('Rp 2.680.180,18', rupiah('2680180.18'));
        $this->assertSame('2975000.00', parse_money('Rp 2.975.000,00'));
        $this->assertSame('12500.50', parse_money('12.500,50'));
        $this->assertSame('19 Des 2026', tgl_indo('2026-12-19'));
        $this->assertSame('Dua Juta Sembilan Ratus Tujuh Puluh Lima Ribu', terbilang('2975000'));
    }

    public function testPolicyMatrixEnforcesRoleSeparation(): void
    {
        $this->assertTrue(Policy::can('admin', 'tax.rules.manage'));
        $this->assertTrue(Policy::can('admin', 'period.reopen'));
        $this->assertFalse(Policy::can('bendahara', 'tax.rules.manage'));
        $this->assertFalse(Policy::can('bendahara', 'period.reopen'));
        $this->assertTrue(Policy::can('bendahara', 'finance.write'));
        $this->assertTrue(Policy::can('ketua_p2sp', 'finance.approve'));
        $this->assertFalse(Policy::can('auditor', 'finance.write'));
        $this->assertTrue(Policy::can('auditor', 'audit.view'));
        $this->assertFalse(Policy::can('perencana', 'finance.write'));
        $this->assertTrue(Policy::can('perencana', 'rpd.write'));
    }

    public function testTaxCalculatorMatchesExcelRoundingExample(): void
    {
        $db   = db_connect();
        $calc = new TaxCalculator($db);

        // Contoh Bab 6.5 Rancangan.md: Belanja bahan Rp 2.975.000 ber-NPWP
        $lines = $calc->calculate([
            'txn_date'   => '2026-12-01',
            'amount'     => '2975000.00',
            'category'   => 'b',
            'payee_kind' => 'toko',
            'has_npwp'   => true,
            'tax_group'  => null,
        ]);

        $byCode = array_column($lines, null, 'tax_code');
        $this->assertArrayHasKey('PPN', $byCode);
        $this->assertArrayHasKey('PPH22', $byCode);
        $this->assertSame('2680180.18', $byCode['PPN']['base_amount']);
        $this->assertSame('294819.82', $byCode['PPN']['tax_amount']);
        $this->assertSame('2680180.18', $byCode['PPH22']['base_amount']);
        $this->assertSame('40202.70', $byCode['PPH22']['tax_amount']);
    }
}
