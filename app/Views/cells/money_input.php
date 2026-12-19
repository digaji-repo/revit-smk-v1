<div x-data="moneyInput('<?= esc($value, 'js') ?>')" class="w-full">
    <?php if ($label !== ''): ?>
        <label for="<?= esc($id, 'attr') ?>" class="form-label">
            <?= esc($label) ?><?php if ($required): ?> <span class="text-destructive">*</span><?php endif ?>
        </label>
    <?php endif ?>
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-xs font-medium text-muted-foreground">Rp</span>
        <input type="text"
               id="<?= esc($id, 'attr') ?>"
               inputmode="decimal"
               x-model="display"
               @input="onInput($event)"
               placeholder="<?= esc($placeholder, 'attr') ?>"
               <?= $required ? 'required' : '' ?>
               class="form-input pl-9 text-right tabular-nums <?= $error ? 'border-destructive focus-visible:ring-destructive' : '' ?>" />
        <input type="hidden" name="<?= esc($name, 'attr') ?>" :value="raw" />
    </div>
    <?php if ($error !== ''): ?>
        <p class="form-error"><?= esc($error) ?></p>
    <?php endif ?>
</div>
