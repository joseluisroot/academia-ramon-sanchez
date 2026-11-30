<?php
$navUser=auth()->user();
$canManage=$navUser && $navUser->inGroup('institutional_admin') && $navUser->can('events.manage');
$path=trim(service('request')->getUri()->getPath(),'/');
$links=[['tickets','Inicio','home']];
if($canManage)$links[]=['tickets/eventos','Eventos','calendar'];
$context=[];
if($canManage && isset($event['id'])){
    $root='tickets/eventos/'.$event['id'];
    $context[]=[$root,'Configuración','settings'];
    if($navUser->can('tickets.issue'))$context[]=[$root.'/emision','Emisión e impresión','ticket'];
    if($navUser->can('tickets.assign') && $navUser->can('tickets.sell'))$context[]=[$root.'/ventas','Distribución y ventas','wallet'];
    if($navUser->can('tickets.validate'))$context[]=[$root.'/acceso','Control de acceso','scan'];
    if($navUser->can('tickets.report') && $navUser->can('tickets.supervise') && $navUser->can('tickets.access'))$context[]=[$root.'/supervision','Supervisión y cierre','chart'];
}
$title=$pageTitle??(isset($event['name'])?$event['name']:'ARS Tickets');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071b49"><title><?= esc($title) ?> · ARS Tickets</title>
<?php if(is_file(FCPATH.'assets/css/tailwind.css')): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/tailwind.css'),'attr') ?>"><?php endif ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets.css'),'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-admin.css'),'attr') ?>">
<?php if(is_file(FCPATH.'assets/vendor/sweetalert2/sweetalert2.min.js') && is_file(FCPATH.'assets/vendor/sweetalert2/sweetalert2.min.css')): ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/vendor/sweetalert2/sweetalert2.min.css'),'attr') ?>">
<script defer src="<?= esc(base_url('assets/vendor/sweetalert2/sweetalert2.min.js'),'attr') ?>"></script>
<?php endif ?>
<?php if(is_file(FCPATH.'assets/vendor/fontawesome/css/fontawesome.min.css') && is_file(FCPATH.'assets/vendor/fontawesome/css/solid.min.css')): ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/vendor/fontawesome/css/fontawesome.min.css'),'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/vendor/fontawesome/css/solid.min.css'),'attr') ?>">
<?php endif ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/ars-notifications.css'),'attr') ?>">
<script defer src="<?= esc(base_url('assets/js/ars-notifications.js'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-events.js'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-admin.js'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-tables.js'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-ajax.js'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-admin-final.js'),'attr') ?>"></script>
</head><body class="tickets-page ars-admin">
<a class="ars-skip" href="#contenido">Saltar al contenido</a>
<div class="ars-shell">
<aside class="ars-sidebar" id="ars-sidebar">
<a class="ars-brand" href="<?= esc(site_url('tickets'),'attr') ?>"><img src="<?= esc(base_url('assets/img/brand/escudo-oficial.svg'),'attr') ?>" width="42" height="42" alt=""><span><strong>ARS Tickets</strong><small>Academia Ramón Sánchez</small></span></a>
<nav aria-label="Navegación principal"><p class="ars-nav-label">Espacio de trabajo</p>
<?php foreach($links as [$href,$label,$icon]): ?><?= view('app/tickets/components/nav_link',compact('href','label','icon','path')) ?><?php endforeach ?>
<?php if($context): ?><p class="ars-nav-label">Evento actual</p><p class="ars-context-name"><?= esc($event['name']) ?></p><?php foreach($context as [$href,$label,$icon]): ?><?= view('app/tickets/components/nav_link',compact('href','label','icon','path')) ?><?php endforeach; endif ?>
</nav><div class="ars-sidebar-bottom"><a href="<?= esc(url_to('logout'),'attr') ?>">Cerrar sesión</a></div></aside>
<div class="ars-main-column"><header class="ars-topbar"><button class="ars-menu" type="button" aria-controls="ars-sidebar" aria-expanded="false" id="ars-menu">Menú</button><span class="ars-breadcrumb">ARS Tickets / <?= isset($event['id'])?'Evento':'Espacio de trabajo' ?></span><span class="ars-user"><?= esc($navUser->username??'Usuario') ?></span></header>
<main id="contenido" class="ars-content" data-csrf-name="<?= esc(csrf_token(),'attr') ?>">
<?php foreach(['message','error'] as $key): if(session($key)): ?><p data-ars-flash="<?= $key==='error'?'error':'success' ?>" class="tickets-feedback <?= $key==='error'?'is-error':'is-success' ?>" role="<?= $key==='error'?'alert':'status' ?>"><?= esc(session($key)) ?></p><?php endif; endforeach ?>
<?= $this->renderSection('content') ?>
</main></div></div></body></html>
