import Alpine from 'alpinejs';
import { computePosition, flip, shift, offset } from '@floating-ui/dom';

// Dark mode initializer
if (localStorage.getItem('sim-revit-theme') === 'dark') {
  document.documentElement.classList.add('dark');
}

// Rupiah Normalization Helpers (String-safe, Indonesian format: 1.234.567 or 1.234.567,50)
window.normalizeRupiah = function normalizeRupiah(input) {
  let s = String(input ?? '').trim();
  if (!s) return { raw: '', display: '' };
  s = s.replace(/Rp/gi, '').replace(/\s+/g, '');

  // If input looks like standard DB decimal "2975000.00" or "2975000.50" (dot decimal, no comma)
  if (!s.includes(',') && /^\d+\.\d{1,2}$/.test(s)) {
    const [intP, decP] = s.split('.');
    const intClean = intP.replace(/^0+(?=\d)/, '') || '0';
    const fmtInt = intClean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    if (decP === '00' || decP === '0') {
      return { raw: intClean, display: fmtInt };
    }
    return { raw: `${intClean}.${decP}`, display: `${fmtInt},${decP}` };
  }

  // Otherwise treat dots as thousand separators and comma as Indonesian decimal separator
  s = s.replace(/\./g, '').replace(/[^0-9,]/g, '');
  if (!s) return { raw: '', display: '' };
  const parts = s.split(',');
  const intClean = (parts[0] || '').replace(/^0+(?=\d)/, '');
  if (!intClean && parts.length === 1) return { raw: '', display: '' };
  const fmtInt = (intClean || '0').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  if (parts.length > 1) {
    const dec2 = parts[1].slice(0, 2);
    return { raw: `${intClean || '0'}.${dec2}`, display: `${fmtInt},${dec2}` };
  }
  return { raw: intClean || '0', display: fmtInt };
};

window.rupiahToFloat = function rupiahToFloat(val) {
  const { raw } = window.normalizeRupiah(val);
  const n = parseFloat(raw || '0');
  return isNaN(n) ? 0 : n;
};

// Global Toast Store (top-right stacked, auto-dismiss 5s, pause on hover)
Alpine.store('toast', {
  items: [],
  add({ type = 'info', title = '', message = '', duration = 5000 }) {
    const normType = type === 'error' ? 'destructive' : type;
    const id = Date.now() + Math.random();
    const item = { id, type: normType, title, message, paused: false, remaining: duration };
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

// Theme Store (Light / Matte Black Dark)
Alpine.store('theme', {
  dark: document.documentElement.classList.contains('dark'),
  toggle() {
    this.dark = !this.dark;
    document.documentElement.classList.toggle('dark', this.dark);
    localStorage.setItem('sim-revit-theme', this.dark ? 'dark' : 'light');
  },
});

// Collapsible Sidebar Store (Desktop Icon Rail + Mobile Drawer)
Alpine.store('sidebar', {
  mobileOpen: false,
  collapsed: localStorage.getItem('sim-revit-sidebar') === 'collapsed',
  toggleCollapse() {
    this.collapsed = !this.collapsed;
    localStorage.setItem('sim-revit-sidebar', this.collapsed ? 'collapsed' : 'expanded');
  },
  openMobile() { this.mobileOpen = true; },
  closeMobile() { this.mobileOpen = false; },
});

// Global Slide-Over Detail Drawer (z-50)
Alpine.store('detailDrawer', {
  open: false,
  loading: false,
  title: '',
  subtitle: '',
  html: '',
  async openUrl(url, title = 'Detail', subtitle = '') {
    this.title = title;
    this.subtitle = subtitle;
    this.html = '';
    this.loading = true;
    this.open = true;
    document.body.style.overflow = 'hidden';
    try {
      const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!res.ok) throw new Error('Gagal memuat detail.');
      this.html = await res.text();
    } catch (e) {
      this.html = `<div class="p-4 text-xs text-destructive">Gagal memuat detail: ${e.message}</div>`;
    } finally {
      this.loading = false;
    }
  },
  openHtml(title, subtitle, html) {
    this.title = title;
    this.subtitle = subtitle;
    this.html = html;
    this.loading = false;
    this.open = true;
    document.body.style.overflow = 'hidden';
  },
  close() {
    this.open = false;
    document.body.style.overflow = '';
  },
});

// Global Nested / Stacked Preview Modal (Level 2 — z-[70], sits cleanly above CRUD Modals & SlideOver)
Alpine.store('previewModal', {
  open: false,
  title: 'Pratinjau',
  mode: 'html', // 'html' | 'iframe' | 'image'
  url: '',
  html: '',
  openIframe(title, url) {
    this.title = title;
    this.mode = 'iframe';
    this.url = url;
    this.html = '';
    this.open = true;
  },
  openImage(title, url) {
    this.title = title;
    this.mode = 'image';
    this.url = url;
    this.html = '';
    this.open = true;
  },
  openHtml(title, html) {
    this.title = title;
    this.mode = 'html';
    this.url = '';
    this.html = html;
    this.open = true;
  },
  close() {
    this.open = false;
    this.url = '';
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
  if (e.key === 'Escape') {
    if (Alpine.store('previewModal').open) {
      Alpine.store('previewModal').close();
    } else if (Alpine.store('detailDrawer').open) {
      Alpine.store('detailDrawer').close();
    }
  }
});

// Floating UI Tooltip & Popover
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

// Modal on Desktop / Draggable Bottom Sheet on Mobile (< 768px) — supports nested Level-2 preview modal
Alpine.data('modalSheet', (initialOpen = false) => ({
  open: initialOpen,
  nestedOpen: false,
  dragY: 0,
  startY: 0,
  dragging: false,
  expanded: false,
  show() {
    this.open = true;
    this.dragY = 0;
    document.body.style.overflow = 'hidden';
    this.$nextTick(() => {
      const focusable = this.$refs.dialog?.querySelector('input:not([type=hidden]), select, textarea');
      if (focusable) focusable.focus();
    });
  },
  close() {
    if (this.nestedOpen || Alpine.store('previewModal').open) return;
    this.open = false;
    this.dragY = 0;
    this.expanded = false;
    document.body.style.overflow = '';
  },
  forceClose() {
    this.nestedOpen = false;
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
    if (this.dragY > 110) this.forceClose();
    else this.dragY = 0;
  },
}));

// Money Input (String-only, Indonesian Rupiah mask: 1.234.567 or 1.234.567,50)
Alpine.data('moneyInput', (initialValue = '') => ({
  raw: '',
  display: '',
  init() {
    const res = window.normalizeRupiah(initialValue);
    this.raw = res.raw;
    this.display = res.display;
  },
  onInput(e) {
    const res = window.normalizeRupiah(e.target.value);
    this.raw = res.raw;
    this.display = res.display;
    e.target.value = res.display;
    this.$dispatch('money-change', { raw: this.raw, display: this.display });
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
    const startOffset = (first.getDay() + 6) % 7;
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

// Searchable Select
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
