// Tarea 36.1: menú hamburguesa móvil. JavaScript puro, sin dependencias.
// <=768px: toggle muestra/oculta nav principal + categorías; hamburguesa -> X; Escape cierra; responsive.
// Las subcategorías siguen siendo acordeones nativos <details>/<summary> (no se tocan).
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var header = document.querySelector('.header');
        var toggle = document.querySelector('.menu-toggle');
        if (!header || !toggle) return;

        var mq = window.matchMedia('(min-width: 769px)');   // escritorio >=769; móvil <=768

        function isOpen() {
            return header.classList.contains('menu-open');
        }

        function openMenu() {
            header.classList.add('menu-open');
            toggle.setAttribute('aria-expanded', 'true');
            toggle.setAttribute('aria-label', 'Cerrar menú');
        }

        function closeMenu() {
            header.classList.remove('menu-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Abrir menú');
        }

        function toggleMenu() {
            if (isOpen()) { closeMenu(); } else { openMenu(); }
        }

        // al cambiar entre escritorio/mobile, restablecer estado (cerrado); en escritorio no hay hamburguesa
        function handleViewport() {
            closeMenu();
        }

        toggle.addEventListener('click', toggleMenu);

        // Escape cierra el menú y devuelve el foco al botón
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' || event.key === 'Esc') {
                if (isOpen()) {
                    closeMenu();
                    toggle.focus();
                }
            }
        });

        // responsive: matchMedia change + window resize
        if (typeof mq.addEventListener === 'function') {
            mq.addEventListener('change', handleViewport);
        } else if (typeof mq.addListener === 'function') {
            mq.addListener(handleViewport);   // compatibilidad
        }
        window.addEventListener('resize', handleViewport);

        // estado inicial
        closeMenu();
    });
})();
