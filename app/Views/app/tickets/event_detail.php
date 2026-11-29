<?= $this->extend('app/tickets/event_layout') ?>
<?= $this->section('content') ?>
<?php
$url=site_url('tickets/eventos/'.$event['id']);
$draft=$event['status']==='DRAFT';
$summary=\App\Services\Tickets\EventPolicy::summary((int)$event['capacity'],$types);
$statuses=['DRAFT'=>'Borrador','OPEN'=>'Abierto','CLOSED'=>'Cerrado','CANCELLED'=>'Cancelado'];
?>
<section class="tickets-hero"><span class="tickets-kicker">GESTIÓN DE EVENTOS</span><h1><?= esc($event['name']) ?></h1><p><?= esc($event['venue']) ?> · <?= esc(str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($event['starts_at']))) ?> · <?= view('app/tickets/components/status_badge',['status'=>$event['status']]) ?></p></section>
<div class="tickets-metrics">
<?php foreach (['Capacidad total'=>$event['capacity'],'Personas asignadas'=>$summary['assigned'],'Personas disponibles'=>$summary['available'],'Tarjetas configuradas'=>$summary['cards'],'Ingreso potencial (no recaudado)'=>'$'.number_format($summary['cents']/100,2),'Pliegos láser estimados'=>$summary['sheets']] as $label=>$value): ?>
<div><small><?= esc($label) ?></small><strong><?= esc((string)$value) ?></strong></div>
<?php endforeach ?>
</div>
<nav class="ars-quick-actions flex flex-wrap items-center gap-3" aria-label="Acciones del evento">
<?php $u=auth()->user(); $actions=[];
if($u->can('tickets.issue'))$actions[]=['/emision','Emisión y lotes','M3 6h18v4a2 2 0 0 0 0 4v4H3v-4a2 2 0 0 0 0-4z M13 8v2 M13 14v2'];
if($u->can('tickets.assign') && $u->can('tickets.sell'))$actions[]=['/ventas','Distribución y ventas','M3 5h17v15H3z M15 10h6v5h-6z'];
if($u->can('tickets.validate'))$actions[]=['/acceso','Control de acceso','M3 9V3h6 M15 3h6v6 M21 15v6h-6 M9 21H3v-6 M5 12h14'];
if($u->can('tickets.report') && $u->can('tickets.supervise') && $u->can('tickets.access'))$actions[]=['/supervision','Supervisión y reportes','M4 3v17h17 M8 16v-5 M13 16V7 M18 16V4'];
foreach($actions as [$suffix,$label,$icon]): ?>
<a class="ars-quick-action" href="<?= esc($url.$suffix,'attr') ?>"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= esc($icon,'attr') ?>"/></svg><span><?= esc($label) ?></span></a>
<?php endforeach ?></nav>
<section class="tickets-notice"><h2>Configuración</h2><p>Plantilla: <?= esc($event['print_template']) ?> · 4 × 6 / 12 × 18 pulgadas.</p>
<?php if ($draft): ?><form data-ars-ajax="event" class="tickets-form ars-event-form" method="post" action="<?= esc($url,'attr') ?>"><?= csrf_field() ?><?= view('app/tickets/event_fields',['event'=>$event]) ?><button>Guardar cambios</button></form><?php endif ?>
</section>
<section class="tickets-notice"><h2>Tipos de entradas</h2>
<?php foreach ($types as $type): ?>
<article class="tickets-type"><h3><?= esc($type['name']) ?></h3><p>$<?= esc($type['price']) ?> · <?= esc((string)$type['quota']) ?> tarjetas · <?= esc((string)$type['adult_qty']) ?> adultos + <?= esc((string)$type['student_qty']) ?> alumnos por tarjeta</p><p>Diseño: <?= esc(\App\Services\Tickets\Templates\TemplateRegistry::options()[$type['graphic_template']??'standard']??'Desconocido') ?></p>
<?php if ($draft): ?><details><summary>Editar tipo de entrada</summary><form data-ars-ajax="event" class="tickets-form" method="post" action="<?= esc($url.'/tipos/'.$type['id'],'attr') ?>"><?= csrf_field() ?><?= view('app/tickets/type_fields',['type'=>$type]) ?><button>Guardar tipo</button></form></details>
<form data-ars-ajax="event" method="post" data-confirm="¿Eliminar este tipo de entrada?" action="<?= esc($url.'/tipos/'.$type['id'].'/eliminar','attr') ?>"><?= csrf_field() ?><button class="tickets-danger">Eliminar tipo</button></form><?php endif ?>
</article>
<?php endforeach ?>
<?php if ($draft): ?><h3>Agregar tipo</h3><form data-ars-ajax="event" class="tickets-form" method="post" action="<?= esc($url.'/tipos','attr') ?>"><?= csrf_field() ?><?= view('app/tickets/type_fields',['type'=>[]]) ?><button>Agregar tipo</button></form><?php endif ?>
</section>
<?php if ($event['status']==='OPEN'): ?><section class="tickets-notice"><h2>Cierre del evento</h2><a class="tickets-action" href="<?= esc($url.'/supervision','attr') ?>">Conciliación y cierre controlado</a></section><?php endif ?>
<?php if ($draft): ?><section class="tickets-notice"><h2>Cambiar estado</h2><p>Al abrir el evento se bloquea la edición. Cerrar y cancelar son definitivos.</p><form data-ars-ajax="event" class="tickets-form" method="post" data-confirm="¿Confirmas el cambio de estado seleccionado?" action="<?= esc($url.'/estado','attr') ?>"><?= csrf_field() ?><label>Nuevo estado <select name="status"><option value="<?= $draft?'OPEN':'CLOSED' ?>"><?= $draft?'Abrir':'Cerrar' ?></option><option value="CANCELLED">Cancelar</option></select></label><label class="tickets-check"><input type="checkbox" name="confirmed" value="yes" required> Comprendo las consecuencias y confirmo el cambio.</label><button>Confirmar estado</button></form></section><?php endif ?>
<?= $this->endSection() ?>
