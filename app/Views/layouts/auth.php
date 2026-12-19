<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc(($title ?? 'Masuk') . ' — SIM Revitalisasi Sekolah') ?></title>
    <link rel="icon" href="<?= base_url('assets/logo/favicon.ico') ?>" sizes="any">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/logo/favicon.svg') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/logo/apple-touch-icon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/app.css') ?: 1 ?>">
    <script>
        (function () {
            if (localStorage.getItem('sim-revit-theme') === 'dark') document.documentElement.classList.add('dark');
            var acc = localStorage.getItem('sim-revit-accent') || 'ios-blue';
            if (['ios-blue', 'soft-green', 'soft-pink', 'terracotta', 'matte-black'].indexOf(acc) === -1) acc = 'ios-blue';
            document.documentElement.setAttribute('data-accent', acc);
        })();
    </script>
    <script defer src="<?= base_url('assets/app.js') ?>?v=<?= @filemtime(FCPATH . 'assets/app.js') ?: 1 ?>"></script>
</head>
<body class="min-h-full bg-muted/40 text-foreground flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <?= $this->renderSection('content') ?>
    </div>
</body>
</html>
