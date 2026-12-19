<?php
$styles = [
    'info'        => ['border-primary/30 bg-primary/5 text-foreground', 'text-primary', 'info'],
    'success'     => ['border-success/30 bg-success/5 text-foreground', 'text-success', 'check'],
    'warning'     => ['border-warning/40 bg-warning/10 text-foreground', 'text-warning', 'alert-triangle'],
    'destructive' => ['border-destructive/40 bg-destructive/10 text-destructive', 'text-destructive', 'alert-triangle'],
];
[$boxCls, $iconCls, $iconName] = $styles[$type] ?? $styles['info'];
?>
<div x-data="{ open: true }" x-show="open" role="alert"
     class="flex items-start gap-3 rounded-lg border px-4 py-3 text-sm <?= $boxCls ?>">
    <span class="mt-0.5 <?= $iconCls ?>"><?= lucide($iconName, 16) ?></span>
    <div class="flex-1 min-w-0">
        <?php if ($title !== ''): ?>
            <p class="font-semibold leading-5"><?= esc($title) ?></p>
        <?php endif ?>
        <?php if ($message !== ''): ?>
            <p class="text-xs opacity-90 mt-0.5"><?= esc($message) ?></p>
        <?php endif ?>
    </div>
    <?php if ($dismissible): ?>
        <button type="button" @click="open = false" class="p-1 rounded hover:bg-black/5 dark:hover:bg-white/10" aria-label="Tutup">
            <?= lucide('x', 14) ?>
        </button>
    <?php endif ?>
</div>
