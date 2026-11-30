# UI-PRO-009 — Forms & Tables Experience

Controles compartidos en tickets-controls.css, campos y botones táctiles de 44px, inputs de 16px en móvil, estados de foco y deshabilitado, confirmaciones checkbox y acciones destructivas diferenciadas. Tablas con región navegable por teclado, badges solo en columnas de estado/transición (evita transformar texto libre), paginación oculta cuando no es necesaria y paginación del inventario con el mismo diseño. Conserva filtros, AJAX, CSRF, impresión, tipos de entrada y paginación servidor. Tablas operativas anchas mantienen scroll local; listado móvil de eventos conserva tarjetas. Sin migraciones ni cambios de permisos.

QA pendiente en navegador: 320–1920 CSS px, teclado, foco, zoom 200%, fechas, números, checkbox, acciones deshabilitadas, modales, tablas con cero/una/múltiples páginas, filtros, inventario servidor, impresión, refresco AJAX y flujos de emisión/ventas/acceso/cierre en datos de ensayo. No se modifica el lector QR standalone.
