<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071b49"><title>ARS Access</title>
<link rel="manifest" href="<?= esc(site_url('tickets/acceso/manifest'),'attr') ?>">
<link rel="apple-touch-icon" href="<?= esc(site_url('tickets/acceso/icon/192').'?v=3','attr') ?>">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="default">
<?php foreach(['assets/css/tailwind.css','assets/vendor/fontawesome/css/fontawesome.min.css','assets/vendor/fontawesome/css/solid.min.css','assets/vendor/sweetalert2/sweetalert2.min.css','assets/css/ars-notifications.css'] as $asset): if(is_file(FCPATH.$asset)): ?><link rel="stylesheet" href="<?= esc(base_url($asset).($asset==='assets/css/ars-notifications.css'?'?v=2':''),'attr') ?>"><?php endif; endforeach ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets.css?v=2'),'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-scanner.css'),'attr') ?>">
</head><body class="tickets-page ars-scanner">
<header class="ars-header flex items-center gap-3"><img src="<?= esc(base_url('assets/img/brand/escudo-oficial.svg'),'attr') ?>" width="42" height="42" alt=""><div><strong>ARS Access</strong><small><?= esc($event['name']) ?></small></div><a href="<?= esc(site_url('tickets/acceso'),'attr') ?>" id="ars-exit" class="ars-back-link ars-back-link-inverse"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg><span>Salir</span></a></header>
<main class="ars-main" data-worker="<?= esc(site_url('tickets/acceso/worker'),'attr') ?>" data-worker-scope="<?= esc((rtrim(site_url('tickets'),'/').'/'),'attr') ?>">
<section class="ars-device-tools" aria-label="Herramientas del dispositivo">
<button type="button" id="ars-install">Instalar aplicación</button>
<button type="button" id="ars-wake" hidden aria-pressed="false">Mantener pantalla activa</button>
<button type="button" id="ars-torch" hidden aria-pressed="false">Linterna</button>
<p id="ars-device-status" role="status"></p>
</section>
<script defer src="<?= esc(base_url('assets/js/tickets-pwa.js?v=2'),'attr') ?>"></script>
<?php if(!empty($qa)): ?><div role="status" class="ars-qa-banner"><strong>Modo QA — NO autoriza ingresos reales</strong><br>Fecha simulada: <?= esc(str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($qa))) ?> · El Salvador<br>Base de pruebas: confirmar consume beneficios de prueba.</div><?php endif ?>

<?php if(!$active): ?><p role="alert" class="tickets-feedback is-error">No hay puestos de acceso activos. Contacta al administrador.</p>
<?php elseif($event['status']!=='OPEN'): ?><p role="alert" class="tickets-feedback is-error">El evento no está abierto para ingreso.</p>
<?php else: ?>
<div class="ars-reader-meta"><span id="ars-network" role="status">Conectividad sin verificar</span><span id="ars-session-count" aria-live="polite">0 personas · sesión</span><button type="button" id="ars-sound" aria-label="Activar sonido" aria-pressed="false"><i class="fa-solid fa-volume-xmark" aria-hidden="true"></i></button></div><form id="ars-access" class="tickets-form ars-form" method="post" action="<?= esc(site_url('tickets/eventos/'.$event['id'].'/acceso'),'attr') ?>" data-csrf="<?= esc(csrf_token(),'attr') ?>" data-quick="true">
<?= csrf_field() ?>
<label>Puesto de acceso<select name="point"><?php foreach($active as $point): ?><option value="<?= esc((string)$point['id'],'attr') ?>"><?= esc($point['name']) ?></option><?php endforeach ?></select></label>
<div id="ars-scan-panel"><div class="ars-camera-frame"><video id="ars-video" playsinline muted hidden aria-label="Vista de cámara"></video><div class="ars-camera-guide" aria-hidden="true"></div><div id="ars-camera-placeholder"><i class="fa-solid fa-qrcode" aria-hidden="true"></i><span>Lector QR</span></div></div><button type="button" id="ars-camera"><i class="fa-solid fa-camera" aria-hidden="true"></i> Activar cámara QR</button>
<button type="button" id="ars-stop" class="ars-secondary" hidden>Detener cámara</button>
<p id="ars-camera-message" role="status"></p>
<details class="ars-manual"><summary class="ars-manual-trigger"><span><i class="fa-solid fa-keyboard" aria-hidden="true"></i> Código manual</span><svg class="ars-manual-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary><label>Código de tarjeta<input name="code" maxlength="200" autocomplete="off" autocapitalize="off" spellcheck="false"></label><button type="submit" id="ars-verify" class="ars-secondary">Verificar código</button></details>
</div><div id="ars-result" tabindex="-1" class="tickets-feedback" role="status" aria-live="polite" hidden></div>
<div id="ars-benefits" hidden><p id="ars-ticket"></p><p class="ars-subtitle">Selecciona las personas presentes. Confirma solo cuando ingresen.</p><div class="ars-people"><label>Adultos<input name="adults" type="number" inputmode="numeric" min="0" max="0" value="0" required></label><label>Alumnos<input name="students" type="number" inputmode="numeric" min="0" max="0" value="0" required></label></div></div><div class="ars-reader-actions" id="ars-reader-actions" hidden><button type="button" id="ars-confirm" hidden><?= !empty($qa)?'Confirmar ingreso de prueba':'Confirmar ingreso' ?></button>
<button type="button" id="ars-retry" hidden>Reintentar misma solicitud</button>
<button type="button" id="ars-next" class="ars-secondary" hidden>Siguiente tarjeta</button></div>
</form><noscript><p>Activa JavaScript para utilizar el lector.</p></noscript>
<?php if(is_file(FCPATH.'assets/vendor/sweetalert2/sweetalert2.min.js')): ?><script defer src="<?= esc(base_url('assets/vendor/sweetalert2/sweetalert2.min.js'),'attr') ?>"></script><?php endif ?>
<script defer src="<?= esc(base_url('assets/js/ars-notifications.js?v=2'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/vendor/jsqr/jsQR.js'),'attr') ?>"></script><script defer src="<?= esc(base_url('assets/js/tickets-access.js'),'attr') ?>"></script>
<?php endif ?>
<p class="ars-footnote">La verificación no registra asistencia. Solo un ingreso confirmado por el servidor permite el acceso.</p></main></body></html>
