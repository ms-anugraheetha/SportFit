import Alpine from 'alpinejs';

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
            if (this.autoplay) {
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

/** Product photo gallery: swipe on the main photo, thumbnails scroll sideways. */
Alpine.data('gallery', (images) => ({
    images,
    index: 0,
    touchX: null,
    get main() { return this.images[this.index] ?? null; },
    go(i) { if (this.images.length) this.index = (i + this.images.length) % this.images.length; },
    start(e) { this.touchX = e.changedTouches[0].clientX; },
    end(e) {
        if (this.touchX === null || this.images.length < 2) return;
        const delta = e.changedTouches[0].clientX - this.touchX;
        this.touchX = null;
        if (Math.abs(delta) < 40) return;
        const rtl = document.documentElement.dir === 'rtl';
        (delta < 0) === !rtl ? this.go(this.index + 1) : this.go(this.index - 1);
    },
}));

Alpine.start();
