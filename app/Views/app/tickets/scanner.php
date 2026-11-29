<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071b49"><title>ARS Access</title>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets.css'),'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-scanner.css'),'attr') ?>">
</head><body class="tickets-page ars-scanner">
<header class="ars-header"><img src="<?= esc(base_url('assets/img/brand/escudo-oficial.svg'),'attr') ?>" width="42" height="42" alt=""><div><strong>ARS Access</strong><small>Control de ingreso</small></div><a href="<?= esc(site_url($admin?'tickets/eventos/'.$event['id'].'/acceso':'tickets'),'attr') ?>">Salir del lector</a></header>
<main class="ars-main"><h1><?= esc($event['name']) ?></h1><p class="ars-subtitle">Selecciona la puerta y escanea una tarjeta.</p>
<?php if(!$active): ?><p role="alert" class="tickets-feedback is-error">No hay puestos de acceso activos. Contacta al administrador.</p>
<?php elseif($event['status']!=='OPEN'): ?><p role="alert" class="tickets-feedback is-error">El evento no está abierto para ingreso.</p>
<?php else: ?>
<form id="ars-access" class="tickets-form ars-form" method="post" action="<?= esc(site_url('tickets/eventos/'.$event['id'].'/acceso'),'attr') ?>" data-csrf="<?= esc(csrf_token(),'attr') ?>" data-quick="true">
<?= csrf_field() ?>
<label>Puesto de acceso<select name="point"><?php foreach($active as $point): ?><option value="<?= esc((string)$point['id'],'attr') ?>"><?= esc($point['name']) ?></option><?php endforeach ?></select></label>
<button type="button" id="ars-camera">Activar cámara QR</button>
<video id="ars-video" playsinline muted hidden aria-label="Vista de cámara"></video>
<button type="button" id="ars-stop" class="ars-secondary" hidden>Detener cámara</button>
<p id="ars-camera-message" role="status"></p>
<details class="ars-manual"><summary>Introducir código manual</summary><label>Código de tarjeta<input name="code" maxlength="200" autocomplete="off" autocapitalize="off" spellcheck="false"></label><button type="submit" id="ars-verify" class="ars-secondary">Verificar código</button></details>
<div id="ars-result" class="tickets-feedback" role="status" aria-live="polite" hidden></div>
<div id="ars-benefits" hidden><p id="ars-ticket"></p><p class="ars-subtitle">Selecciona las personas presentes. Confirma solo cuando ingresen.</p><div class="ars-people"><label>Adultos<input name="adults" type="number" inputmode="numeric" min="0" max="0" value="0" required></label><label>Alumnos<input name="students" type="number" inputmode="numeric" min="0" max="0" value="0" required></label></div><button type="button" id="ars-confirm">Confirmar ingreso</button></div>
<button type="button" id="ars-retry" hidden>Reintentar misma solicitud</button>
<button type="button" id="ars-next" class="ars-secondary">Siguiente tarjeta</button>
</form><noscript><p>Activa JavaScript para utilizar el lector.</p></noscript>
<script defer src="<?= esc(base_url('assets/vendor/jsqr/jsQR.js'),'attr') ?>"></script><script defer src="<?= esc(base_url('assets/js/tickets-access.js'),'attr') ?>"></script>
<?php endif ?>
<p class="ars-footnote">La verificación no registra asistencia. Solo un ingreso confirmado por el servidor permite el acceso.</p></main></body></html>
