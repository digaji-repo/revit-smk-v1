import Alpine from 'alpinejs';
import { computePosition, flip, shift, offset } from '@floating-ui/dom';

// Dark mode & Accent color initializer
if (localStorage.getItem('sim-revit-theme') === 'dark') {
  document.documentElement.classList.add('dark');
}
const savedAccent = localStorage.getItem('sim-revit-accent') || 'ios-blue';
if (savedAccent && savedAccent !== 'neutral') {
  document.documentElement.setAttribute('data-accent', savedAccent);
} else {
  document.documentElement.removeAttribute('data-accent');
}

// Rupiah Normalization Helpers (String-safe, Indonesian format: 1.234.567 or 1.234.567,50)
window.normalizeRupiah = function normalizeRupiah(input) {
  let s = String(input ?? '').trim();
  if (!s) return { raw: '', display: '' };
  s = s.replace(/Rp/gi, '').replace(/\s+/g, '');

  // Standard DB decimal "2975000.00" or "2975000.50"
  if (!s.includes(',') && /^\d+\.\d{1,2}$/.test(s)) {
    const [intP, decP] = s.split('.');
    const intClean = intP.replace(/^0+(?=\d)/, '') || '0';
    const fmtInt = intClean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    if (decP === '00' || decP === '0') {
      return { raw: intClean, display: fmtInt };
    }
    return { raw: `${intClean}.${decP}`, display: `${fmtInt},${decP}` };
  }

  // Indonesian input (dots = thousands, comma = decimal)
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

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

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

// Theme Store (Light / Matte Black Dark + Accent Palette)
Alpine.store('theme', {
  dark: document.documentElement.classList.contains('dark'),
  accent: localStorage.getItem('sim-revit-accent') || 'ios-blue',
  accents: [
    { id: 'ios-blue', label: 'Biru iOS', swatch: '#007AFF' },
    { id: 'neutral', label: 'Monokrom', swatch: '#1c1c1c' },
    { id: 'emerald', label: 'Hijau Emerald', swatch: '#059669' },
    { id: 'violet', label: 'Ungu Violet', swatch: '#7C3AED' },
    { id: 'amber', label: 'Oranye Amber', swatch: '#D97706' },
    { id: 'rose', label: 'Merah Rose', swatch: '#E11D48' },
  ],
  toggle() {
    this.dark = !this.dark;
    document.documentElement.classList.toggle('dark', this.dark);
    localStorage.setItem('sim-revit-theme', this.dark ? 'dark' : 'light');
  },
  setAccent(id) {
    this.accent = id;
    localStorage.setItem('sim-revit-accent', id);
    if (id === 'neutral') {
      document.documentElement.removeAttribute('data-accent');
    } else {
      document.documentElement.setAttribute('data-accent', id);
    }
  },
  currentSwatch() {
    const found = this.accents.find((a) => a.id === this.accent);
    return found ? found.swatch : '#007AFF';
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
      this.html = `<div class="p-4 text-xs text-destructive">Gagal memuat detail: ${escapeHtml(e.message)}</div>`;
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
  openTemplate(title, subtitle, tplId) {
    const el = document.getElementById(tplId);
    if (!el) return;
    this.openHtml(title, subtitle, el.innerHTML);
  },
  close() {
    this.open = false;
    document.body.style.overflow = '';
  },
});

// Global Stacked Preview Modal — Level 2 (z-[70])
Alpine.store('previewModal', {
  open: false,
  title: 'Pratinjau',
  mode: 'html',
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

// Floating UI Tooltip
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

// Factory for Modal Sheet (Desktop Modal / Mobile Draggable Bottom Sheet)
function createModalSheet(initialOpen = false) {
  return {
    open: Boolean(initialOpen),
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
  };
}
Alpine.data('modalSheet', createModalSheet);

// Dedicated BKT Expense CRUD Modal + Nested Preview (Level 1 -> Level 2)
Alpine.data('bktExpenseModal', ({ defaultDate = '', firstCatId = '1', taxPreviewUrl = '/api/tax/preview' } = {}) => ({
  ...createModalSheet(false),
  txnDate: defaultDate,
  description: '',
  payeeId: '',
  firstCatId: String(firstCatId),
  taxPreviewUrl,
  items: [{ item_name: '', qty: '1', unit: 'bh', unit_price_display: '', unit_price_raw: '0', category_id: String(firstCatId), is_asset: false, rpd_item_id: '' }],
  taxLines: [],
  taxError: '',
  taxLoading: false,
  addRow() {
    const lastCat = this.items.length ? this.items[this.items.length - 1].category_id : this.firstCatId;
    this.items.push({ item_name: '', qty: '1', unit: 'bh', unit_price_display: '', unit_price_raw: '0', category_id: lastCat, is_asset: false, rpd_item_id: '' });
  },
  removeRow(i) {
    if (this.items.length > 1) {
      this.items.splice(i, 1);
      this.fetchTaxPreview();
    }
  },
  onPriceInput(it, e) {
    const res = window.normalizeRupiah(e.target.value);
    it.unit_price_display = res.display;
    it.unit_price_raw = res.raw || '0';
    e.target.value = res.display;
    this.fetchTaxPreview();
  },
  onOverrideInput(l, e) {
    const res = window.normalizeRupiah(e.target.value);
    l.override_display = res.display;
    l.override_amount = res.raw;
    e.target.value = res.display;
  },
  parseQty(s) {
    const n = parseFloat(String(s || '0').replace(',', '.'));
    return isNaN(n) ? 0 : n;
  },
  rowTotal(it) {
    const p = parseFloat(it.unit_price_raw || '0') || 0;
    return Math.round(this.parseQty(it.qty) * p * 100) / 100;
  },
  get grandTotal() {
    return Math.round(this.items.reduce((acc, it) => acc + this.rowTotal(it), 0) * 100) / 100;
  },
  fmtRp(v) {
    return 'Rp ' + Number(v || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  },
  async fetchTaxPreview() {
    const total = this.grandTotal;
    const uniqueCats = [...new Set(this.items.map((i) => i.category_id).filter(Boolean))];
    if (total <= 0 || uniqueCats.length !== 1 || !this.txnDate) {
      this.taxLines = [];
      this.taxError = '';
      return;
    }
    this.taxLoading = true;
    this.taxError = '';
    try {
      const qs = new URLSearchParams({
        txn_date: this.txnDate,
        amount: total.toFixed(2),
        category_id: uniqueCats[0],
        payee_id: this.payeeId || '',
      });
      const res = await fetch(`${this.taxPreviewUrl}?${qs.toString()}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const data = await res.json();
      if (data.ok) {
        this.taxLines = data.lines.map((l) => ({ ...l, override_display: '', override_amount: '', override_reason: '' }));
      } else {
        this.taxError = data.error || 'Gagal menghitung pratinjau pajak.';
      }
    } catch (e) {
      this.taxError = 'Gagal terhubung ke layanan hitung pajak.';
    } finally {
      this.taxLoading = false;
    }
  },
  openNestedPreview() {
    const validItems = this.items.filter((i) => i.item_name.trim());
    const rowsHtml = validItems.length
      ? validItems
          .map((it, idx) => `<tr>
              <td class="tabular-nums">${idx + 1}</td>
              <td>${escapeHtml(it.item_name)}</td>
              <td class="num">${escapeHtml(it.qty)} ${escapeHtml(it.unit)}</td>
              <td class="num">${this.fmtRp(parseFloat(it.unit_price_raw || '0'))}</td>
              <td class="num font-medium">${this.fmtRp(this.rowTotal(it))}</td>
            </tr>`)
          .join('')
      : '<tr><td colspan="5" class="text-center py-4 text-muted-foreground">Belum ada barang diisi</td></tr>';

    const taxHtml = this.taxLines.length
      ? this.taxLines
          .map((l) => `<div class="flex justify-between py-1 border-b border-border/60">
              <span>${escapeHtml(l.tax_code)} (${escapeHtml(l.rate)}%) — DPP ${this.fmtRp(l.base_amount)}</span>
              <strong class="tabular-nums">${this.fmtRp(l.override_amount || l.tax_amount)}</strong>
            </div>`)
          .join('')
      : '<p class="text-muted-foreground">Tidak ada potongan pajak.</p>';

    const html = `
      <div class="space-y-4 text-xs">
        <div class="rounded-md border border-border p-3 bg-card grid grid-cols-2 gap-2">
          <div><span class="text-muted-foreground block">Tanggal</span><strong>${escapeHtml(this.txnDate)}</strong></div>
          <div><span class="text-muted-foreground block">Total Transaksi</span><strong class="text-base tabular-nums">${this.fmtRp(this.grandTotal)}</strong></div>
          <div class="col-span-2"><span class="text-muted-foreground block">Uraian</span><strong>${escapeHtml(this.description || '(Belum diisi)')}</strong></div>
        </div>
        <div class="card overflow-hidden">
          <div class="table-scroll max-h-60">
            <table class="data-table">
              <thead><tr><th>#</th><th>Barang</th><th class="text-right">Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th></tr></thead>
              <tbody>${rowsHtml}</tbody>
            </table>
          </div>
        </div>
        <div class="rounded-md border border-border p-3 bg-card space-y-1">
          <p class="font-semibold mb-1">Rincian Pajak Otomatis</p>
          ${taxHtml}
        </div>
      </div>`;

    Alpine.store('previewModal').openHtml('Pratinjau Belanja Tunai (Sebelum Posting)', html);
  },
}));

// Factory for Bulk Select Table
function createBulkTable(ids = []) {
  return {
    allIds: (ids || []).map(String),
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
  };
}
Alpine.data('bulkTable', createBulkTable);

// Dedicated Tax Deposit Form (Bulk select + Deposit Modal)
Alpine.data('taxDepositForm', (ids = []) => ({
  ...createBulkTable(ids),
  depositModal: false,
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

// Indonesian DatePicker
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

// Hydrate server flash toasts cleanly once Alpine is ready
document.addEventListener('alpine:initialized', () => {
  const flashes = Array.isArray(window.__FLASH_TOASTS__) ? window.__FLASH_TOASTS__ : [];
  flashes.forEach((f) => Alpine.store('toast').add(f));
});

window.Alpine = Alpine;
Alpine.start();
