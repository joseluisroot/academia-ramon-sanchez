<?php
use App\Services\Tickets\Templates\TemplateRegistry;
$labels=TemplateRegistry::options();
$fixed=TemplateRegistry::fixed();
$eventChecks=TemplateRegistry::differences($event,['price'=>$fixed['price'],'adult_qty'=>$fixed['adult_qty'],'student_qty'=>$fixed['student_qty']],$fixed);
?>
<section class="tickets-notice" id="ticket-types">
<div class="ars-type-heading"><div><h2>Tipos de entradas</h2><p><?= count($types) ?> registros · <?= esc((string)$summary['cards']) ?> tarjetas · <?= esc((string)$summary['available']) ?> espacios disponibles</p></div>
<?php if($draft): ?><button type="button" class="tickets-action" data-type-open="type-new">+ Nuevo tipo</button><?php endif ?></div>
<?php if(!$types): ?><div class="ars-type-empty"><strong>No hay tipos de entrada registrados.</strong><p><?= $draft?'Selecciona Nuevo tipo para configurar la primera entrada.':'Este evento no tiene tipos de entrada.' ?></p></div><?php else: ?>
<div class="tickets-table-scroll"><table class="tickets-table"><thead><tr><th>ID / Tipo</th><th>Precio</th><th>Beneficios</th><th>Cuota</th><th>Diseño</th><th>Acciones</th></tr></thead><tbody>
<?php foreach($types as $type): $id=(int)$type['id'];$key=$type['graphic_template']??'standard'; ?>
<tr><td><strong><?= esc($type['name']) ?></strong><small class="ars-type-id">#<?= $id ?></small></td><td>$<?= esc(number_format((float)$type['price'],2)) ?></td><td><?= (int)$type['adult_qty'] ?> adulto(s) / <?= (int)$type['student_qty'] ?> alumno(s)</td><td><?= (int)$type['quota'] ?></td><td><span class="ars-design-label <?= $key===TemplateRegistry::GALA?'is-hybrid':'is-standard' ?>"><?= esc($labels[$key]??'Desconocido') ?></span><small class="ars-type-id"><?= $key===TemplateRegistry::GALA?'Motor híbrido':'Motor TCPDF estándar' ?></small></td><td><div class="ars-type-actions">
<button type="button" data-type-open="type-view-<?= $id ?>">Ver</button>
<?php if($draft): ?><button type="button" data-type-open="type-edit-<?= $id ?>">Editar</button><form data-ars-ajax="event" method="post" data-confirm="¿Eliminar este tipo de entrada?" action="<?= esc($url.'/tipos/'.$id.'/eliminar','attr') ?>"><?= csrf_field() ?><button class="tickets-danger">Eliminar</button></form><?php endif ?>
<?php if(auth()->user()->can('tickets.print')): ?><form data-ars-ajax="download" data-download-kind="preview" method="post" action="<?= esc($url.'/emision/preview','attr') ?>"><?= csrf_field() ?><input type="hidden" name="type_id" value="<?= $id ?>"><button name="format" value="single">PDF individual</button><button name="format" value="sheet">PDF hoja</button></form><?php endif ?>
</div></td></tr>
<?php endforeach ?></tbody></table></div><?php endif ?>
<?php foreach($types as $type): $id=(int)$type['id']; ?>
<dialog class="ars-type-dialog" id="type-view-<?= $id ?>" aria-labelledby="type-view-title-<?= $id ?>"><div class="ars-type-heading"><h2 id="type-view-title-<?= $id ?>"><?= esc($type['name']) ?></h2><button type="button" data-type-close aria-label="Cerrar">×</button></div>
<p>Registro #<?= $id ?> · $<?= esc(number_format((float)$type['price'],2)) ?> · <?= (int)$type['quota'] ?> tarjetas</p><p><?= (int)$type['adult_qty'] ?> adulto(s) + <?= (int)$type['student_qty'] ?> alumno(s) por tarjeta.</p><p>Diseño: <?= esc($labels[$type['graphic_template']??'standard']??'Desconocido') ?></p><?php if(($type['graphic_template']??'standard')===TemplateRegistry::GALA): ?><figure class="ars-design-preview"><img src="<?= esc(base_url('assets/img/tickets/gala-premios-2026-v1.png'),'attr') ?>" alt="Arte maestro Gala de Premios 2026 sin credenciales" loading="lazy"><figcaption>Arte fijo. Los códigos se incorporan al PDF.</figcaption></figure><?php else: ?><p>Este registro utiliza el diseño anterior. <?= $draft?'Selecciona Editar y cambia el diseño a Gala de Premios 2026 — V1 si los datos son compatibles.':'' ?></p><?php endif ?><p>Capacidad asignada: <?= (int)$type['quota']*((int)$type['adult_qty']+(int)$type['student_qty']) ?> personas.</p></dialog>
<?php if($draft): ?>
<dialog class="ars-type-dialog" id="type-edit-<?= $id ?>" aria-labelledby="type-edit-title-<?= $id ?>"><div class="ars-type-heading"><h2 id="type-edit-title-<?= $id ?>">Editar tipo de entrada</h2><button type="button" data-type-close aria-label="Cerrar">×</button></div>
<form data-ars-ajax="event" class="tickets-form" method="post" action="<?= esc($url.'/tipos/'.$id,'attr') ?>" data-type-capacity="<?= (int)$summary['available']+(int)$type['quota']*((int)$type['adult_qty']+(int)$type['student_qty']) ?>" data-template-errors="<?= esc(json_encode($eventChecks,JSON_THROW_ON_ERROR),'attr') ?>"><?= csrf_field() ?><?= view('app/tickets/type_fields',['type'=>$type]) ?><button type="submit">Guardar tipo</button></form></dialog>
<?php endif; endforeach ?>
<?php if($draft): ?><dialog class="ars-type-dialog" id="type-new" aria-labelledby="type-new-title"><div class="ars-type-heading"><h2 id="type-new-title">Nuevo tipo de entrada</h2><button type="button" data-type-close aria-label="Cerrar">×</button></div>
<form data-ars-ajax="event" class="tickets-form" method="post" action="<?= esc($url.'/tipos','attr') ?>" data-type-capacity="<?= (int)$summary['available'] ?>" data-template-errors="<?= esc(json_encode($eventChecks,JSON_THROW_ON_ERROR),'attr') ?>"><?= csrf_field() ?><?= view('app/tickets/type_fields',['type'=>[]]) ?><button type="submit">Agregar tipo</button></form></dialog><?php endif ?>
</section>
