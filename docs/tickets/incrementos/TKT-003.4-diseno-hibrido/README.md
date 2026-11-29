# TKT-003.4 — Propuesta de plantillas gráficas híbridas

Estado: propuesta para evaluación; no activa ni aprobada para impresión oficial.
Base: feature/ars-tickets, 0da9674.

## Objetivo
Preservar la identidad del Diseño 02 (blanco, azul marino, dorado, laureles, marco, iconografía) y superponer únicamente correlativo, código manual y QR vectorial real. Para la gala, los datos fijos de evento y tipo se incorporan al arte aprobado; para otros eventos se mantiene el renderer dinámico existente. No usar la imagen anotada con recuadros de colores como fondo de producción.

## Arte y dimensiones
- Tarjeta 101.6 x 152.4 mm, vertical, sin sangrado; 1200 x 1800 px a 300 dpi o preferiblemente 2400 x 3600 px a 600 dpi, PNG sin pérdidas o SVG vectorial previamente validado con TCPDF. No estirar una imagen de proporción incorrecta.
- Fondo blanco limpio, sin texturas pesadas; borde y texto dentro de zona segura de al menos 5 mm, sujeto a prueba de impresora.
- Hoja 304.8 x 457.2 mm, cuadrícula exacta 3 x 3, sin calles. Impresión al 100%, sin ajuste automático. Conservar PrintLayout.
- Arte final sin números, código de ejemplo, texto ÁREA QR, esquinas de QR ni recuadros de anotación. El QR va negro sobre blanco con zona silenciosa >= 4 módulos de cada lado.
- Ajustar el panel inferior respecto a Diseño 02: el QR ilustrado es demasiado pequeño para el tamaño previsto. Coordenadas iniciales orientativas: separador y=104 mm; bloque izquierdo x=8 mm, ancho=47 mm; correlativo y=110 mm; código manual y=126 mm; reserva QR x=59 mm, y=108 mm, 36 x 36 mm; matriz objetivo 29 mm centrada, ajustar según módulos y zona silenciosa real. Pie en zona segura, ajustar arte antes de aprobar. No son coordenadas finales.

## Arquitectura
1. Plantilla versionada: identificador, versión inmutable, ruta de asset controlada, SHA256, dimensiones, posiciones de campos en mm, estilos, datos fijos de evento/tipo aprobados (nombre, fecha local, hora, lugar, precio, beneficios).
2. Renderer híbrido: colocar arte en cada slot con TCPDF, luego escribir texto y QR con PrintLayout::qrPayload. Reutilizar token/manual existentes, no generar credenciales nuevas. Vista previa siempre marcada MUESTRA NO VÁLIDA, QR no válido y código de muestra.
3. Selección explícita por evento y tipo; verificar coincidencia de datos fijos antes de impresión. No activar por nombre de evento ni usar plantilla de gala para QA. Si se selecciona plantilla y no coincide, rechazar; no fallback silencioso. Mantener renderer actual como opción para otros eventos.
4. Mantener PrintingService, permisos, estados, transacciones y auditoría. En fase de producción, asociar versión inmutable de plantilla y snapshot de datos a primera impresión; reimpresión utiliza credenciales originales y versión aprobada, registrar versión/hash en auditoría. Definir migración específica si se requiere persistencia. No almacenar tokens en manifiesto ni logs.
5. Piloto inicial sin migraciones: prototipo de muestra individual y hoja con datos ficticios; seleccionar arte final y calibrar coordenadas. No afectar impresión oficial hasta aceptación. Después integración explícita y pruebas de regresión.

## QA
Verificar fidelidad visual, ratio y resolución, ausencia de texto de ejemplo, tamaño real, impresión 9 por hoja, legibilidad del código manual de 16 caracteres, QR con zona silenciosa y lectura Android/iPhone, rechazo de muestras, diversidad de QR/correlativos, reimpresión con mismos códigos, rechazo por datos fijos incongruentes, rendimiento para lotes de 100, sin cambios de estado si falla render. Revisar fecha correcta de gala: viernes 18 diciembre 2026, 5 p.m., lugar y precio $10, beneficio un adulto y un alumno, contra registro real antes de aprobar.

## Integración
Rama experimental feature/ars-tickets-pdf-design. No fusionar hasta aprobación gráfica, QA físico y pruebas automatizadas. Esta propuesta no cambia código ni datos.
