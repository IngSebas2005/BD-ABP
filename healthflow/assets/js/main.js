/* ============================================================
   HealthFlow - Main JavaScript
   ============================================================ */

// ---- Toast Notification System ----
const Toast = {
    container: null,

    init() {
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        document.body.appendChild(this.container);
    },

    show(msg, type = 'info', duration = 3500) {
        const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span class="toast-icon">${icons[type] || icons.info}</span>
            <span class="toast-msg">${msg}</span>
        `;
        this.container.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(20px)';
            toast.style.transition = 'all .3s ease';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },

    success(msg) { this.show(msg, 'success'); },
    error(msg)   { this.show(msg, 'error', 5000); },
    warning(msg) { this.show(msg, 'warning'); },
    info(msg)    { this.show(msg, 'info'); }
};

// ---- Modal System ----
const Modal = {
    // Abrir modal por ID
    open(id) {
        const overlay = document.getElementById(id);
        if (!overlay) return;
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
        // Enfocar primer input visible
        setTimeout(() => {
            const input = overlay.querySelector('input:not([type=hidden]), select, textarea');
            if (input) input.focus();
        }, 250);
    },

    // Cerrar modal por ID
    close(id) {
        const overlay = document.getElementById(id);
        if (!overlay) return;
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    },

    // Cerrar al hacer clic en el overlay
    initOverlayClose() {
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', e => {
                if (e.target === overlay) this.close(overlay.id);
            });
        });
    }
};

// ---- AJAX Helper ----
const API = {
    // Petición genérica con fetch
    async request(url, data = null, method = 'POST') {
        const opts = {
            method,
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        };
        if (data) {
            opts.body = new URLSearchParams(data).toString();
        }
        const res  = await fetch(url, opts);
        const json = await res.json();
        return json;
    },

    // GET simplificado
    async get(url, params = {}) {
        const q = new URLSearchParams(params).toString();
        const res  = await fetch(q ? `${url}?${q}` : url);
        return res.json();
    },

    // POST simplificado
    async post(url, data) {
        return this.request(url, data, 'POST');
    }
};

// ---- Búsqueda en tabla ----
function initTableSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    if (!input || !table) return;

    input.addEventListener('input', () => {
        const q = input.value.toLowerCase().trim();
        const rows = table.querySelectorAll('tbody tr');
        let visible = 0;
        rows.forEach(row => {
            const match = row.textContent.toLowerCase().includes(q);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        // Mostrar mensaje vacío si no hay resultados
        const empty = table.querySelector('.no-results');
        if (empty) empty.style.display = visible === 0 ? '' : 'none';
    });
}

// ---- Confirmación antes de eliminar ----
function confirmDelete(mensaje, callback) {
    const overlay = document.getElementById('modal-confirm');
    if (!overlay) { if (confirm(mensaje)) callback(); return; }
    document.getElementById('confirm-msg').textContent = mensaje;
    document.getElementById('confirm-ok').onclick = () => {
        Modal.close('modal-confirm');
        callback();
    };
    Modal.open('modal-confirm');
}

// ---- Formatear fecha (YYYY-MM-DD -> DD/MM/YYYY) ----
function formatDate(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    return `${d}/${m}/${y}`;
}

// ---- Formatear hora (HH:MM:SS -> HH:MM) ----
function formatTime(timeStr) {
    if (!timeStr) return '';
    return timeStr.substring(0, 5);
}

// ---- Reloj en tiempo real ----
function initClock(elementId) {
    const el = document.getElementById(elementId);
    if (!el) return;
    const update = () => {
        el.textContent = new Date().toLocaleTimeString('es-CO', {
            hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    };
    update();
    setInterval(update, 1000);
}

// ---- Sidebar móvil ----
function initMobileSidebar() {
    const toggle  = document.getElementById('menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    });

    overlay?.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    });
}

// ---- Validar formulario ----
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    let valid = true;

    form.querySelectorAll('[required]').forEach(field => {
        const errEl = form.querySelector(`[data-error="${field.name}"]`);
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            if (errEl) errEl.classList.add('show');
            valid = false;
        } else {
            field.classList.remove('is-invalid');
            if (errEl) errEl.classList.remove('show');
        }
    });

    return valid;
}

// ---- Limpiar formulario ----
function resetForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return;
    form.reset();
    form.querySelectorAll('.is-invalid, .is-valid').forEach(el => {
        el.classList.remove('is-invalid', 'is-valid');
    });
    form.querySelectorAll('.form-error').forEach(el => el.classList.remove('show'));
}

// ---- Mostrar/ocultar contraseña ----
function togglePassword(inputId, btnId) {
    const input = document.getElementById(inputId);
    const btn   = document.getElementById(btnId);
    if (!input || !btn) return;
    btn.addEventListener('click', () => {
        const isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        btn.textContent = isPass ? '🙈' : '👁️';
    });
}

// ---- Inicialización global ----
document.addEventListener('DOMContentLoaded', () => {
    Toast.init();
    Modal.initOverlayClose();
    initMobileSidebar();
    initClock('top-clock');

    // Cerrar modales con tecla Escape
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.show').forEach(m => {
                m.classList.remove('show');
                document.body.style.overflow = '';
            });
        }
    });

    // Flash messages desde PHP (data-toast en body)
    const flashMsg  = document.body.dataset.flash;
    const flashType = document.body.dataset.flashType || 'info';
    if (flashMsg) Toast.show(flashMsg, flashType);
});
