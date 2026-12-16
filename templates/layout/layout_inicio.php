<?php
/**
 * @var \Biblioteca\Presentation\View\ViewHelper $v
 * @var \Biblioteca\Domain\Cuentas\Entity\Usuario|null $usuario
 * @var string $titulo
 * @var string $actual
 * @var string $paginaActual
 * @var list<array{tipo: string, msg: string}> $flashes
 * @var int $totalAlertas
 * @var string $raizPublica
 * @var string $templatesDir
 */
$esLector = $usuario !== null && $usuario->esLector();
$rolTexto = $usuario !== null ? $usuario->etiquetaPerfil() : '';
$nav = [];
if ($usuario !== null) {
    foreach ($v->menu() as $item) {
        if ($item[2] === null || $v->puede($usuario, $item[2])) {
            $nav[] = $item;
        }
    }
}
?><!doctype html>
<html lang="es"><head>
<script>
(function(){var root=document.documentElement;root.classList.add("js");try{var welcome=JSON.parse(sessionStorage.getItem("biblioteca-welcome")||"null");sessionStorage.removeItem("biblioteca-welcome");if(<?= $usuario ? 'true' : 'false' ?>&&welcome&&Date.now()-welcome.time<20000)root.classList.add("welcome-pending");}catch(_){}if(location.hash==="#historial")root.dataset.panelInicial="historial";try{var pending=JSON.parse(sessionStorage.getItem("biblioteca-navigation")||"null");sessionStorage.removeItem("biblioteca-navigation");root.dataset.navigation=pending&&Date.now()-pending.time<15000?pending.kind:"module";var entry=performance.getEntriesByType("navigation")[0];if(entry&&entry.type==="back_forward")root.dataset.navigation="history";}catch(_){root.dataset.navigation="module";}})();
</script>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1e3a8a">
<meta name="color-scheme" content="light">
<style>html{background:#f8f9ff}</style>
<meta name="application-name" content="Biblioteca San Juan">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Biblioteca San Juan">
<title><?= $v->e($titulo) ?> · <?= $v->e($v->appNombre()) ?></title>
<link rel="icon" href="assets/img/insignia-san-juan.png?v=institucion-1">
<link rel="apple-touch-icon" sizes="180x180" href="assets/img/pwa/apple-touch-icon.png">
<link rel="manifest" href="manifest.webmanifest?v=2">
<?php if (!$usuario) require $templatesDir . '/layout/arranque_pwa.php'; ?>
<link rel="preload" href="assets/fonts/stitch-font-7.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/fuentes.css?v=stitch-8">
<link rel="stylesheet" href="assets/css/estilos.css?v=stitch-9">
<link rel="stylesheet" href="assets/css/movimiento.css?v=stitch-8">
<link rel="stylesheet" href="assets/css/catalogo-fotografico.css?v=3">
<link rel="stylesheet" href="assets/css/bienvenida.css?v=stitch-10">
<link rel="stylesheet" href="assets/css/pwa.css?v=1">
<link rel="preload" href="assets/img/insignia-san-juan.png?v=institucion-1" as="image">
</head><body class="<?= $usuario ? ($esLector ? 'sesion lector' : 'sesion personal') : 'sin-sesion' ?>" data-pagina="<?= $v->e($paginaActual) ?>">
<?php readfile($raizPublica . '/assets/img/iconos.svg'); ?>
<?php if ($usuario): ?>
<section class="welcome-screen" role="dialog" aria-modal="true" aria-labelledby="welcome-title" aria-describedby="welcome-name welcome-role" tabindex="-1">
  <div class="welcome-content">
    <div class="welcome-emblem"><span class="welcome-orbit" aria-hidden="true"></span><img src="assets/img/insignia-san-juan.png?v=institucion-1" alt="Insignia de la I.E. San Juan" width="128" height="132"></div>
    <p class="welcome-institution">I.E. San Juan <span>Biblioteca Escolar</span></p>
    <h2 id="welcome-title">¡Bienvenido(a)!</h2>
    <p id="welcome-name" class="welcome-name"><?= $v->e($usuario->nombreCompleto()) ?></p>
    <span id="welcome-role" class="welcome-role"><?= $v->icono($esLector ? 'school' : 'shield') ?> <?= $v->e($rolTexto) ?></span>
    <div class="welcome-loading" role="status"><span class="welcome-track" aria-hidden="true"></span><p>Tu espacio de biblioteca está listo.</p></div>
    <button type="button" class="welcome-continue">Continuar <?= $v->icono('arrow') ?></button>
  </div>
  <span class="welcome-location">San Juan Bautista · Ayacucho</span>
</section>
<?php endif; ?>
<a class="saltar-contenido" href="#contenido">Ir al contenido</a>
<?php if ($usuario): ?>
<header class="cabecera-app">
  <button type="button" class="icon-btn abrir-menu" aria-controls="menu-lateral" aria-expanded="false" aria-label="Abrir menú"><?= $v->icono('menu') ?></button>
  <a class="cabecera-marca" href="<?= $v->e($v->url('inicio')) ?>"><img src="assets/img/insignia-san-juan.png?v=institucion-1" alt="Insignia San Juan"><span><strong>Biblioteca Escolar</strong><small>I.E. San Juan</small></span></a>
  <span class="rol-chip"><?= $v->e($rolTexto) ?></span>
  <div class="cabecera-derecha">
    <?php if ($v->puede($usuario, 'alertas.ver')): ?><a class="icon-btn notificacion" href="<?= $v->e($v->url('alertas')) ?>" aria-label="Ver alertas<?= $totalAlertas ? ': ' . $totalAlertas . ' pendientes' : '' ?>"><?= $v->icono('bell') ?><?php if ($totalAlertas): ?><b><?= $totalAlertas ?></b><?php endif; ?></a><?php endif; ?>
    <a class="perfil-enlace" href="<?= $v->e($v->url('cambiar_clave')) ?>"><span><strong><?= $v->e($usuario->nombreCompleto()) ?></strong><small><?= $v->e($usuario->grado() ? $usuario->grado() . ' · ' . $usuario->seccion() : $rolTexto) ?></small></span><span class="avatar"><?= $v->e(mb_substr($usuario->nombres(), 0, 1) . mb_substr($usuario->apellidos(), 0, 1)) ?></span></a>
  </div>
</header>
<aside class="lateral" id="menu-lateral" aria-label="Navegación principal">
  <a class="marca" href="<?= $v->e($v->url('inicio')) ?>"><img src="assets/img/insignia-san-juan.png?v=institucion-1" alt=""><span><strong>I.E. San Juan</strong><small><?= $esLector ? 'Portal del lector' : 'Sistema de biblioteca' ?></small></span></a>
  <div class="contexto-rol"><span class="punto"></span><div><small><?= $esLector ? 'Nivel académico' : 'Sesión activa' ?></small><strong><?= $v->e($usuario->grado() ? $usuario->grado() . ' ' . $usuario->seccion() : $rolTexto) ?></strong></div></div>
  <nav class="menu">
    <span class="menu-seccion"><?= $esLector ? 'Mi biblioteca' : 'Biblioteca escolar' ?></span>
    <?php foreach ($nav as [$navPag, $navEtq, $navPerm, $navIco]): ?><a href="<?= $v->e($v->url($navPag)) ?>" class="<?= $actual === $navPag ? 'activo' : '' ?>" <?= $actual === $navPag ? 'aria-current="page"' : '' ?>><?= $v->icono($navIco) ?><span><?= $v->e($navEtq) ?></span></a><?php endforeach; ?>
    <?php if ($esLector): ?><a href="<?= $v->e($v->url('mis_prestamos')) ?>#historial"><?= $v->icono('clock') ?><span>Mi historial</span></a><?php endif; ?>
    <span class="menu-seccion">Mi cuenta</span>
    <a href="<?= $v->e($v->url('cambiar_clave')) ?>" <?= $paginaActual === 'cambiar_clave' ? 'aria-current="page" class="activo"' : '' ?>><?= $v->icono('person') ?><span>Mi cuenta y contraseña</span></a>
  </nav>
  <div class="usuario-caja"><span class="estado-conexion"><span class="punto"></span>Biblioteca I.E. San Juan</span><small>San Juan Bautista · Ayacucho</small><form method="post" action="<?= $v->e($v->url('salir')) ?>"><?= $v->csrfCampo() ?><button class="cerrar-sesion"><?= $v->icono('logout') ?>Cerrar sesión</button></form></div>
</aside>
<button class="velo" type="button" aria-label="Cerrar menú" hidden></button>
<main class="contenido" id="contenido">
<div class="ruta-contexto"><span><?= $v->icono('home') ?> I.E. San Juan</span><span>/</span><span><?= $v->e($titulo) ?></span><time datetime="<?= $v->hoy() ?>"><?= $v->fechaEs($v->hoy()) ?></time></div>
<?php else: ?>
<header class="auth-header"><a class="auth-marca" href="<?= $v->e($v->url('login')) ?>"><img src="assets/img/insignia-san-juan.png?v=institucion-1" alt="Insignia de la I.E. San Juan"><span><strong>I.E. San Juan</strong><small>Biblioteca escolar institucional</small></span></a><nav aria-label="Acceso"><a href="<?= $v->e($v->url('login')) ?>">Ingreso</a><a href="<?= $v->e($v->url('recuperar')) ?>">Recuperar acceso</a><a href="#ayuda-acceso">Mesa de ayuda</a></nav></header>
<main class="contenido-solo" id="contenido">
<?php endif; ?>
<?php foreach ($flashes as $f): ?><div class="aviso aviso-<?= $v->e($f['tipo']) ?>" role="status"><?= $v->e($f['msg']) ?></div><?php endforeach; ?>
