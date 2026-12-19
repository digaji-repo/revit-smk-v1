<div class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border py-12 px-4 text-center">
    <div class="h-11 w-11 rounded-lg bg-muted flex items-center justify-center text-muted-foreground mb-3">
        <?= lucide($icon, 22) ?>
    </div>
    <h3 class="text-sm font-semibold text-foreground"><?= esc($title) ?></h3>
    <p class="mt-1 text-xs text-muted-foreground max-w-sm"><?= esc($description) ?></p>
    <?php if ($actionLabel !== '' && $actionUrl !== ''): ?>
        <a href="<?= esc($actionUrl, 'attr') ?>" class="btn btn-primary btn-sm mt-4">
            <?= lucide('plus', 15) ?>
            <span><?= esc($actionLabel) ?></span>
        </a>
    <?php endif ?>
</div>
