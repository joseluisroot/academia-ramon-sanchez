# UI-PRO-006 — Responsive shell

Sidebar persistente desde 1024 CSS px; drawer modal inferior a 1024; header compacto hasta 600. Cuenta con rol derivado del usuario autenticado y logout existente. No cambia rutas, permisos ni operaciones, ni el lector PWA. CSS separado, sin compilación adicional. Drawer con Escape, foco, inert, bloqueo de scroll y cambio de orientación. Menú de cuenta como disclosure. Sin migraciones.

QA pendiente en navegador: 1920×1080, 1440×900, 1366×768, 1280×720, 1024×768, 820×1180, 768×1024, 430×932, 390×844, 375×812, 360×800, 320×568. Probar navegación por teclado, Escape, foco restaurado, nombre largo, zoom 200%, orientación, logout, permisos administrador/operador, AJAX, todas las vistas de evento. El QA automatizado de PHP/JS no sustituye estas pruebas.
