<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= esc($title ?? 'Cetak Dokumen') ?></title>
    <style>
        @page { size: <?= esc($pageSize ?? 'A4 landscape') ?>; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #111; margin: 0; }
        h1, h2, h3 { margin: 0; text-align: center; }
        h1 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.3px; }
        h2 { font-size: 11px; font-weight: normal; margin-top: 2px; }
        .meta { width: 100%; margin: 10px 0; border-collapse: collapse; }
        .meta td { padding: 1.5px 4px; border: none; font-size: 10px; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.grid th, table.grid td { border: 1px solid #333; padding: 3.5px 5px; vertical-align: top; }
        table.grid th { background: #f1f5f9; text-align: center; font-weight: bold; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .subitem { color: #334155; font-size: 9px; padding-left: 14px !important; }
        .sign-table { width: 100%; margin-top: 22px; border-collapse: collapse; page-break-inside: avoid; }
        .sign-table td { width: 33.33%; text-align: center; vertical-align: top; border: none; padding: 4px; }
        .sign-space { height: 54px; }
        .toolbar { padding: 8px 14px; background: #0f172a; color: #fff; display: flex; gap: 8px; align-items: center; }
        .toolbar button, .toolbar a { background: #2563eb; color: #fff; border: none; padding: 6px 12px; border-radius: 4px; font-size: 12px; cursor: pointer; text-decoration: none; }
        .toolbar a.sec { background: #334155; }
        @media print { .toolbar { display: none !important; } }
    </style>
</head>
<body>
<?php if (empty($forPdf)): ?>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak / Print</button>
        <a href="javascript:history.back()" class="sec">Kembali</a>
    </div>
<?php endif ?>
<div style="<?= empty($forPdf) ? 'padding: 16px;' : '' ?>">
    <?= $this->renderSection('content') ?>
</div>
</body>
</html>
