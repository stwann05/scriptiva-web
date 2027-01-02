/*
 * Alpine.js sudah dibundel dan dijalankan otomatis oleh Livewire
 * (@livewireScripts di layout), jadi JANGAN import Alpine lagi di sini
 * agar tidak terjadi "multiple instances of Alpine".
 *
 * Komponen Alpine kecil yang dipakai ulang didaftarkan lewat event alpine:init.
 */
document.addEventListener('alpine:init', () => {
    // Header yang berubah gaya saat halaman di-scroll
    window.Alpine.data('stickyHeader', () => ({
        scrolled: false,
        open: false,
        init() {
            const onScroll = () => (this.scrolled = window.scrollY > 8);
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        },
    }));

    // Slideshow di bagian atas halaman utama
    window.Alpine.data('heroSlideshow', (count, seconds) => ({
        current: 0,
        playing: false,
        timer: null,
        init() {
            // Hormati pengaturan "kurangi gerakan" di perangkat pengunjung
            if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) this.play();
        },
        destroy() {
            clearInterval(this.timer);
        },
        play() {
            clearInterval(this.timer);
            this.playing = true;
            this.timer = setInterval(() => (this.current = (this.current + 1) % count), seconds * 1000);
        },
        toggle() {
            if (! this.playing) return this.play();
            clearInterval(this.timer);
            this.playing = false;
        },
        show(index) {
            this.current = index;
            if (this.playing) this.play();
        },
    }));
});
