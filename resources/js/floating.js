/**
 * Menempatkan panel melayang (dropdown/kalender) dengan position: fixed di bawah tombolnya,
 * atau di atasnya bila ruang bawah tidak cukup. Fixed agar tidak terpotong wadah overflow
 * (mis. tabel yang bisa digulir). Mengembalikan fungsi pelepas listener.
 */
export function placeFloating(button, panel, onDismiss) {
    const gap = 6;
    const place = () => {
        const rect = button.getBoundingClientRect();
        panel.style.position = 'fixed';
        panel.style.minWidth = `${rect.width}px`;
        const height = panel.offsetHeight;
        const below = window.innerHeight - rect.bottom - gap;
        const top = below < height && rect.top - gap > below ? rect.top - gap - height : rect.bottom + gap;
        const left = Math.min(rect.left, window.innerWidth - panel.offsetWidth - 8);
        panel.style.top = `${Math.max(8, top)}px`;
        panel.style.left = `${Math.max(8, left)}px`;
    };
    const onScroll = (event) => {
        if (!panel.contains(event.target)) {
            onDismiss();
        }
    };
    place();
    window.addEventListener('resize', onDismiss);
    window.addEventListener('scroll', onScroll, true);
    return () => {
        window.removeEventListener('resize', onDismiss);
        window.removeEventListener('scroll', onScroll, true);
    };
}
