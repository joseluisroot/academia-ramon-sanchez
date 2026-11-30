# Candidato de liberación ARS Tickets v1.0.0

Base: feature/ars-tickets-admin-final (811cb46). Estado: candidato, NO release certificado.
QA anterior aportado por usuario: 53 pruebas, 123 aserciones en e515198; ciclo de cinco entradas completo. Repetir sobre candidato.

## Puertas de aceptación
- [ ] PHPUnit, lint PHP/JS, Composer/NPM audit, build.
- [ ] Migraciones y permisos en base aislada; módulo desactivado por defecto.
- [ ] Emisión, impresión y reimpresión; prueba física 4x6 y hoja 12x18 a 100%.
- [ ] Venta directa/asignada, cortesía, liquidación, duplicados, anulación y cierre.
- [ ] Acceso de operador limitado a evento; revocación, CSRF, expiración de sesión.
- [ ] Monitor en dos sesiones; pausa, pérdida de conexión, retorno.
- [ ] PWA Android/iOS sobre HTTPS; manifest, worker, icono, cámara, linterna, wake lock, reintento.
- [ ] Prelanzamiento conserva portada y bloquea módulos ajenos; rutas PWA solo GET y autenticadas.
- [ ] Respaldo y recuperación ensayados; no trasladar datos QA ni claves de pruebas.

## HostGator
Confirmar document root apunta únicamente a public/, PHP web y CLI >=8.2 (preferir 8.3), Composer, MySQL, HTTPS, permisos y espacio. Respaldar código, DB y configuración fuera del directorio público. Mantener academy.launchMode = prelaunch y academy.modules.tickets.enabled = false durante instalación; CI_ENVIRONMENT = production, ARS_TICKETS_QA_MODE = false. Configurar claves nuevas de producción fuera de Git, preservar claves existentes si hay datos cifrados. Construir assets con npm ci y npm run ui:build en equipo de build si hosting no tiene Node. Instalar composer desde lockfile; revisar migraciones antes de aplicar. No ejecutar migrate:refresh. Verificar usuarios/roles mediante procedimiento institucional, sin copiar DB local. Habilitar tickets solo para ensayo autorizado con evento separado, fechas reales, sin datos de menores ni tarjetas reales. Mantener portada de prelanzamiento. Cerrar evento de ensayo tras prueba. Ante fallo desactivar flag, preservar registros, revertir código compatible; nunca destruir ventas o auditoría. Tag final solo después de aceptación.
