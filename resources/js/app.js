// Secil Marítima - Main JavaScript Entry Point
import Alpine from 'alpinejs';
import '../css/app.css';

// Alpine.js is bundled with Vite and used by all interactive views
window.Alpine = Alpine;
Alpine.start();

// Initialize any global utilities
document.addEventListener('DOMContentLoaded', () => {
    // Auto-focus first input on pages with forms
    const firstInput = document.querySelector('input:not([type="hidden"]), select, textarea');
    if (firstInput && !firstInput.hasAttribute('autofocus')) {
        // Only auto-focus if not on mobile (to avoid keyboard popup)
        if (window.innerWidth >= 768) {
            firstInput.focus();
        }
    }

    // Add CSRF token to fetch requests globally
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        window.csrfToken = csrfToken.content;
    }
});

// Utility: Format currency AOA
window.formatAOA = function(kwanzas) {
    return new Intl.NumberFormat('pt-AO', {
        style: 'currency',
        currency: 'AOA',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(kwanzas);
};

// Utility: Format date pt-AO
window.formatDatePT = function(date) {
    if (!date) return '-';
    const d = new Date(date);
    return d.toLocaleDateString('pt-AO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
};

// Utility: Format datetime pt-AO
window.formatDateTimePT = function(date) {
    if (!date) return '-';
    const d = new Date(date);
    return d.toLocaleDateString('pt-AO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Flash message auto-hide (also handled in layout)
window.initFlashMessages = function() {
    setTimeout(() => {
        document.querySelectorAll('.flash').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(-10px)';
            setTimeout(() => el.remove(), 300);
        });
    }, 5000);
};

// Confirm dialog helper
window.confirmAction = function(message, callback) {
    if (confirm(message)) {
        callback();
    }
};

// Print helper for boarding passes
window.printBoardingPass = function(passageId) {
    window.open(`/admin/passagens/${passageId}/print`, '_blank');
};

console.log('Secil Marítima - App loaded');