// Tarea 36.4: admin sidebar mobile + seccion activa. JavaScript puro, sin dependencias. No toca logica de negocio.
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var admin = document.querySelector('.admin');
        var toggle = document.querySelector('.admin-menu-toggle');
        var sidebar = document.getElementById('sidebar');

        // seccion activa (no cambia enlaces ni permisos)
        var current = (window.location.pathname.split('/').pop() || 'index.php').toLowerCase();
        var links = document.querySelectorAll('.sidebar nav a');
        links.forEach(function (a) {
            var href = (a.getAttribute('href') || '').split('/').pop().toLowerCase();
            var target = href.split('?')[0] || 'index.php';
            if (target === current) { a.setAttribute('aria-current', 'page'); a.classList.add('activo'); }
        });

        if (!admin || !toggle || !sidebar) return;

        var mq = window.matchMedia('(min-width: 901px)');

        function isOpen() { return admin.classList.contains('sidebar-open'); }
        function closeSidebar() { admin.classList.remove('sidebar-open'); toggle.setAttribute('aria-expanded', 'false'); }
        function openSidebar() { admin.classList.add('sidebar-open'); toggle.setAttribute('aria-expanded', 'true'); }
        function toggleSidebar() { if (isOpen()) { closeSidebar(); } else { openSidebar(); } }

        toggle.addEventListener('click', toggleSidebar);
        document.addEventListener('keydown', function (event) {
            if ((event.key === 'Escape' || event.key === 'Esc') && isOpen()) { closeSidebar(); toggle.focus(); }
        });

        if (typeof mq.addEventListener === 'function') { mq.addEventListener('change', closeSidebar); }
        else if (typeof mq.addListener === 'function') { mq.addListener(closeSidebar); }
        window.addEventListener('resize', closeSidebar);

        closeSidebar();
    });
})();
