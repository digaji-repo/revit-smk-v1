<?php
$toneMap = [
    'neutral'     => 'text-muted-foreground bg-secondary',
    'primary'     => 'text-primary bg-primary/10',
    'success'     => 'text-success bg-success/10',
    'warning'     => 'text-warning bg-warning/10',
    'destructive' => 'text-destructive bg-destructive/10',
];
$iconCls = $toneMap[$tone] ?? $toneMap['neutral'];
?>
<div class="card p-4 flex items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="text-xs font-medium text-muted-foreground"><?= esc($label) ?></p>
        <p class="mt-1.5 text-xl font-semibold tracking-tight tabular-nums truncate"><?= esc($value) ?></p>
        <?php if ($sub !== ''): ?>
            <p class="mt-1 text-xs text-muted-foreground truncate"><?= esc($sub) ?></p>
        <?php endif ?>
    </div>
    <div class="h-9 w-9 rounded-md flex items-center justify-center shrink-0 <?= $iconCls ?>">
        <?= lucide($icon, 18) ?>
    </div>
</div>
