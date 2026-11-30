# UI-PRO-011 — Design System & Final QA

Base: a19e6d8. Consolidación sin migraciones. Componente de retorno compartido por lector y pantallas administrativas; conserva ars-exit. Ajustes de nombres largos, altura dinámica, filtros y controles compactos. Política de paginación extraída y pruebas unitarias de tamaños/límites. No equivale a prueba MySQL ni navegador.

## Sistema visual

Azul institucional #071b49, acción #124b9a, superficie #fff, fondo #f8fafc, borde #e2e8f0. Controles principales mínimo 44px, campos móviles 16px, radios 8–14px. Sidebar persistente desde 1024 CSS px; drawer por debajo. Tablas operativas con scroll local, tarjetas móviles de eventos. Notificaciones independientes y confirmaciones SweetAlert2. No modificar reglas de negocio por diseño.

## Puertas de aceptación pendientes

- CI verde en commit exacto y rama release.
- QA visual real 1920×1080,1440×900,1366×768,1280×720,1024×768,820×1180,768×1024,430×932,390×844,375×812,360×800,320×568; orientación, zoom 200%, teclado, foco, nombres largos, sin overflow global.
- Administrador/operador: navegación, cierre de sesión y restricciones; dashboard vacío y poblado, evento CRUD y estados, tipos de entradas y plantillas.
- Emisión, PDF individual/pliego, impresión y reimpresión, asignación/devolución, venta/cortesía/liquidación, inventario 0/1/10/11/100/101 filas y filtros/páginas, conciliación.
- ARS Access Android: instalación, cámara, linterna, wake lock, verificación manual/QR, ingreso parcial/completo, duplicado, pérdida de conexión y recuperación; monitor y CSV; cierre de evento de prueba.
- Confirmaciones, errores, carga, recuperación incierta, AJAX y actualización de CSRF. Usar exclusivamente datos de prueba fuera de operación oficial.
- Documentar resultados por dispositivo y versión de navegador; iOS si se utilizará.
- Preparar rama release, respaldo y rollback antes de cualquier despliegue. No desplegar ni mover v1.0.0 sin aceptación.

Estado: implementación publicada; QA de navegador y liberación pendientes. No afirmar aprobación por matriz sin evidencia.
