<div x-data="datePicker({ value: '<?= esc($value, 'js') ?>', min: '<?= esc($min, 'js') ?>', max: '<?= esc($max, 'js') ?>' })"
     @keydown.escape.window="open = false"
     class="relative w-full">
    <?php if ($label !== ''): ?>
        <label class="form-label">
            <?= esc($label) ?><?php if ($required): ?> <span class="text-destructive">*</span><?php endif ?>
        </label>
    <?php endif ?>
    <div class="relative">
        <input type="text"
               x-model="display"
               @input="onManualInput($event)"
               @focus="open = true"
               placeholder="dd/mm/yyyy"
               autocomplete="off"
               <?= $required ? 'required' : '' ?>
               class="form-input pr-9 tabular-nums <?= $error ? 'border-destructive' : '' ?>" />
        <button type="button" @click="open = !open"
                class="absolute inset-y-0 right-0 flex items-center px-2.5 text-muted-foreground hover:text-foreground"
                aria-label="Pilih tanggal">
            <?= lucide('calendar', 15) ?>
        </button>
        <input type="hidden" name="<?= esc($name, 'attr') ?>" :value="iso" />
    </div>

    <div x-show="open" x-cloak @click.outside="open = false"
         class="fixed inset-x-0 bottom-0 z-50 rounded-t-xl border bg-popover p-4 md:absolute md:inset-auto md:left-0 md:mt-1 md:w-72 md:rounded-lg">
        <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-muted md:hidden"></div>
        <div class="flex items-center justify-between mb-2">
            <button type="button" @click="prevMonth()" class="btn btn-ghost btn-icon h-7 w-7" aria-label="Bulan sebelumnya"><?= lucide('chevron-left', 15) ?></button>
            <span class="text-xs font-semibold" x-text="months[viewMonth] + ' ' + viewYear"></span>
            <button type="button" @click="nextMonth()" class="btn btn-ghost btn-icon h-7 w-7" aria-label="Bulan berikutnya"><?= lucide('chevron-right', 15) ?></button>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-medium text-muted-foreground mb-1">
            <template x-for="d in days" :key="d"><span x-text="d"></span></template>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-xs">
            <template x-for="(cell, idx) in calendarCells" :key="idx">
                <div>
                    <template x-if="cell">
                        <button type="button"
                                @click="select(cell)"
                                :disabled="cell.disabled"
                                :class="{
                                    'bg-primary text-primary-foreground font-semibold': cell.iso === iso,
                                    'hover:bg-accent': cell.iso !== iso && !cell.disabled,
                                    'opacity-30 cursor-not-allowed': cell.disabled
                                }"
                                class="h-8 w-8 rounded-md tabular-nums transition-colors"
                                x-text="cell.day"></button>
                    </template>
                </div>
            </template>
        </div>
    </div>
    <?php if ($error !== ''): ?>
        <p class="form-error"><?= esc($error) ?></p>
    <?php endif ?>
</div>
