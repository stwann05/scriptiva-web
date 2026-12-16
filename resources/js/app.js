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
});
