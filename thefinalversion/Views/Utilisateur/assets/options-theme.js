(() => {
    'use strict';
    const root = document.documentElement;
    const key = 'smartstop_display_theme';
    let mode = 'light';
    try { if (localStorage.getItem(key) === 'dark') mode = 'dark'; } catch (_) {}
    function apply(next) {
        mode = next === 'dark' ? 'dark' : 'light';
        root.dataset.ssTheme = mode;
    }
    apply(mode);
    document.addEventListener('DOMContentLoaded', () => {
        const picker = document.getElementById('ss-theme');
        if (!picker) return;
        picker.value = mode;
        picker.addEventListener('change', () => {
            apply(picker.value);
            try { localStorage.setItem(key, mode); } catch (_) {}
        });
        window.addEventListener('storage', event => {
            if (event.key === key) { apply(event.newValue); picker.value = mode; }
        });
    });
})();
