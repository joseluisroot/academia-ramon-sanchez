# Roadmap
| Incremento | Alcance | Salida |
|---|---|---|
| TKT-000 | Documentación | Revisión técnica y decisiones trazadas |
| TKT-001 | Flag, filtros, permisos, navegación | Prelaunch aislado probado |
| TKT-002 | Eventos y tipos | Capacidad y vigencia |
| TKT-003 | Emisión QR y PDF | Lotes únicos y custodia |
| TKT-004 | Distribución y ventas | Activación y conciliación |
| TKT-005 | Control acceso | Concurrencia e idempotencia probadas |
| TKT-006 | Reportes e incidencias | Monitor y conciliación |
| TKT-007 | Beneficios | Opcional, consumos independientes |
| TKT-008 | QA y despliegue | Ensayo, respaldo y autorización |
TKT-007 no bloquea MVP salvo decisión de Junta. QA continuo, no solo al final. No mezclar ramas de incrementos deportivos ni fotos. PR revisado hacia rama de despliegue, sin merge directo a main.

Impresión confirmada: tarjeta vertical 4×6 pulgadas, pliego láser 12×18 pulgadas, 9 posiciones sin sangrado; diseño elegante de fondo blanco. Ver impresion.md. TKT-003 implementará plantilla y generación.

Prioridad revisada: TKT-003.2.1 gráfico pospuesto por decisión del usuario. Completar TKT-003.3, distribución, venta y validación con plantilla funcional; no aprobar producción hasta pruebas físicas y QA. 

TKT-004 primer bloque comercial: distribución, venta, cortesía, devolución de no vendidos, liquidación y consulta visual; QA pendiente. TKT-005 incluirá consumo parcial autorizado por usuario, verificación separada de confirmación, escáner y código manual. TKT-003.3.1 QA visual pendiente; gráfico pospuesto.

TKT-005 publicado para QA: control de acceso, consumos parciales, permisos por evento, puntos, auditoría y dashboard. Cámara nativa y adaptador jsQR; verificar dependencia local y teléfonos antes de producción.

TKT-005: lector alternativo jsQR incluido localmente; no requiere instalación npm. QA Android/iOS pendiente.

TKT-006/007: dashboard, navegación, CSV e impresión del informe, conciliación, incidencias, anulaciones y cierre controlado publicados para QA. XLSX nativo, reemplazos, reversión financiera de liquidaciones y cancelación masiva de eventos abiertos pendientes.
