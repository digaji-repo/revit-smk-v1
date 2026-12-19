import Alpine from 'alpinejs';
import { computePosition, flip, shift, offset } from '@floating-ui/dom';

// Dark mode initializer
const savedTheme = localStorage.getItem('sim-revit-theme');
if (savedTheme === 'dark') {
  document.documentElement.classList.add('dark');
}

// Global Toast Store
Alpine.store('toast', {
  items: [],
  add({ type = 'info', title = '', message = '', duration = 5000 }) {
    const id = Date.now() + Math.random();
    const item = { id, type, title, message, paused: false, remaining: duration };
    this.items.push(item);
    this._schedule(item);
  },
  _schedule(item) {
    if (item._timer) clearTimeout(item._timer);
    item._started = Date.now();
    item._timer = setTimeout(() => this.remove(item.id), item.remaining);
  },
  pause(id) {
    const item = this.items.find((i) => i.id === id);
    if (!item || item.paused) return;
    item.paused = true;
    clearTimeout(item._timer);
    item.remaining = Math.max(800, item.remaining - (Date.now() - item._started));
  },
  resume(id) {
    const item = this.items.find((i) => i.id === id);
    if (!item || !item.paused) return;
    item.paused = false;
    this._schedule(item);
  },
  remove(id) {
    const idx = this.items.findIndex((i) => i.id === id);
    if (idx !== -1) {
      clearTimeout(this.items[idx]._timer);
      this.items.splice(idx, 1);
    }
  },
});

// Theme Store
Alpine.store('theme', {
  dark: document.documentElement.classList.contains('dark'),
  toggle() {
    this.dark = !this.dark;
    document.documentElement.classList.toggle('dark', this.dark);
    localStorage.setItem('sim-revit-theme', this.dark ? 'dark' : 'light');
  },
});

// Command Palette Store (Ctrl+K)
Alpine.store('cmd', {
  open: false,
  toggle() { this.open = !this.open; },
  close() { this.open = false; },
});

window.addEventListener('keydown', (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault();
    Alpine.store('cmd').toggle();
  }
});

// Floating UI Tooltip & Popover Directive
Alpine.data('floatingTooltip', (text = '') => ({
  open: false,
  text,
  timer: null,
  show() {
    this.timer = setTimeout(() => {
      this.open = true;
      this.$nextTick(() => this.reposition());
    }, 300);
  },
  hide() {
    clearTimeout(this.timer);
    this.open = false;
  },
  toggle() {
    this.open = !this.open;
    if (this.open) this.$nextTick(() => this.reposition());
  },
  reposition() {
    if (!this.$refs.trigger || !this.$refs.tip) return;
    computePosition(this.$refs.trigger, this.$refs.tip, {
      placement: 'top',
      middleware: [offset(6), flip(), shift({ padding: 8 })],
    }).then(({ x, y }) => {
      Object.assign(this.$refs.tip.style, { left: `${x}px`, top: `${y}px` });
    });
  },
}));

// Floating Dropdown Menu
Alpine.data('dropdownMenu', () => ({
  open: false,
  toggle() {
    this.open = !this.open;
    if (this.open) this.$nextTick(() => this.reposition());
  },
  close() { this.open = false; },
  reposition() {
    if (!this.$refs.trigger || !this.$refs.menu) return;
    computePosition(this.$refs.trigger, this.$refs.menu, {
      placement: 'bottom-end',
      middleware: [offset(4), flip(), shift({ padding: 8 })],
    }).then(({ x, y }) => {
      Object.assign(this.$refs.menu.style, { left: `${x}px`, top: `${y}px` });
    });
  },
}));

// Modal on Desktop / Draggable Bottom Sheet on Mobile (< 768px)
Alpine.data('modalSheet', (initialOpen = false) => ({
  open: initialOpen,
  dragY: 0,
  startY: 0,
  dragging: false,
  expanded: false,
  show() {
    this.open = true;
    this.dragY = 0;
    document.body.style.overflow = 'hidden';
    this.$nextTick(() => {
      const focusable = this.$refs.dialog?.querySelector('input, select, textarea, button:not([data-close])');
      if (focusable) focusable.focus();
    });
  },
  close() {
    this.open = false;
    this.dragY = 0;
    this.expanded = false;
    document.body.style.overflow = '';
  },
  onTouchStart(e) {
    this.dragging = true;
    this.startY = e.touches[0].clientY;
  },
  onTouchMove(e) {
    if (!this.dragging) return;
    const dy = e.touches[0].clientY - this.startY;
    if (dy > 0) this.dragY = dy;
    else if (dy < -40) this.expanded = true;
  },
  onTouchEnd() {
    if (!this.dragging) return;
    this.dragging = false;
    if (this.dragY > 110) this.close();
    else this.dragY = 0;
  },
}));

// Money Input (String-only, no JS float arithmetic, Indonesian mask: 1.234.567,00)
Alpine.data('moneyInput', (initialValue = '') => ({
  raw: '',
  display: '',
  init() {
    this.setFromNumericString(String(initialValue ?? ''));
  },
  setFromNumericString(val) {
    const clean = val.replace(/[^0-9.]/g, '');
    if (!clean) {
      this.raw = '';
      this.display = '';
      return;
    }
    const [intPart, decPart] = clean.split('.');
    const intClean = intPart.replace(/^0+(?=\d)/, '') || '0';
    const formattedInt = intClean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    if (decPart !== undefined && decPart.length > 0 && decPart !== '00') {
      const dec2 = decPart.slice(0, 2);
      this.raw = `${intClean}.${dec2}`;
      this.display = `${formattedInt},${dec2}`;
    } else {
      this.raw = intClean;
      this.display = formattedInt;
    }
  },
  onInput(e) {
    let v = e.target.value;
    // Allow digits and comma as Indonesian decimal separator
    v = v.replace(/[^0-9,]/g, '');
    const parts = v.split(',');
    const intClean = (parts[0] || '').replace(/^0+(?=\d)/, '');
    if (!intClean && parts.length === 1) {
      this.raw = '';
      this.display = '';
      return;
    }
    const formattedInt = (intClean || '0').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    if (parts.length > 1) {
      const dec2 = parts[1].slice(0, 2);
      this.raw = `${intClean || '0'}.${dec2}`;
      this.display = `${formattedInt},${dec2}`;
    } else {
      this.raw = intClean || '0';
      this.display = formattedInt;
    }
    this.$dispatch('money-change', { raw: this.raw });
  },
}));

// Indonesian DatePicker (Monday-first, dd/mm/yyyy display, YYYY-MM-DD hidden value)
Alpine.data('datePicker', ({ value = '', min = '', max = '' } = {}) => ({
  open: false,
  iso: value || '',
  display: '',
  min,
  max,
  viewYear: new Date().getFullYear(),
  viewMonth: new Date().getMonth(),
  months: ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'],
  days: ['Sen','Sel','Rab','Kam','Jum','Sab','Min'],
  init() {
    if (this.iso && /^\d{4}-\d{2}-\d{2}$/.test(this.iso)) {
      const [y, m, d] = this.iso.split('-').map(Number);
      this.viewYear = y;
      this.viewMonth = m - 1;
      this.display = `${String(d).padStart(2,'0')}/${String(m).padStart(2,'0')}/${y}`;
    }
  },
  get calendarCells() {
    const first = new Date(this.viewYear, this.viewMonth, 1);
    const startOffset = (first.getDay() + 6) % 7; // Monday = 0
    const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
    const cells = [];
    for (let i = 0; i < startOffset; i++) cells.push(null);
    for (let d = 1; d <= daysInMonth; d++) {
      const iso = `${this.viewYear}-${String(this.viewMonth + 1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
      const disabled = (this.min && iso < this.min) || (this.max && iso > this.max);
      cells.push({ day: d, iso, disabled });
    }
    return cells;
  },
  prevMonth() {
    if (this.viewMonth === 0) { this.viewMonth = 11; this.viewYear--; } else this.viewMonth--;
  },
  nextMonth() {
    if (this.viewMonth === 11) { this.viewMonth = 0; this.viewYear++; } else this.viewMonth++;
  },
  select(cell) {
    if (!cell || cell.disabled) return;
    this.iso = cell.iso;
    const [y, m, d] = cell.iso.split('-');
    this.display = `${d}/${m}/${y}`;
    this.open = false;
    this.$dispatch('date-change', { iso: this.iso });
  },
  onManualInput(e) {
    const v = e.target.value.trim();
    const m = v.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    if (m) {
      const iso = `${m[3]}-${m[2]}-${m[1]}`;
      if ((!this.min || iso >= this.min) && (!this.max || iso <= this.max)) {
        this.iso = iso;
        this.viewYear = Number(m[3]);
        this.viewMonth = Number(m[2]) - 1;
        this.$dispatch('date-change', { iso: this.iso });
      }
    }
  },
}));

// Searchable Select (local or server fetch with debounce, single/multi)
Alpine.data('searchableSelect', ({ options = [], selected = null, url = '', multiple = false } = {}) => ({
  open: false,
  query: '',
  options,
  selected: multiple ? (Array.isArray(selected) ? selected : []) : selected,
  activeIdx: 0,
  loading: false,
  debounceTimer: null,
  get filtered() {
    if (url || !this.query.trim()) return this.options;
    const q = this.query.toLowerCase();
    return this.options.filter((o) => o.label.toLowerCase().includes(q) || (o.sub || '').toLowerCase().includes(q));
  },
  get selectedLabel() {
    if (multiple) return '';
    const found = this.options.find((o) => String(o.value) === String(this.selected));
    return found ? found.label : '';
  },
  onSearch() {
    this.activeIdx = 0;
    if (!url) return;
    clearTimeout(this.debounceTimer);
    this.debounceTimer = setTimeout(async () => {
      this.loading = true;
      try {
        const res = await fetch(`${url}?q=${encodeURIComponent(this.query)}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (res.ok) this.options = await res.json();
      } finally {
        this.loading = false;
      }
    }, 250);
  },
  choose(opt) {
    if (multiple) {
      const exists = this.selected.includes(opt.value);
      this.selected = exists ? this.selected.filter((v) => v !== opt.value) : [...this.selected, opt.value];
    } else {
      this.selected = opt.value;
      this.open = false;
    }
    this.$dispatch('select-change', { value: this.selected, option: opt });
  },
  removeChip(val) {
    this.selected = this.selected.filter((v) => v !== val);
  },
}));

// Bulk Select Table
Alpine.data('bulkTable', (ids = []) => ({
  allIds: ids.map(String),
  selected: [],
  get allSelected() {
    return this.allIds.length > 0 && this.selected.length === this.allIds.length;
  },
  toggleAll() {
    this.selected = this.allSelected ? [] : [...this.allIds];
  },
  toggle(id) {
    const s = String(id);
    this.selected = this.selected.includes(s) ? this.selected.filter((i) => i !== s) : [...this.selected, s];
  },
  clear() { this.selected = []; },
}));

window.Alpine = Alpine;
Alpine.start();
