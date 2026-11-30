# UI-PRO-007 — Dashboard Experience

Dashboard responsive por ancho disponible, cinco indicadores con datos reales (incluye cancelados), próximo evento DRAFT/OPEN con fecha futura, últimos cinco creados, acceso QR autorizado y horario vigente calculado en UTC. Los horarios mostrados son de El Salvador. No hay nuevas rutas, cambios de permisos, migraciones, ni datos simulados. Sin refresco automático: fotografía al cargar. CSS aislado al dashboard; usa iconos Font Awesome existentes y container queries de navegadores modernos.

QA pendiente: 1920,1440,1366,1280,1024,820,768,430,390,375,360,320 CSS px; con cero eventos, próximos, pasados, cancelados, nombres largos y roles administrador/operador sin autorización. Verificar acceso directo PWA, navegación, enlaces, no overflow global, foco, zoom y orientación. GitHub Actions no sustituye el QA visual.
