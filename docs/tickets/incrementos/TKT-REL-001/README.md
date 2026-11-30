# TKT-REL-001 — Aceptación operativa ARS Tickets v1.0.0

Fecha: 30 de noviembre de 2026. Entorno: HostGator, academiaramonsanchez.com, HTTPS. Código probado: 4836a73 (corrección PWA). Resultados comunicados por el usuario; no constituyen una auditoría independiente.

## Resultados de aceptación: 24/24
### Aplicación móvil Android (7/7)
- Instalación, icono institucional, modo independiente, selección de eventos, cámara, linterna, pantalla activa.
### Emisión y comercialización (7/7)
- Emisión, PDF individual, PDF 12×18, impresión física, asignación, ventas de prueba, liquidación de prueba.
### Control de acceso (7/7)
- QR, código manual, ingreso parcial, ingreso completo, rechazo duplicado, monitor, pérdida de Internet.
### Supervisión (3/3)
- CSV, conciliación, cierre del evento de ensayo.

QA automatizado aprobado: https://github.com/joseluisroot/academia-ramon-sanchez/actions/runs/46380945160

## Condiciones pendientes de cierre
- Confirmación explícita de respaldo recuperable y Document Root limitado a public/.
- Validación iOS si se utilizará en operación; no incluida en las 24 pruebas Android.
- El arte personalizado ars-access-brand.png se subió por separado según el usuario; no está versionado en Git. Conservar copia en respaldo de despliegue. El escudo oficial versionado funciona como fallback.
- Etiqueta definitiva únicamente después de cerrar condiciones de seguridad y respaldo. No modificar main.
- Mantener modo prelaunch y QA_MODE=false. Crear evento oficial independiente, no reutilizar el ensayo cerrado.
