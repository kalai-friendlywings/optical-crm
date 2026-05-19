// ===== OptiCRM Main JS =====

// Sidebar Toggle
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar   = document.getElementById('sidebar');
    const main      = document.getElementById('mainContent');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('show');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
            }
        });
    }

    // Auto-dismiss alerts after 4s
    document.querySelectorAll('.alert-auto').forEach(el => {
        setTimeout(() => {
            el.classList.add('fade');
            setTimeout(() => el.remove(), 300);
        }, 4000);
    });

    // Live search filter for tables
    const searchInputs = document.querySelectorAll('[data-table-search]');
    searchInputs.forEach(input => {
        input.addEventListener('input', () => {
            const table  = document.getElementById(input.dataset.tableSearch);
            const filter = input.value.toLowerCase();
            if (!table) return;
            table.querySelectorAll('tbody tr').forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    });
});

// Confirm delete
function confirmDelete(url, name) {
    if (confirm('Delete "' + name + '"? This cannot be undone.')) {
        window.location.href = url;
    }
}

// Format currency
function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toLocaleString('en-IN', {minimumFractionDigits: 2});
}

// ===== DARK MODE THEME SWITCHING =====
function initTheme() {
    const pageTheme = document.body.dataset.theme || 'light';
    const savedTheme = localStorage.getItem('opticrm-theme') || pageTheme;
    applyTheme(savedTheme);
    initAppearanceSettings();
    setupThemeControls();
}

function setupThemeControls() {
    const themeRadios = document.querySelectorAll('input[name="theme"]');
    themeRadios.forEach(radio => {
        radio.checked = radio.value === localStorage.getItem('opticrm-theme') || radio.value === document.body.dataset.theme;
        radio.addEventListener('change', (e) => {
            const selectedTheme = e.target.value;
            localStorage.setItem('opticrm-theme', selectedTheme);
            applyTheme(selectedTheme);
        });
    });
}

function initAppearanceSettings() {
    const savedFont = localStorage.getItem('opticrm-font-size') || 'medium';
    const savedCompact = localStorage.getItem('opticrm-compact-view');
    const savedAnimations = localStorage.getItem('opticrm-animations');

    applyFontSize(savedFont);
    applyCompactView(savedCompact !== 'false');
    applyAnimations(savedAnimations !== 'false');

    document.querySelectorAll('input[name="font_size"]').forEach(radio => {
        radio.checked = radio.value === savedFont;
        radio.addEventListener('change', (e) => {
            applyFontSize(e.target.value);
        });
    });

    const compactToggle = document.getElementById('compact_view');
    if (compactToggle) {
        compactToggle.checked = savedCompact !== 'false';
        compactToggle.addEventListener('change', (e) => {
            applyCompactView(e.target.checked);
        });
    }

    const animationsToggle = document.getElementById('show_animations');
    if (animationsToggle) {
        animationsToggle.checked = savedAnimations !== 'false';
        animationsToggle.addEventListener('change', (e) => {
            applyAnimations(e.target.checked);
        });
    }
}

function applyTheme(theme) {
    if (theme === 'dark') {
        document.body.classList.add('dark-mode');
        localStorage.setItem('opticrm-theme', 'dark');
    } else if (theme === 'auto') {
        localStorage.setItem('opticrm-theme', 'auto');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.body.classList.toggle('dark-mode', prefersDark);
        watchSystemTheme();
    } else {
        document.body.classList.remove('dark-mode');
        localStorage.setItem('opticrm-theme', 'light');
    }
}

function watchSystemTheme() {
    const matcher = window.matchMedia('(prefers-color-scheme: dark)');
    matcher.addEventListener('change', () => {
        if (localStorage.getItem('opticrm-theme') === 'auto') {
            document.body.classList.toggle('dark-mode', matcher.matches);
        }
    });
}

function applyFontSize(size) {
    document.body.classList.remove('font-small', 'font-medium', 'font-large');
    document.body.classList.add('font-' + size);
    localStorage.setItem('opticrm-font-size', size);
}

function applyCompactView(enabled) {
    document.body.classList.toggle('compact-view', enabled);
    localStorage.setItem('opticrm-compact-view', enabled.toString());
}

function applyAnimations(enabled) {
    document.body.classList.toggle('no-animations', !enabled);
    localStorage.setItem('opticrm-animations', enabled.toString());
}

// Initialize theme on page load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTheme);
} else {
    initTheme();
}
