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
$accountName=(string)($navUser->username??'Usuario');
$accountInitial=mb_strtoupper(mb_substr($accountName,0,2));
$accountRole=$canManage?'Administrador':($navUser && $navUser->inGroup('ticket_operator')?'Operador de eventos':'Usuario autorizado');
$currentLabel='Espacio de trabajo';
foreach(array_merge($links,$context) as [$route,$label,$glyph])if($path===$route)$currentLabel=$label;
$title=$pageTitle??(isset($event['name'])?$event['name']:'ARS Tickets');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071b49"><title><?= esc($title) ?> · ARS Tickets</title>
<?php if(is_file(FCPATH.'assets/css/tailwind.css')): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/tailwind.css'),'attr') ?>"><?php endif ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets.css?v=2'),'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-admin.css'),'attr') ?>">
<?php if(is_file(FCPATH.'assets/vendor/sweetalert2/sweetalert2.min.js') && is_file(FCPATH.'assets/vendor/sweetalert2/sweetalert2.min.css')): ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/vendor/sweetalert2/sweetalert2.min.css'),'attr') ?>">
<script defer src="<?= esc(base_url('assets/vendor/sweetalert2/sweetalert2.min.js'),'attr') ?>"></script>
<?php endif ?>
<?php if(is_file(FCPATH.'assets/vendor/fontawesome/css/fontawesome.min.css') && is_file(FCPATH.'assets/vendor/fontawesome/css/solid.min.css')): ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/vendor/fontawesome/css/fontawesome.min.css'),'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/vendor/fontawesome/css/solid.min.css'),'attr') ?>">
<?php endif ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/ars-notifications.css?v=2'),'attr') ?>">
<script defer src="<?= esc(base_url('assets/js/ars-notifications.js?v=2'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-events.js'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-admin.js?v=3'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-tables.js?v=2'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-ajax.js?v=2'),'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/tickets-admin-final.js'),'attr') ?>"></script>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-shell.css?v=3'),'attr') ?>">
<?php if($path==='tickets'): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-dashboard.css?v=1'),'attr') ?>"><?php endif ?>
<?php if(preg_match('~^tickets/eventos(?:/[1-9][0-9]*)?$~D',$path)): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-events-experience.css?v=2'),'attr') ?>"><?php endif ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-controls.css?v=4'),'attr') ?>">
</head><body class="tickets-page ars-admin">
<a class="ars-skip" href="#contenido">Saltar al contenido</a>
<div class="ars-shell">
<aside class="ars-sidebar" id="ars-sidebar" aria-label="Menú de ARS Tickets">
<a class="ars-brand" href="<?= esc(site_url('tickets'),'attr') ?>"><img src="<?= esc(base_url('assets/img/brand/escudo-oficial.svg'),'attr') ?>" width="42" height="42" alt=""><span><strong>ARS Tickets</strong><small>Academia Ramón Sánchez</small></span></a>
<button class="ars-drawer-close" id="ars-drawer-close" type="button" aria-label="Cerrar menú"><i class="fa-solid fa-xmark" aria-hidden="true"></i><span aria-hidden="true">×</span></button>
<nav aria-label="Navegación principal"><p class="ars-nav-label">Espacio de trabajo</p>
<?php foreach($links as [$href,$label,$icon]): ?><?= view('app/tickets/components/nav_link',compact('href','label','icon','path')) ?><?php endforeach ?>
<?php if($context): ?><p class="ars-nav-label">Evento actual</p><p class="ars-context-name"><?= esc($event['name']) ?></p><?php foreach($context as [$href,$label,$icon]): ?><?= view('app/tickets/components/nav_link',compact('href','label','icon','path')) ?><?php endforeach; endif ?>
</nav><div class="ars-sidebar-bottom"><div class="ars-sidebar-caption">Gestión institucional de eventos</div><a class="ars-logout" href="<?= esc(url_to('logout'),'attr') ?>"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m10-8h7v16h-7"/></svg> Cerrar sesión</a></div></aside>
<button type="button" class="ars-drawer-backdrop" id="ars-drawer-backdrop" aria-label="Cerrar menú" hidden tabindex="-1"></button>
<div class="ars-main-column" id="ars-main-column"><header class="ars-topbar"><div class="ars-topbar-start"><button class="ars-menu" type="button" aria-controls="ars-sidebar" aria-expanded="false" id="ars-menu" aria-label="Abrir menú"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><nav class="ars-breadcrumb" aria-label="Ubicación"><a href="<?= esc(site_url('tickets'),'attr') ?>">ARS Tickets</a><span aria-hidden="true">/</span><strong aria-current="page"><?= esc($currentLabel) ?></strong></nav></div>
<div class="ars-account"><button class="ars-account-trigger" type="button" id="ars-account-trigger" aria-expanded="false" aria-controls="ars-account-panel" aria-label="<?= esc('Cuenta de '.$accountName,'attr') ?>"><span class="ars-avatar" aria-hidden="true"><?= esc($accountInitial) ?></span><span class="ars-account-copy"><strong><?= esc($accountName) ?></strong><small><?= esc($accountRole) ?></small></span><svg class="ars-account-chevron" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
<div class="ars-account-panel" id="ars-account-panel" hidden><div class="ars-account-detail"><strong><?= esc($accountName) ?></strong><small><?= esc($accountRole) ?></small></div><a class="ars-logout" href="<?= esc(url_to('logout'),'attr') ?>"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m10-8h7v16h-7"/></svg> Cerrar sesión</a></div></div></header>
<main id="contenido" class="ars-content" tabindex="-1" data-csrf-name="<?= esc(csrf_token(),'attr') ?>">
<?php foreach(['message','error'] as $key): if(session($key)): ?><p data-ars-flash="<?= $key==='error'?'error':'success' ?>" class="tickets-feedback <?= $key==='error'?'is-error':'is-success' ?>" role="<?= $key==='error'?'alert':'status' ?>"><?= esc(session($key)) ?></p><?php endif; endforeach ?>
<?= $this->renderSection('content') ?>
</main></div></div></body></html>
