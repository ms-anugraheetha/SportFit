// The build of Alpine that works under the site's Content-Security-Policy (App\Support\ContentSecurityPolicy):
// it never turns text into code. Attributes in the pages can only hold one simple expression, so anything longer
// (functions, window, document, several statements) is a component in this file. Data from the server
// arrives as JSON in a data- attribute, because @js() does not work there.
import Alpine from '@alpinejs/csp';

window.Alpine = Alpine;

/** True on tablets and desktops. Components use it to switch between sheet and inline layouts. */
Alpine.data('viewport', () => ({
    desktop: window.matchMedia('(min-width: 768px)').matches,
    initViewport() {
        const query = window.matchMedia('(min-width: 768px)');
        query.addEventListener('change', (e) => { this.desktop = e.matches; });
    },
}));

/**
 * Contact page: opens the section named in the address (#send-message, #contact-details), also when a link to it
 * is pressed on the page itself. After a refused form, moves to the first field to correct.
 */
Alpine.data('contactSections', () => ({
    init() {
        this.reveal();
        window.addEventListener('hashchange', () => this.reveal());
        // The same link pressed twice does not change the address, so there is no hashchange.
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href*="#"]');
            if (link && link.pathname === window.location.pathname && link.hash === window.location.hash) this.reveal();
        });
        const invalid = this.$root.querySelector('[aria-invalid="true"]');
        if (invalid) invalid.focus();
    },

    reveal() {
        const section = window.location.hash && document.getElementById(window.location.hash.slice(1));
        if (! section || ! section.matches('[data-contact-section]')) return;
        section.open = true;
        section.scrollIntoView();
    },
}));

/**
 * Homepage hero: a carousel of image and video slides.
 * - Videos are muted, inline, load only when their slide is about to show, and pause when hidden.
 * - Reduced motion or data-saver: no autoplay, the poster image is shown instead.
 * - Auto-advance pauses on hover, focus, hidden tab, and with the pause button.
 * - Swipe works in both reading directions.
 */
Alpine.data('heroCarousel', (count, interval = 7000) => ({
    count,
    active: 0,
    paused: false,
    hover: false,
    hidden: false,
    timer: null,
    touchX: null,
    reduceMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    saveData: !!(navigator.connection && navigator.connection.saveData),

    init() {
        document.addEventListener('visibilitychange', () => {
            this.hidden = document.hidden;
            this.sync();
        });
        this.$nextTick(() => this.sync());
    },

    get autoplay() {
        return !this.reduceMotion && !this.paused && !this.hover && !this.hidden;
    },

    get rtl() {
        return document.documentElement.dir === 'rtl';
    },

    go(index) {
        this.active = (index + this.count) % this.count;
        this.sync();
    },
    next() { this.go(this.active + 1); },
    prev() { this.go(this.active - 1); },

    togglePause() {
        this.paused = !this.paused;
        this.sync();
    },

    setHover(value) {
        this.hover = value;
        this.sync();
    },

    swipeStart(event) { this.touchX = event.changedTouches[0].clientX; },
    swipeEnd(event) {
        if (this.touchX === null) return;
        const delta = event.changedTouches[0].clientX - this.touchX;
        this.touchX = null;
        if (Math.abs(delta) < 40) return;
        // Dragging towards the start of the line goes forward in both directions.
        (delta < 0) === !this.rtl ? this.next() : this.prev();
    },

    /** Plays the active video, pauses the others and schedules the next slide. */
    sync() {
        clearTimeout(this.timer);

        const slides = this.$refs.slides ? [...this.$refs.slides.children] : [];
        const small = window.matchMedia('(max-width: 767px)').matches;
        let activeIsVideo = false;

        slides.forEach((slide, i) => {
            const video = slide.querySelector('video');
            if (! video) return;

            if (i !== this.active) {
                video.pause();
                return;
            }

            activeIsVideo = true;
            if (this.reduceMotion || this.saveData) return;

            const wanted = (small && video.dataset.srcMobile) || video.dataset.src;
            if (wanted && video.getAttribute('src') !== wanted) {
                video.setAttribute('src', wanted);
                video.load();
            }
            // Hovering only stops the slideshow from advancing; the video keeps playing until paused.
            if (! this.reduceMotion && ! this.paused && ! this.hidden) {
                video.play().catch(() => { /* the poster stays visible */ });
            } else {
                video.pause();
            }
        });

        if (this.count < 2 || ! this.autoplay) return;

        // Image slides advance on a timer; video slides advance when they finish (or after a cap).
        this.timer = setTimeout(() => this.next(), activeIsVideo ? interval * 3 : interval);
    },

    videoEnded(index) {
        if (index === this.active && this.count > 1 && this.autoplay) this.next();
    },
}));

/** Lower-case, accent-free, Arabic-normalised text for matching what people type ("al-jahra" = "Jahra", "أ" = "ا"). */
const searchKey = (text) => String(text || '').toLowerCase()
    .normalize('NFD').replace(/[\u0300-\u036f\u064b-\u065f\u0640]/g, '')
    .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي')
    .replace(/^(al|el)[\s-]+/, '').replace(/^ال/, '').replace(/[\s\-'’.]+/g, '');

/**
 * Checkout form: the delivery area is a type-to-search box (English or Arabic names; only areas on the
 * list can be chosen, because the delivery fee depends on it) and fields show the site's own inline
 * messages instead of the browser's bubbles. The server checks everything again.
 * The account's "My addresses" form uses it too. At checkout, `saved` holds the customer's saved addresses;
 * `picked` is the one the form currently matches, or null once they type something else.
 */
Alpine.data('checkout', (config, cfg = JSON.parse(config)) => ({
    areas: cfg.areas.map((a) => ({ ...a, keys: [searchKey(a.name), searchKey(a.alt)] })),
    area: cfg.area ? String(cfg.area) : '',
    query: '',
    open: false,
    active: 0,
    subtotal: cfg.subtotal || 0,
    saved: cfg.saved || [],
    picked: null,
    submitting: false,
    errors: cfg.errors || {},
    messages: cfg.messages,

    init() {
        const chosen = this.current;
        if (chosen) this.query = chosen.name; else this.area = '';
        this.matchSaved();
        this.$watch('area', () => this.matchSaved());
    },

    savedFields: ['full_name', 'phone', 'block', 'street', 'building', 'landmark'],
    field(name) { return this.$root.elements[name]; },
    matchSaved() {
        const same = (s) => String(s.area_id || '') === this.area
            && this.savedFields.every((f) => String(s[f] || '') === this.field(f).value.trim());
        const kept = this.saved.find((s) => s.id === this.picked);
        this.picked = (kept && same(kept) ? kept : this.saved.find(same))?.id ?? null;
    },
    fill(values) {
        for (const [name, value] of Object.entries(values)) {
            if (name === 'area_id') continue;
            this.field(name).value = value || '';
            delete this.errors[name];
        }
        const area = this.areas.find((a) => a.id === values.area_id);
        if (area) this.choose(area); else { this.area = ''; this.query = ''; delete this.errors.area_id; }
    },
    pick(id) {
        const { id: _, ...values } = this.saved.find((s) => s.id === id);
        this.fill(values);
        this.picked = id;
        if (! this.area) this.errors.area_id = this.messages.area;   // we no longer deliver there
    },
    newAddress() {
        this.fill({ area_id: null, block: '', street: '', building: '', landmark: '' });
        this.picked = null;
        this.$nextTick(() => this.$refs.area.focus());
    },

    get current() { return this.areas.find((a) => String(a.id) === this.area) || null; },
    get matches() {
        const q = searchKey(this.query);
        if (!q) return [];
        const starts = [], contains = [];
        for (const a of this.areas) {
            if (a.keys.some((k) => k.startsWith(q))) starts.push(a);
            else if (a.keys.some((k) => k.includes(q))) contains.push(a);
        }
        return starts.concat(contains).slice(0, 6);
    },
    get total() {
        const fee = this.current ? this.current.fee : 0;
        return new Intl.NumberFormat('en', { minimumFractionDigits: 3, maximumFractionDigits: 3 }).format((this.subtotal + fee) / 1000) + ' KWD';
    },
    typed() {
        this.open = true;
        this.active = 0;
        if (this.current && this.query !== this.current.name) this.area = '';
        delete this.errors.area_id;
    },
    choose(a) {
        this.area = String(a.id);
        this.query = a.name;
        this.open = false;
        delete this.errors.area_id;
    },
    key(e) {
        const list = this.matches;
        if (e.key === 'ArrowDown') { e.preventDefault(); this.open = true; this.active = Math.min(this.active + 1, list.length - 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); this.active = Math.max(this.active - 1, 0); }
        else if (e.key === 'Enter' && this.open && list[this.active]) { e.preventDefault(); this.choose(list[this.active]); }
        else if (e.key === 'Escape') { this.open = false; }
    },
    leftArea() {
        this.open = false;
        if (this.area || !this.query.trim()) return;
        const q = searchKey(this.query);
        const exact = this.areas.find((a) => a.keys.includes(q)) || (this.matches.length === 1 ? this.matches[0] : null);
        if (exact) this.choose(exact); else this.errors.area_id = this.messages.area;
    },
    clearArea() {
        this.area = '';
        this.query = '';
        this.$nextTick(() => this.$refs.area.focus());
    },

    /** Phone box: digits only, at most 8 (a pasted +965 is dropped, since the box already shows it). */
    phoneDigits(value) {
        let digits = String(value).replace(/\D/g, '');
        if (digits.length > 8 && digits.startsWith('965')) digits = digits.slice(3);
        return digits.slice(0, 8);
    },

    phoneTyped(el) { el.value = this.phoneDigits(el.value); },

    /** Our own message for a field the browser considers invalid; empty when it is fine. */
    check(el) {
        if (!el.name || el.type === 'hidden' || el.type === 'radio' || !el.willValidate) return true;
        const v = el.validity;
        let message = '';
        if (v.valueMissing) message = this.messages.required;
        else if (v.typeMismatch) message = this.messages.email;
        else if (v.patternMismatch) message = this.messages[el.name] || this.messages.format;
        else if (v.tooShort) message = this.messages.short;
        if (message) this.errors[el.name] = message; else delete this.errors[el.name];
        return !message;
    },
    recheck(e) {
        if (this.errors[e.target.name]) this.check(e.target);
        if (this.saved.length) this.matchSaved();
    },
    blurred(e) { if (e.target.value && e.target.name) this.check(e.target); },
    submit(e) {
        if (this.submitting) { e.preventDefault(); return; }
        let first = null;
        for (const el of this.$el.elements) if (!this.check(el)) first ??= el;
        if (!this.area) { this.errors.area_id = this.query.trim() ? this.messages.area : this.messages.required; first ??= this.$refs.area; }
        if (first) {
            e.preventDefault();
            first.focus({ preventScroll: true });
            first.scrollIntoView({ block: 'center', behavior: 'smooth' });
            return;
        }
        this.submitting = true;
    },
}));

/** Product photo gallery: swipe on the main photo, thumbnails scroll sideways. */
Alpine.data('gallery', (images) => ({
    images: JSON.parse(images),
    index: 0,
    touchX: null,
    init() { this.$watch('index', () => this.$nextTick(() => markPhotos(this.$root))); },
    get rtl() { return document.documentElement.dir === 'rtl'; },
    get main() { return this.images[this.index] ?? null; },
    go(i) { if (this.images.length) this.index = (i + this.images.length) % this.images.length; },
    start(e) { this.touchX = e.changedTouches[0].clientX; },
    end(e) {
        if (this.touchX === null || this.images.length < 2) return;
        const delta = e.changedTouches[0].clientX - this.touchX;
        this.touchX = null;
        if (Math.abs(delta) < 40) return;
        (delta < 0) === !this.rtl ? this.go(this.index + 1) : this.go(this.index - 1);
    },
}));

/**
 * Admin product images: preview pictures before upload and flag wrong type, too large, or over the
 * per-product limit. The server checks everything again; this only saves a wasted upload.
 */
Alpine.data('imageUpload', (remaining, maxKb) => ({
    files: [],
    dragover: false,
    types: ['image/jpeg', 'image/png', 'image/webp'],

    get validCount() { return this.files.filter((f) => ! f.error).length; },
    get canSubmit() { return this.files.length > 0 && this.files.every((f) => ! f.error); },

    picked(list) { this.add(Array.from(list)); },
    dropped(event) { this.dragover = false; this.add(Array.from(event.dataTransfer.files)); },

    add(list) {
        list.forEach((file) => {
            const entry = { key: `${file.name}-${file.size}-${Math.random()}`, file, name: file.name, size: this.readable(file.size), url: null, error: null };
            if (! this.types.includes(file.type)) entry.error = 'Not a JPG, PNG or WebP picture.';
            else if (file.size > maxKb * 1024) entry.error = `Larger than ${maxKb / 1024} MB.`;
            else entry.url = URL.createObjectURL(file);
            this.files.push(entry);
        });
        this.checkLimit();
        this.syncInput();
    },

    remove(index) {
        const [gone] = this.files.splice(index, 1);
        if (gone && gone.url) URL.revokeObjectURL(gone.url);
        this.files.forEach((f) => { if (f.error === 'Over the image limit.') f.error = null; });
        this.checkLimit();
        this.syncInput();
    },

    checkLimit() {
        let count = 0;
        this.files.forEach((f) => {
            if (f.error) return;
            count += 1;
            if (count > remaining) f.error = 'Over the image limit.';
        });
    },

    // The real file input must hold exactly the pictures shown.
    syncInput() {
        const transfer = new DataTransfer();
        this.files.forEach((f) => transfer.items.add(f.file));
        this.$refs.input.files = transfer.files;
    },

    readable(bytes) {
        return bytes > 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
    },
}));

/**
 * Admin product images: drag and drop to reorder. The new order is saved at once; the arrow buttons
 * remain for keyboard and touch users.
 */
Alpine.data('imageSorter', (url) => ({
    dragging: null,
    message: '',
    error: false,

    start(event) {
        this.dragging = Number(event.currentTarget.dataset.id);
        event.dataTransfer.effectAllowed = 'move';
    },

    over(event) {
        const target = event.currentTarget;
        const moving = this.$root.querySelector(`[data-id="${this.dragging}"]`);
        if (! moving || target === moving) return;
        const box = target.getBoundingClientRect();
        const after = (event.clientX - box.left) > box.width / 2;
        target.parentNode.insertBefore(moving, after ? target.nextSibling : target);
    },

    drop() { this.save(); },

    end() { this.dragging = null; },

    async save() {
        const ids = Array.from(this.$root.querySelectorAll('[data-id]')).map((li) => Number(li.dataset.id));
        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ ids }),
            });
            const data = await response.json().catch(() => ({}));
            this.error = ! response.ok;
            this.message = data.message || (response.ok ? 'Order saved.' : 'Could not save the order. Reload and try again.');
            if (response.ok) setTimeout(() => window.location.reload(), 600);
        } catch (e) {
            this.error = true;
            this.message = 'Could not save the order. Check your connection and try again.';
        }
    },
}));

/** Product page: the chosen variation and quantity. */
Alpine.data('buyBox', (variants, selected) => ({
    variants: JSON.parse(variants),
    selected,
    qty: 1,
    get current() { return this.variants.find((v) => v.id === this.selected); },
    get max() { return this.current ? Math.min(this.current.stock, 99) : 1; },
    choose(id) { this.selected = id; this.qty = 1; },
    less() { this.qty = Math.max(1, this.qty - 1); },
    more() { this.qty = Math.min(this.max, this.qty + 1); },
}));

/** Shop header: the phone menu and the search box. */
Alpine.data('siteHeader', () => ({
    menu: false,
    search: false,
    init() {
        this.$watch('menu', (open) => {
            document.body.classList.toggle('overflow-hidden', open);
            ['site-header', 'page'].forEach((id) => document.getElementById(id)?.toggleAttribute('inert', open));
            if (open) this.$nextTick(() => this.$refs.closeBtn?.focus());
        });
    },
    closeMenu() {
        this.menu = false;
        this.$nextTick(() => this.$refs.menuBtn?.focus());
    },
    toggleSearch() {
        this.search = ! this.search;
        this.$nextTick(() => { if (this.search) this.$refs.q?.focus(); });
    },
}));

/** The small message at the bottom of the shop pages (components/toast). */
Alpine.data('toast', (message) => ({
    show: false,
    text: message,
    error: false,
    timer: null,
    init() { if (this.text) this.$nextTick(() => this.open(this.text)); },
    open(text, error = false) {
        this.text = text;
        this.error = error;
        this.show = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => { this.show = false; }, error ? 3500 : 1200);
    },
}));

/** A sideways shelf of product cards, with optional tabs that filter it. */
Alpine.data('shelf', () => ({
    atStart: true,
    atEnd: false,
    tab: 'all',
    init() {
        this.update();
        this.$watch('tab', () => {
            this.$refs.row.scrollTo({ left: 0 });
            this.$nextTick(() => this.update());
        });
    },
    update() {
        const row = this.$refs.row;
        if (! row) return;
        const x = Math.abs(row.scrollLeft);
        this.atStart = x < 8;
        this.atEnd = x + row.clientWidth >= row.scrollWidth - 8;
    },
    move(direction) {
        const row = this.$refs.row;
        const side = document.documentElement.dir === 'rtl' ? -1 : 1;
        row.scrollBy({ left: direction * side * row.clientWidth * 0.9, behavior: 'smooth' });
    },
}));

/** Product list filters: dropdowns from tablet up, one bottom sheet on phones. */
Alpine.data('filters', () => ({
    open: null,
    sheet: false,
    desktop: window.matchMedia('(min-width: 768px)').matches,
    init() {
        window.matchMedia('(min-width: 768px)').addEventListener('change', (e) => {
            this.desktop = e.matches;
            if (e.matches) this.sheet = false;
        });
        this.$watch('sheet', (on) => {
            document.body.classList.toggle('overflow-hidden', on && ! this.desktop);
            if (on) this.$nextTick(() => this.$refs.sheetClose.focus());
        });
    },
    closeSheet() {
        this.sheet = false;
        this.$nextTick(() => this.$refs.filterBtn.focus());
    },
}));

/** A dialog opened and closed with the open-modal / close-modal events. Tab stays inside it. */
Alpine.data('modal', (show, focusable) => ({
    show,
    init() {
        this.$watch('show', (value) => {
            document.body.classList.toggle('overflow-y-hidden', value);
            if (value && focusable) setTimeout(() => this.firstFocusable().focus(), 100);
        });
    },
    focusables() {
        const selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])';
        return [...this.$root.querySelectorAll(selector)].filter((el) => ! el.hasAttribute('disabled'));
    },
    firstFocusable() { return this.focusables()[0]; },
    lastFocusable() { return this.focusables().slice(-1)[0]; },
    nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable(); },
    prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable(); },
    nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1); },
    prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1; },
}));

/** "Saved." next to a form button: disappears after a moment. */
Alpine.data('briefly', () => ({
    show: true,
    init() { setTimeout(() => { this.show = false; }, 2500); },
}));

/** Admin: the menu, a drawer on phones. */
Alpine.data('adminMenu', () => ({
    nav: false,
    desktop: window.matchMedia('(min-width: 768px)').matches,
    init() {
        window.matchMedia('(min-width: 768px)').addEventListener('change', (e) => {
            this.desktop = e.matches;
            if (e.matches) this.nav = false;
        });
        this.$watch('nav', (on) => document.body.classList.toggle('overflow-hidden', on && ! this.desktop));
    },
}));

/** Admin: success message that waits while the pointer or keyboard focus is on it. */
Alpine.data('adminToast', (duration) => ({
    show: false,
    paused: false,
    left: duration,
    since: 0,
    timer: null,
    init() { this.$nextTick(() => { this.show = true; this.run(); }); },
    run() {
        this.paused = false;
        this.since = Date.now();
        clearTimeout(this.timer);
        this.timer = setTimeout(() => { this.show = false; }, this.left);
    },
    pause() {
        if (this.paused) return;
        this.paused = true;
        clearTimeout(this.timer);
        this.left = Math.max(1500, this.left - (Date.now() - this.since));
    },
}));

/** Admin: the "more" menu of a table row, kept inside the window. */
Alpine.data('rowActions', () => ({
    open: false,
    top: 0,
    left: 0,
    toggle(event) {
        if (this.open) { this.open = false; return; }
        const button = event.currentTarget.getBoundingClientRect();
        this.left = Math.max(8, Math.min(button.right - 192, window.innerWidth - 200));
        this.top = button.bottom + 4;
        this.open = true;
        this.$nextTick(() => {
            const menu = this.$refs.menu;
            if (button.bottom + menu.offsetHeight + 8 > window.innerHeight) this.top = Math.max(8, button.top - menu.offsetHeight - 4);
            menu.querySelector('a, button')?.focus();
        });
    },
}));

/** Admin dashboard: reads the values of a line chart with the pointer or the arrow keys. */
Alpine.data('lineChart', (points) => ({
    i: null,
    pts: JSON.parse(points),
    move(event) {
        const plot = this.$refs.plot.getBoundingClientRect();
        if (! plot.width) return;
        const last = this.pts.length - 1;
        this.i = Math.max(0, Math.min(last, Math.round((event.clientX - plot.left) / plot.width * last)));
    },
    key(event) {
        const last = this.pts.length - 1;
        if (event.key === 'ArrowRight') this.i = this.i === null ? 0 : Math.min(last, this.i + 1);
        else if (event.key === 'ArrowLeft') this.i = this.i === null ? last : Math.max(0, this.i - 1);
        else if (event.key === 'Escape') this.i = null;
        else return;
        event.preventDefault();
    },
    tipStyle() {
        const x = this.pts[this.i].x;
        return x < 50 ? `top:4px;left:calc(${x}% + 14px)` : `top:4px;right:calc(${100 - x}% + 14px)`;
    },
    say() {
        if (this.i === null) return '';
        const point = this.pts[this.i];
        return `${point.label}. ${point.rows.map((r) => `${r.name} ${r.text}`).join('. ')}`;
    },
}));

/** Admin product list: ticked products and what to do with them. The tick boxes sit outside the form. */
const tickBoxes = (ticked = '') => document.querySelectorAll(`input[form=bulk-form][name='ids[]']${ticked}`);
Alpine.data('bulkActions', () => ({
    count: 0,
    sync() { this.count = tickBoxes(':checked').length; },
    submit(event) {
        const deleting = this.$refs.action.value === 'delete';
        if (! this.count || (deleting && ! window.confirm('Delete the ticked products? You can restore them later.'))) event.preventDefault();
    },
}));
Alpine.data('tickAll', () => ({
    toggle(on) {
        tickBoxes().forEach((box) => { box.checked = on; });
        window.dispatchEvent(new Event('change'));   // updates the count above the table
    },
}));

/** Admin product form: optional details, up to 30 rows. */
Alpine.data('specRows', (rows) => ({
    rows: JSON.parse(rows),
    add() { if (this.rows.length < 30) this.rows.push({ name: '', name_ar: '', value: '', value_ar: '' }); },
}));

/** Admin product form: "Add another variation" copies the blueprint. */
Alpine.data('newVariants', (next) => ({
    next,
    add() { this.$refs.rows.insertAdjacentHTML('beforeend', this.$refs.tpl.innerHTML.replaceAll('__INDEX__', this.next++)); },
    remove(button) { button.closest('[data-variant-row]').remove(); },
}));

/** Admin product images: "Replace picture" uploads as soon as a suitable file is chosen. */
Alpine.data('imageReplace', (maxKb) => ({
    replace(input) {
        const file = input.files[0];
        if (! file) return;
        const problem = ! ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ? 'Choose a JPG, PNG or WebP picture.'
            : file.size > maxKb * 1024 ? `That picture is larger than ${maxKb / 1024} MB.` : null;
        if (problem) {
            window.alert(problem);
            input.value = '';
            return;
        }
        input.form.submit();
    },
}));

/** Admin import: follows the progress of a running import. */
Alpine.data('reloadSoon', () => ({
    init() { setTimeout(() => window.location.reload(), 3000); },
}));

/** Forms with `data-confirm="Question?"` ask first. */
document.addEventListener('submit', (event) => {
    const question = event.target.dataset.confirm;
    if (question && ! window.confirm(question)) event.preventDefault();
}, true);

/** The invoice's print button. */
document.addEventListener('click', (event) => {
    if (event.target.closest?.('[data-print]')) window.print();
});

/**
 * Add to cart without reloading the page. Any form with `data-cart-add` posts in the background, then the
 * cart badges ([data-cart-count]) update and a short pop-up confirms. The server applies the same checks as
 * a normal post. If the request cannot be made (offline, old browser) the form is submitted the normal way.
 */
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-cart-add') || !window.fetch) return;
    event.preventDefault();
    if (form.dataset.busy) return; // ignore double taps while a request is running
    form.dataset.busy = '1';
    const buttons = [...form.querySelectorAll('button[type=submit]'), ...(form.id ? document.querySelectorAll(`button[form="${form.id}"]`) : [])];
    buttons.forEach((b) => b.setAttribute('aria-busy', 'true'));

    const toast = (message, error = false) => window.dispatchEvent(new CustomEvent('toast', { detail: { message, error } }));
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (response.status === 419) { form.submit(); return; } // session expired: a normal post refreshes it
        const data = await response.json().catch(() => ({}));
        if (typeof data.count === 'number') {
            document.querySelectorAll('[data-cart-count]').forEach((badge) => {
                badge.textContent = data.count;
                badge.classList.toggle('hidden', data.count < 1);
            });
        }
        toast(data.message || '', !response.ok);
    } catch (e) {
        form.submit();
    } finally {
        delete form.dataset.busy;
        buttons.forEach((b) => b.removeAttribute('aria-busy'));
    }
});

/**
 * Wishlist hearts without reloading. Forms with `data-wishlist-toggle` post in the background; every heart for
 * that product on the page and the wishlist badges ([data-wishlist-count]) update, and the bottom pop-up confirms.
 * On the wishlist page a removed product leaves the list. If the request fails the form is submitted normally.
 */
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-wishlist-toggle') || !window.fetch) return;
    event.preventDefault();
    if (form.dataset.busy) return;
    form.dataset.busy = '1';
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (!response.ok) { form.submit(); return; }
        const data = await response.json();
        document.querySelectorAll('form[data-wishlist-toggle]').forEach((f) => {
            if (f.action !== form.action) return;
            const button = f.querySelector('button');
            button.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
            if (f.dataset.labelOn) button.setAttribute('aria-label', data.saved ? f.dataset.labelOn : f.dataset.labelOff);
            button.classList.toggle('text-brand', data.saved);
            if (f.dataset.labelOn) button.classList.toggle('text-gray-500', !data.saved);
            f.querySelectorAll('svg').forEach((svg) => svg.setAttribute('fill', data.saved ? 'currentColor' : 'none'));
            const text = f.querySelector('[data-wishlist-text]');
            if (text) text.textContent = data.saved ? f.dataset.textOn : f.dataset.textOff;
            const list = f.closest('[data-wishlist-list]');
            if (list && !data.saved) f.closest('article')?.remove();
        });
        document.querySelectorAll('[data-wishlist-count]').forEach((badge) => {
            badge.textContent = data.count;
            badge.classList.toggle('hidden', data.count < 1);
        });
        if (data.count < 1 && document.querySelector('[data-wishlist-list]')) { window.location.reload(); return; }
        window.dispatchEvent(new CustomEvent('toast', { detail: { message: data.message } }));
    } catch (e) {
        form.submit();
    } finally {
        delete form.dataset.busy;
    }
});

/** Support button: a modal <dialog> with two tabs. The page behind it does not scroll while it is open. */
Alpine.data('supportPanel', (tab) => ({
    tab,
    open: false,
    show() {
        this.open = true;
        this.$refs.panel.showModal();
        document.body.classList.add('overflow-hidden');
    },
    closed() {
        this.open = false;
        document.body.classList.remove('overflow-hidden');
    },

    /** Arrow keys, Home and End move between the tabs. */
    arrows(event) {
        const tabs = [...event.currentTarget.querySelectorAll('[role=tab]')];
        const rtl = document.documentElement.dir === 'rtl';
        const step = { ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1 }[event.key];
        const now = tabs.findIndex((el) => el.dataset.tab === this.tab);
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : step && (now + step + tabs.length) % tabs.length;
        if (next === undefined) return;
        event.preventDefault();
        this.tab = tabs[next].dataset.tab;
        tabs[next].focus();
    },
}));

/**
 * Loading placeholders ("skeletons"). They appear only after a short wait, so quick pages never flicker.
 */
const SKELETON_WAIT = 150;

/** Product photos: pulse behind each photo that is still downloading. The box needs `data-photo`. */
const markPhotos = (root = document) => {
    root.querySelectorAll('[data-photo] img').forEach((img) => img.closest('[data-photo]').classList.toggle('photo-loading', !img.complete));
};
['load', 'error'].forEach((type) => document.addEventListener(type, (event) => {
    if (event.target instanceof HTMLImageElement) event.target.closest('[data-photo]')?.classList.remove('photo-loading');
}, true));

/** "Show more" on the product list: adds the next page of cards, with placeholder cards while it waits. */
Alpine.data('showMore', (next, shown) => ({
    next: next || null,
    shown,
    loading: false,
    failed: false,
    async more() {
        if (this.loading || ! this.next) return;
        this.loading = true;
        this.failed = false;
        const grid = document.getElementById('product-grid');
        const timer = setTimeout(() => {
            const cards = document.getElementById('skeleton-cards');
            if (cards) grid.append(cards.content.cloneNode(true));
        }, SKELETON_WAIT);
        try {
            const response = await fetch(this.next, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } });
            if (! response.ok) throw new Error('bad response');
            const data = await response.json();
            grid.insertAdjacentHTML('beforeend', data.html);
            this.next = data.next;
            this.shown = data.shown;
        } catch (e) {
            this.failed = true;
        }
        clearTimeout(timer);
        grid.querySelectorAll('[data-skeleton-card]').forEach((card) => card.remove());
        markPhotos(grid);
        this.loading = false;
    },
}));

/**
 * Moving to the homepage, the shop or a product page: a page-shaped placeholder covers the content below
 * the header until the browser shows the new page. The shapes are templates in partials/page-skeletons.
 */
const pageSkeleton = {
    timer: null,
    el: null,
    header: null,

    /** Which placeholder fits this address, or null for every other page. */
    kind(url) {
        const path = url.pathname.replace(/\/+$/, '');
        if (/^\/(en|ar)$/.test(path)) return 'home';
        if (/^\/(en|ar)\/products$/.test(path)) return 'list';
        if (/^\/(en|ar)\/products\/[^/]+$/.test(path)) return 'product';
        return null;
    },

    start(url) {
        this.stop();
        const template = url.origin === window.location.origin && document.getElementById(`skeleton-${this.kind(url)}`);
        if (template) this.timer = setTimeout(() => this.show(template), SKELETON_WAIT);
    },

    show(template) {
        window.dispatchEvent(new CustomEvent('page-loading'));   // closes the phone menu and search box
        // The header scrolls away with the page: bring it back, as it will be on the next page.
        const header = this.header = document.getElementById('site-header');
        const top = header ? header.offsetHeight : 0;
        if (header) {
            header.parentElement.style.minHeight = `${top}px`;   // keeps the scroll position if the visit is stopped
            Object.assign(header.style, { position: 'fixed', left: 0, right: 0 });
        }
        const tabs = document.querySelector('[data-tab-bar]');
        this.el = document.createElement('div');
        this.el.dataset.pageSkeleton = '';
        // Between the header and the tab bar, above purchase bars and the support button (z-index 40).
        Object.assign(this.el.style, {
            position: 'fixed', left: 0, right: 0, top: `${top}px`, bottom: `${tabs ? tabs.offsetHeight : 0}px`,
            zIndex: 45, overflow: 'hidden', background: '#fff',
        });
        this.el.append(template.content.cloneNode(true));
        document.body.append(this.el);
        // If the visit is stopped or fails, the page underneath comes back.
        this.timer = setTimeout(() => this.stop(), 15000);
    },

    stop() {
        clearTimeout(this.timer);
        this.el?.remove();
        this.el = null;
        if (this.header) {
            this.header.parentElement.style.minHeight = '';
            Object.assign(this.header.style, { position: '', left: '', right: '' });
            this.header = null;
        }
    },
};

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest?.('a[href]');
    if (! link || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
    const url = new URL(link.href, window.location.href);
    const samePage = url.pathname === window.location.pathname && url.search === window.location.search;
    if (samePage && url.hash) return;   // a jump within this page, such as "Reviews"
    pageSkeleton.start(url);
});

// Filters, sorting and search are GET forms.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || event.target.method !== 'get') return;
    pageSkeleton.start(new URL(event.target.action, window.location.href));
});

document.addEventListener('keydown', (event) => { if (event.key === 'Escape') pageSkeleton.stop(); });
window.addEventListener('pageshow', () => pageSkeleton.stop());   // also when coming back with the Back button

Alpine.start();
markPhotos();
