# ARS Access PWA

Instalación por evento, manifest y worker autenticados, worker sin cache ni cola offline. No cambia el contrato de ingreso ni permisos. Los iconos SVG representan el lector; Apple usa el escudo PNG existente. HTTPS obligatorio en móviles (localhost solo en el propio dispositivo).

QA: abrir evento autorizado en Android Chrome e iOS Safari; comprobar instalación, inicio autenticado y ámbito; probar linterna en equipo compatible, suspensión y retorno, denegación de permisos, desconexión antes de verificar y durante confirmación, reintento idempotente, cierre de sesión y revocación. Sin servidor no autorizar ingreso. Comprobar ausencia de datos de entradas en Cache Storage. Probar reinicio de cámara y modo QA. No usar datos reales para pruebas.
