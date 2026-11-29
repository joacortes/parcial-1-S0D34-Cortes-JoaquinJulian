// Tarea 36.3: panel Filtros mobile. JavaScript puro, sin dependencias. No toca logica de negocio.
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var toggle = document.querySelector('.filtros-toggle');
        var panel = document.getElementById('filtros-panel');
        if (!toggle || !panel) return;

        var mq = window.matchMedia('(min-width: 769px)');   // desktop >=769; mobile <=768

        function isOpen() { return panel.classList.contains('filtros-abierto'); }

        function closePanel() {
            panel.classList.remove('filtros-abierto');
            toggle.setAttribute('aria-expanded', 'false');
        }

        function openPanel() {
            panel.classList.add('filtros-abierto');
            toggle.setAttribute('aria-expanded', 'true');
        }

        function togglePanel() { if (isOpen()) { closePanel(); } else { openPanel(); } }

        // al cambiar entre desktop/mobile, restablecer cerrado
        function handleViewport() { closePanel(); }

        toggle.addEventListener('click', togglePanel);

        document.addEventListener('keydown', function (event) {
            if ((event.key === 'Escape' || event.key === 'Esc') && isOpen()) {
                closePanel();
                toggle.focus();
            }
        });

        if (typeof mq.addEventListener === 'function') {
            mq.addEventListener('change', handleViewport);
        } else if (typeof mq.addListener === 'function') {
            mq.addListener(handleViewport);
        }
        window.addEventListener('resize', handleViewport);

        closePanel();   // estado inicial cerrado en mobile
    });
})();
