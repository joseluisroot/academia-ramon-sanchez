<?= $this->extend('app/tickets/event_layout') ?>
<?= $this->section('content') ?>
<?php $url=site_url('tickets/eventos/'.$event['id'].'/acceso');$active=array_filter($points,static fn($p)=>(int)$p['active']===1); ?>
<section class="tickets-hero"><span class="tickets-kicker">TKT-005 · CONTROL DE ACCESO</span><h1><?= esc($event['name']) ?></h1><p>Ventana local: <?= esc(\App\Services\Tickets\EventPolicy::local($event['access_from'])) ?> — <?= esc(\App\Services\Tickets\EventPolicy::local($event['access_to'])) ?> · <?= esc($event['status']) ?></p></section>
<section class="tickets-notice"><h2>Validar tarjeta</h2>
<?php if(!$active): ?><p role="alert">No hay puntos de acceso activos. Solicita al administrador que configure uno.</p><?php else: ?>
<form id="ars-access" class="tickets-form" method="post" action="<?= esc($url,'attr') ?>" data-csrf="<?= esc(csrf_token(),'attr') ?>">
<?= csrf_field() ?>
<label>Punto de acceso <select name="point"><?php foreach($active as $p): ?><option value="<?= esc((string)$p['id'],'attr') ?>"><?= esc($p['name']) ?></option><?php endforeach ?></select></label>
<button type="button" id="ars-camera">Activar cámara QR</button><video id="ars-video" playsinline muted hidden style="width:100%;max-height:300px"></video><button type="button" id="ars-stop" hidden>Detener cámara</button>
<p id="ars-camera-message" role="status"></p>
<label>Código manual o QR leído <input name="code" maxlength="200" autocomplete="off" autocapitalize="off" spellcheck="false" required></label>
<button type="submit" id="ars-verify">Verificar tarjeta</button>
<div id="ars-result" class="tickets-feedback" role="status" aria-live="polite" hidden></div>
<div id="ars-benefits" hidden><p id="ars-ticket"></p><label>Adultos que ingresan <input name="adults" type="number" min="0" max="0" value="0" required></label><label>Alumnos que ingresan <input name="students" type="number" min="0" max="0" value="0" required></label><button type="button" id="ars-confirm">Confirmar ingreso</button></div>
<button type="button" id="ars-retry" hidden>Reintentar misma solicitud</button><button type="button" id="ars-next">Siguiente tarjeta</button>
</form><noscript><p>Activa JavaScript para usar el control de acceso.</p></noscript>
<script defer src="<?= esc(base_url('assets/vendor/jsqr/jsQR.js'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-access.js'),'attr') ?>"></script>
<?php endif ?></section>
<?php if($admin): ?>
<section class="tickets-notice"><h2>Asistencia registrada</h2><p>Actualiza la página para consultar los últimos datos.</p><div class="tickets-metrics"><?php foreach(['Adultos ingresados'=>($totals['adults']??0).' / '.($entitlements['adults']??0),'Alumnos ingresados'=>($totals['students']??0).' / '.($entitlements['students']??0),'Tarjetas activadas'=>$entitlements['cards']??0,'Personas ingresadas'=>(int)($totals['adults']??0)+(int)($totals['students']??0)] as $k=>$v): ?><div><small><?= esc($k) ?></small><strong><?= esc((string)$v) ?></strong></div><?php endforeach ?></div><a class="tickets-action" href="<?= esc($url,'attr') ?>">Actualizar asistencia</a></section>
<section class="tickets-notice"><h2>Puntos de acceso</h2>
<form class="tickets-form" method="post" action="<?= esc($url.'/configurar','attr') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="point"><label>Nombre del puesto <input name="name" maxlength="100" required></label><button>Crear punto</button></form>
<?php foreach($points as $p): ?><form class="tickets-form" method="post" action="<?= esc($url.'/configurar','attr') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $p['active']?'disable_point':'enable_point' ?>"><input type="hidden" name="target" value="<?= esc((string)$p['id'],'attr') ?>"><p><?= esc($p['name']) ?> · <?= $p['active']?'Activo':'Inactivo' ?></p><button><?= $p['active']?'Deshabilitar':'Habilitar' ?></button></form><?php endforeach ?></section>
<section class="tickets-notice"><h2>Operadores autorizados</h2><p>Selecciona cuentas activas previamente invitadas al grupo Operador de eventos. El permiso se limita a este evento.</p>
<?php if($candidates): ?><form class="tickets-form" method="post" action="<?= esc($url.'/configurar','attr') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="grant"><label>Cuenta <select name="target"><?php foreach($candidates as $u): ?><option value="<?= esc((string)$u['id'],'attr') ?>"><?= esc(($u['username']??'Usuario').' #'.$u['id']) ?></option><?php endforeach ?></select></label><button>Autorizar operador</button></form><?php endif ?>
<?php foreach($operators as $u): ?><p><?= esc(($u['username']??'Usuario').' #'.$u['user_id']) ?> · <?= $u['revoked_at']?'Revocado':'Autorizado' ?></p><?php if(!$u['revoked_at']): ?><form method="post" action="<?= esc($url.'/configurar','attr') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="target" value="<?= esc((string)$u['user_id'],'attr') ?>"><button class="tickets-danger">Revocar</button></form><?php endif ?><?php endforeach ?></section>
<section class="tickets-notice"><h2>Últimas 100 verificaciones e ingresos</h2><div class="tickets-table-scroll"><table class="tickets-table"><thead><tr><th>Correlativo</th><th>Operación</th><th>Resultado</th><th>Adultos</th><th>Alumnos</th><th>Operador</th><th>Puesto</th><th>Fecha local</th></tr></thead><tbody><?php foreach($logs as $l): ?><tr><td><?= esc($l['serial_number']===null?'—':str_pad((string)$l['serial_number'],6,'0',STR_PAD_LEFT)) ?></td><td><?= esc($l['operation']) ?></td><td><?= esc($l['result']) ?></td><td><?= esc((string)$l['adult_qty']) ?></td><td><?= esc((string)$l['student_qty']) ?></td><td><?= esc($l['username']??'—') ?></td><td><?= esc($l['point']) ?></td><td><?= esc(\App\Services\Tickets\EventPolicy::local($l['created_at'])) ?></td></tr><?php endforeach ?></tbody></table></div></section>
<?php endif ?>
<?= $this->endSection() ?>
