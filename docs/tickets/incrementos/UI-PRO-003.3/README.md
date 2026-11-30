# PWA estable

Entrada /tickets/acceso autenticada, manifest/worker/iconos PNG públicos sin datos privados y sujetos al flag. PNG generado por GD, identidad y alcance estables. Worker sin almacenamiento ni interceptación de datos. Verificar manifest sin cookies, worker con Service-Worker-Allowed, iconos 192/512, Chrome Android instalación y apertura, sesión expirada, operador revocado, iOS. Sin migraciones. El fallo original no está confirmado hasta reproducir en dispositivo.

## Identidad gráfica
El icono PNG se genera desde el escudo oficial versionado. Opcionalmente se puede instalar un arte cuadrado PNG en public/assets/img/tickets/ars-access-brand.png; conservar margen para máscara. Manifest mantiene id y start_url; iconos versionados v=3. Chrome decide cuándo actualizar; reinstalar si conserva icono anterior. No modificar datos ni migraciones.
