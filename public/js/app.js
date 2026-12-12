/**
 * EcoLoop - app.js
 * - Barra lateral: off-canvas en móvil (botón de menú + backdrop), colapsable en escritorio
 * - Modales (:target / .open): cerrar con Escape o clic fuera; autoclose del flash (data-autoclose)
 */
document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const btnMenu = document.getElementById('btn-menu');
    const btnCollapse = document.getElementById('btn-collapse');
    const backdrop = document.getElementById('sidebar-backdrop');
    const sidebar = document.getElementById('sidebar');

    // --- Sidebar móvil (off-canvas) ---
    if (btnMenu) {
        btnMenu.addEventListener('click', () => body.classList.toggle('sidebar-open'));
    }
    if (backdrop) {
        backdrop.addEventListener('click', () => body.classList.remove('sidebar-open'));
    }
    // Al elegir una opción del menú en móvil, cerrar el panel
    if (sidebar) {
        sidebar.querySelectorAll('.nav-item').forEach((a) => {
            a.addEventListener('click', () => body.classList.remove('sidebar-open'));
        });
    }

    // --- Sidebar colapsado (escritorio) ---
    if (btnCollapse) {
        btnCollapse.addEventListener('click', () => body.classList.toggle('sidebar-collapsed'));
    }

    // --- Utilidad: quitar el hash (:target) sin recargar ni saltar atrás ---
    const cerrarHash = () => {
        if (window.location.hash) {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }
    };

    // --- Escape: cierra sidebar móvil y modales abiertos ---
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            body.classList.remove('sidebar-open');
            cerrarHash();
            document.querySelectorAll('.modal-overlay.open').forEach((m) => {
                if (!m.hasAttribute('data-autoclose')) { m.classList.remove('open'); }
            });
        }
    });

    // --- Clic fuera del cuadro del modal lo cierra (solo los abiertos por :target) ---
    document.querySelectorAll('.modal-overlay').forEach((ov) => {
        ov.addEventListener('click', (e) => {
            if (e.target === ov && window.location.hash) { cerrarHash(); }
        });
    });

    // --- Mostrar / ocultar contraseña (botón del ojo en el login) ---
    document.querySelectorAll('.toggle-pass').forEach((btn) => {
        btn.addEventListener('click', () => {
            const field = btn.closest('.field');
            const input = field ? field.querySelector('input') : null;
            const icon = btn.querySelector('i');
            if (!input || !icon) return;
            const mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';
            icon.classList.toggle('ph-eye-slash', !mostrar);
            icon.classList.toggle('ph-eye', mostrar);
            btn.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    // --- Modal de confirmación (flash): se cierra solo tras data-autoclose ms ---
    // --- Ojo del login (diseño ecoloop-login): mostrar / ocultar contraseña ---
    document.querySelectorAll('.ojo').forEach((btn) => {
        btn.addEventListener('click', () => {
            const campo = btn.closest('.campo');
            const input = campo ? campo.querySelector('input') : null;
            if (!input) return;
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            btn.setAttribute('aria-pressed', String(!visible));
            btn.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
            const oculto = btn.querySelector('#iconoOculto');
            const visibleIcon = btn.querySelector('#iconoVisible');
            if (oculto && visibleIcon) {
                oculto.style.display = visible ? '' : 'none';
                visibleIcon.style.display = visible ? 'none' : '';
            }
        });
    });

    // --- Buscador del topbar: filtra en vivo las filas de la tabla/lista visible ---
    const buscarGlobal = document.getElementById('buscar-global');
    if (buscarGlobal) {
        buscarGlobal.addEventListener('input', () => {
            const q = buscarGlobal.value.trim().toLowerCase();
            document.querySelectorAll('.table-wrap tbody tr, .list .list-item').forEach((fila) => {
                fila.style.display = (!q || fila.textContent.toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    }

    document.querySelectorAll('.modal-overlay[data-autoclose]').forEach((m) => {
        const ms = parseInt(m.getAttribute('data-autoclose'), 10) || 2000;
        setTimeout(() => {
            m.classList.remove('open');
            cerrarHash();
        }, ms);
    });
});
