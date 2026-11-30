# Simulación temporal QA
Solo en development/testing, explícitamente habilitada y para un evento y una BD aislada. Usar una base aislada de pruebas con cualquier nombre, incluido academia_ramon_sanchez. El nombre activo debe coincidir exactamente con ARS_TICKETS_QA_DATABASE; esto no demuestra aislamiento por sí solo. Usar datos ficticios y mantener la base fuera de producción. Configurar .env privado:
```ini
CI_ENVIRONMENT = development
database.default.database = academia_qa
ARS_TICKETS_QA_MODE = true
ARS_TICKETS_QA_DATABASE = academia_qa
ARS_TICKETS_QA_EVENT_ID = 6
ARS_TICKETS_QA_DATETIME = "2026-12-18 17:30:00"
```
ID 6 solo ejemplo de evento (no tipo de tarjeta). Usar ID real de prueba. Fecha local El Salvador, convertida a UTC. El evento debe estar OPEN y la tarjeta SOLD. Confirmación consume beneficios y registra asistencia en BD de QA; no se permite usar BD real ni trasladar datos de QA a producción. Registro y auditoría conservan hora real UTC, respuesta y auditoría incluyen fecha simulada. Repeticiones se vinculan a fecha/modo; no reutilizar solicitud tras cambiar configuración. Desactivar con ARS_TICKETS_QA_MODE=false al finalizar. No migraciones. Ejecutar php vendor/bin/phpunit tests/Tickets. QA manual: verificar antes/dentro/después de ventana; verificar y confirmar; ingreso parcial, duplicado, inválido; desactivar y confirmar regreso a reloj real. No se ha ejecutado WAMP desde GitHub.
