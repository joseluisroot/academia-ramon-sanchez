<?= $this->extend('app/tickets/event_layout') ?>
<?= $this->section('content') ?>
<?php
$local=static fn($value)=>str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($value));
$now=$nowUtc;
$activeCount=0;
foreach($accessEvents as $item)if($now >= $item['access_from'] && $now <= $item['access_to'])$activeCount++;
?>
<div class="ars-dashboard">
<section class="ars-dash-welcome" aria-labelledby="ars-welcome-title">
<div class="ars-dash-welcome-copy"><p class="ars-dash-kicker">ARS TICKETS · ESPACIO DE TRABAJO</p>
<h1 id="ars-welcome-title">Bienvenido, <?= esc($username) ?></h1>
<p><?= $canManageEvents?'Administra tus eventos, organiza la emisión de tarjetas y supervisa cada ingreso.':'Consulta tus eventos autorizados y gestiona el acceso de los asistentes.' ?></p></div>
<div class="ars-dash-welcome-actions">
<?php if($canManageEvents): ?><a class="ars-dash-primary" href="<?= esc(site_url('tickets/eventos'),'attr') ?>"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Gestionar eventos <span aria-hidden="true">→</span></a><?php endif ?>
<?php if($canValidate): ?><a class="ars-dash-secondary" href="<?= esc(site_url('tickets/acceso'),'attr') ?>"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Abrir ARS Access</a><?php endif ?>
</div></section>
<?php if($canManageEvents): ?>
<section aria-labelledby="ars-dash-metrics"><div class="ars-dash-section-head"><h2 id="ars-dash-metrics">Resumen de eventos</h2><small>Todos los eventos registrados</small></div>
<div class="ars-dash-metrics">
<?php foreach([
['Total de eventos',array_sum($eventCounts),'calendar-days','navy','Incluye todos los estados'],
['Abiertos',$eventCounts['OPEN']??0,'door-open','green','Disponibles para operación'],
['Borradores',$eventCounts['DRAFT']??0,'file-pen','amber','Pendientes de apertura'],
['Cerrados',$eventCounts['CLOSED']??0,'circle-check','slate','Operación finalizada'],
['Cancelados',$eventCounts['CANCELLED']??0,'ban','slate','Fuera de operación']
] as [$label,$value,$icon,$tone,$description]): ?>
<article class="ars-dash-metric"><span class="ars-dash-icon tone-<?= esc($tone,'attr') ?>"><i class="fa-solid fa-<?= esc($icon,'attr') ?>" aria-hidden="true"></i></span><div><h3><?= esc($label) ?></h3><strong><?= esc(number_format($value,0,'.',',')) ?></strong><small><?= esc($description) ?></small></div></article>
<?php endforeach ?>
</div></section>
<?php endif ?>
<div class="ars-dash-grid <?= $canManageEvents&&$canValidate?'':'is-single' ?>">
<?php if($canManageEvents): ?>
<section class="ars-dash-panel" aria-labelledby="ars-next-title">
<div class="ars-dash-panel-head"><span class="ars-dash-icon tone-navy"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></span><div><h2 id="ars-next-title">Próximo evento</h2><p>El siguiente evento programado</p></div></div>
<?php if($upcomingEvent): ?>
<div class="ars-dash-next"><div class="ars-dash-event-title"><h3><?= esc($upcomingEvent['name']) ?></h3><?= view('app/tickets/components/status_badge',['status'=>$upcomingEvent['status']]) ?></div>
<p><i class="fa-solid fa-clock" aria-hidden="true"></i> <time datetime="<?= esc(str_replace(' ','T',$upcomingEvent['starts_at']).'Z','attr') ?>"><?= esc($local($upcomingEvent['starts_at'])) ?></time></p>
<p><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= esc($upcomingEvent['venue']) ?></p>
<p><i class="fa-solid fa-users" aria-hidden="true"></i> Capacidad: <?= esc((string)$upcomingEvent['capacity']) ?> personas</p>
<a class="ars-dash-link" href="<?= esc(site_url('tickets/eventos/'.$upcomingEvent['id']),'attr') ?>">Ver configuración <span aria-hidden="true">→</span></a></div>
<?php else: ?><div class="ars-dash-empty"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i><strong>No hay próximos eventos</strong><p>Organiza tu siguiente evento desde el módulo de eventos.</p><a class="ars-dash-link" href="<?= esc(site_url('tickets/eventos'),'attr') ?>">Ir a eventos <span aria-hidden="true">→</span></a></div><?php endif ?>
</section>
<?php endif ?>
<?php if($canValidate): ?>
<section class="ars-dash-panel" aria-labelledby="ars-access-title">
<div class="ars-dash-panel-head"><span class="ars-dash-icon tone-navy"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></span><div><h2 id="ars-access-title">ARS Access</h2><p>Control de acceso a eventos autorizados</p></div></div>
<div class="ars-dash-access-summary"><div><strong><?= esc((string)count($accessEvents)) ?></strong><small>Eventos abiertos</small></div><div><strong><?= esc((string)$activeCount) ?></strong><small>Con horario vigente</small></div></div>
<div class="ars-dash-list">
<?php foreach($accessEvents as $item): $active=$now >= $item['access_from'] && $now <= $item['access_to']; ?>
<article class="ars-dash-access-row"><div class="ars-dash-event-title"><strong><?= esc($item['name']) ?></strong><span class="ars-status <?= $active?'ars-status-green':'ars-status-neutral' ?>"><?= $active?'Horario vigente':'Fuera de horario' ?></span></div><small><?= esc($item['venue']) ?> · <?= esc($local($item['starts_at'])) ?></small><a class="ars-dash-link" href="<?= esc(site_url('tickets/eventos/'.$item['id'].'/acceso/escaner'),'attr') ?>">Abrir lector QR <span aria-hidden="true">→</span></a></article>
<?php endforeach ?>
<?php if(!$accessEvents): ?><div class="ars-dash-empty compact"><i class="fa-solid fa-qrcode" aria-hidden="true"></i><strong>Sin eventos disponibles</strong><p>No tienes eventos abiertos autorizados por el momento.</p></div><?php endif ?>
</div></section>
<?php endif ?>
</div>
<?php if($canManageEvents): ?>
<section class="ars-dash-panel" aria-labelledby="ars-recent-title">
<div class="ars-dash-section-head ars-dash-recent-head"><div><h2 id="ars-recent-title">Eventos recientes</h2><small>Últimos cinco eventos creados</small></div><a class="ars-dash-link" href="<?= esc(site_url('tickets/eventos'),'attr') ?>">Ver todos <span aria-hidden="true">→</span></a></div>
<div class="ars-dash-list">
<?php foreach($recentEvents as $item): ?>
<a class="ars-dash-recent-row" href="<?= esc(site_url('tickets/eventos/'.$item['id']),'attr') ?>"><span class="ars-dash-icon tone-slate"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span><div class="ars-dash-recent-copy"><strong><?= esc($item['name']) ?></strong><small><?= esc($local($item['starts_at'])) ?> · <?= esc($item['venue']) ?></small></div><?= view('app/tickets/components/status_badge',['status'=>$item['status']]) ?><span class="ars-dash-row-arrow" aria-hidden="true">→</span></a>
<?php endforeach ?>
<?php if(!$recentEvents): ?><div class="ars-dash-empty"><i class="fa-solid fa-calendar" aria-hidden="true"></i><strong>Tu espacio de trabajo está listo</strong><p>Los eventos aparecerán aquí cuando los registres.</p></div><?php endif ?>
</div></section>
<?php endif ?>
<?php if(!$canManageEvents&&!$canValidate): ?><section class="ars-dash-panel"><h2>Sin operaciones disponibles</h2><p>Consulta al administrador para obtener los permisos correspondientes.</p></section><?php endif ?>
<p class="ars-dash-footnote">Horarios de El Salvador · Información al momento de cargar esta página.</p>
</div>
<?= $this->endSection() ?>
