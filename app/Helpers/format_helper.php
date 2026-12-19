<?php

declare(strict_types=1);

if (! function_exists('rupiah')) {
    /**
     * Format angka desimal (string/int/float) ke format Indonesia: Rp 1.234.567,00
     * Menggunakan manipulasi string/BCMath agar tidak terkena galat floating point.
     */
    function rupiah(string|int|float|null $amount, bool $withSymbol = true, int $decimals = 2): string
    {
        if ($amount === null || $amount === '') {
            return $withSymbol ? 'Rp 0,00' : '0,00';
        }
        $str = is_float($amount) ? sprintf('%.' . $decimals . 'F', $amount) : bcadd((string) $amount, '0', $decimals);
        $neg = str_starts_with($str, '-');
        if ($neg) {
            $str = substr($str, 1);
        }
        $parts = explode('.', $str);
        $intPart = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $parts[0]);
        $formatted = $decimals > 0 ? $intPart . ',' . ($parts[1] ?? str_repeat('0', $decimals)) : $intPart;
        $prefix = ($neg ? '-' : '') . ($withSymbol ? 'Rp ' : '');

        return $prefix . $formatted;
    }
}

if (! function_exists('tgl_indo')) {
    /** Format tanggal YYYY-MM-DD ke "19 Des 2026" atau "19 Desember 2026". */
    function tgl_indo(?string $date, bool $long = false): string
    {
        if (! $date) {
            return '-';
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return $date;
        }
        $shortMonths = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $longMonths  = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $m = (int) date('n', $ts);

        return date('j', $ts) . ' ' . ($long ? $longMonths[$m] : $shortMonths[$m]) . ' ' . date('Y', $ts);
    }
}

if (! function_exists('nama_bulan')) {
    function nama_bulan(int $month): string
    {
        $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $months[$month] ?? (string) $month;
    }
}

if (! function_exists('terbilang')) {
    /** Konversi nominal angka bulat ke teks Rupiah bahasa Indonesia (untuk Kuitansi). */
    function terbilang(string|int|float $amount): string
    {
        $n = (int) bcadd((string) $amount, '0', 0);
        if ($n < 0) {
            return 'Minus ' . terbilang(abs($n));
        }
        if ($n === 0) {
            return 'Nol';
        }
        $words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($n < 12) {
            return $words[$n];
        }
        if ($n < 20) {
            return terbilang($n - 10) . ' Belas';
        }
        if ($n < 100) {
            return trim(terbilang((int) ($n / 10)) . ' Puluh ' . ($n % 10 ? terbilang($n % 10) : ''));
        }
        if ($n < 200) {
            return trim('Seratus ' . ($n - 100 ? terbilang($n - 100) : ''));
        }
        if ($n < 1000) {
            return trim(terbilang((int) ($n / 100)) . ' Ratus ' . ($n % 100 ? terbilang($n % 100) : ''));
        }
        if ($n < 2000) {
            return trim('Seribu ' . ($n - 1000 ? terbilang($n - 1000) : ''));
        }
        if ($n < 1000000) {
            return trim(terbilang((int) ($n / 1000)) . ' Ribu ' . ($n % 1000 ? terbilang($n % 1000) : ''));
        }
        if ($n < 1000000000) {
            return trim(terbilang((int) ($n / 1000000)) . ' Juta ' . ($n % 1000000 ? terbilang($n % 1000000) : ''));
        }
        if ($n < 1000000000000) {
            return trim(terbilang((int) ($n / 1000000000)) . ' Miliar ' . ($n % 1000000000 ? terbilang($n % 1000000000) : ''));
        }

        return (string) $n;
    }
}

if (! function_exists('parse_money')) {
    /** Normalisasi input uang Indonesia ("1.234.567,50" atau "1234567.50") menjadi string desimal valid BCMath. */
    function parse_money(string|int|float|null $val): string
    {
        if ($val === null || $val === '') {
            return '0.00';
        }
        $s = trim((string) $val);
        $s = str_replace(['Rp', 'rp', ' '], '', $s);
        if (str_contains($s, ',')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }
        $s = preg_replace('/[^0-9.\-]/', '', $s);
        if ($s === '' || $s === '-' || $s === '.') {
            return '0.00';
        }

        return bcadd($s, '0', 2);
    }
}
