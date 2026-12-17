import Chart from 'chart.js/auto';

window.Chart = Chart;

window.retailNexaTheme = {
    init() {
        const stored = localStorage.getItem('retailnexa_theme');
        if (stored === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    },
    toggle() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('retailnexa_theme', isDark ? 'dark' : 'light');
        window.dispatchEvent(new CustomEvent('retailnexa-theme-changed', { detail: { dark: isDark } }));
    },
    isDark() {
        return document.documentElement.classList.contains('dark');
    },
};

window.retailNexaTheme.init();
document.addEventListener('livewire:navigated', () => window.retailNexaTheme.init());
