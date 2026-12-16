<?php
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;

if ($panel['modo'] === 'lector'):
    $situacion = $panel['situacion'];
    $limite = $panel['limite'];
    $reglas = $panel['reglas'];
    $lecturas = $panel['lecturas'];
    $seleccion = $panel['seleccion'];
?>
<?php if ($u->debeCambiarClave()): ?><div class="aviso aviso-advertencia"><?= $v->icono('shield') ?> Está usando su contraseña inicial. <a href="<?= $v->e($v->url('cambiar_clave')) ?>">Cambiar contraseña</a></div><?php endif; ?>
<div class="panel-columnas">
  <section class="bienvenida">
    <div class="sobrelinea"><span class="punto"></span><?= $v->e($u->etiquetaPerfil()) ?> · Cuenta activa <span class="etiqueta" style="margin-left:auto">DNI: <?= $v->e($u->dni()) ?></span></div>
    <h1>¡Hola, <?= $v->e($u->nombres()) ?>!</h1>
    <p class="sub"><?= $v->e($u->grado() ? $u->grado() . ' · Sección ' . $u->seccion() . ' · ' : '') ?>Periodo académico <?= $v->e($reglas->periodoActual) ?></p>
    <div class="cupo"><div class="cupo-top"><span><?= $v->icono('book') ?> Cupo de préstamos</span><span><?= $situacion->activos ?><?= $limite ? ' de ' . $limite : '' ?> libro(s)</span></div>
    <?php if ($limite): ?><progress value="<?= min($limite, $situacion->activos) ?>" max="<?= $limite ?>" aria-label="Libros prestados respecto al cupo permitido"></progress><?php endif; ?>
    <p><?php if ($situacion->vencidos || $situacion->perdidos): ?>Tienes materiales pendientes de regularización. Consulta tus préstamos y acércate a biblioteca.<?php elseif ($limite): ?>Tienes <?= max(0, $limite - $situacion->activos) ?> cupo(s) disponible(s). Presenta tu identificación en el mostrador para solicitar tu próxima lectura.<?php else: ?>Tu perfil no tiene un límite fijo de préstamos. Consulta las condiciones del material con el personal.<?php endif; ?></p></div>
    <div class="bienvenida-links"><a class="btn" href="<?= $v->e($v->url('catalogo')) ?>"><?= $v->icono('search') ?> Buscar en catálogo</a><a class="btn" href="<?= $v->e($v->url('mis_prestamos')) ?>"><?= $v->icono('book') ?> Mis préstamos</a><a class="btn" href="<?= $v->e($v->url('mis_prestamos')) ?>#historial"><?= $v->icono('clock') ?> Mi historial</a></div>
  </section>
  <aside class="reglamento"><div class="sobrelinea"><?= $v->icono('shield') ?> Normativa sanjuanista</div><h2>Reglamento de préstamos escolares</h2><ul>
    <li><?= $v->icono('check') ?><div><strong><?= $limite ? 'Máximo ' . $limite . ' libro(s) simultáneos' : 'Condiciones del perfil docente' ?></strong><small>Los plazos dependen del tipo de material y se confirman al registrar el préstamo.</small></div></li>
    <li><?= $v->icono('clock') ?><div><strong>Puntualidad en devoluciones</strong><small>Entrega tus materiales antes del vencimiento. <?= $reglas->bloquearConVencidos ? 'Los préstamos vencidos bloquean nuevos retiros.' : 'Consulta con el personal si necesitas más tiempo.' ?></small></div></li>
    <li><?= $v->icono('book') ?><div><strong>Cuidado y preservación</strong><small>Conserva los materiales en buen estado. Las pérdidas requieren reposición.</small></div></li>
  </ul></aside>
</div>
<div class="seccion-titulo"><h2><?= $v->icono('book') ?> Préstamos en curso</h2><a class="btn btn-chico" href="<?= $v->e($v->url('mis_prestamos')) ?>">Ver todos <?= $v->icono('arrow') ?></a></div>
<?php if (!$lecturas): ?><div class="vacio">Aún no tienes materiales prestados. <a href="<?= $v->e($v->url('catalogo')) ?>">Explora el catálogo</a> para encontrar tu próxima lectura.</div><?php endif; ?>
<?php foreach (array_slice($lecturas, 0, 2) as $r): ?>
<article class="tarjeta libro-activo"><?= $v->portada($r) ?><div class="libro-activo-info"><div class="ficha-cab"><span class="sobrelinea" style="margin:0">Lectura en curso · <?= $v->e($r['codigo']) ?></span><?= $v->estadoPrestamoHtml($r) ?></div><h3><?= $v->e($r['titulo']) ?></h3><p class="sub"><?= $v->e($r['autor']) ?></p><div class="fechas-prestamo"><div>Fecha de retiro<strong><?= $v->fechaEs($r['fecha_prestamo']) ?></strong></div><div>Fecha límite de devolución<strong><?= $v->fechaEs($r['fecha_vencimiento']) ?></strong></div></div><div class="ayuda-panel">¿Necesitas extender el plazo? Acércate al personal de biblioteca antes del vencimiento para solicitar una renovación.</div></div></article>
<?php endforeach; ?>
<div class="seccion-titulo"><h2>Explora nuevas lecturas</h2><a class="btn btn-primario" href="<?= $v->e($v->url('catalogo')) ?>">Explorar catálogo <?= $v->icono('arrow') ?></a></div>
<div class="fichas"><?php foreach ($seleccion as $m): ?><article class="ficha"><?= $v->portada($m) ?><h3><a href="<?= $v->e($v->url('material_ver', ['id' => $m['id']])) ?>"><?= $v->e($m['titulo']) ?></a></h3><p class="autor"><?= $v->e($m['autor']) ?></p><p style="margin-top:12px"><?= $v->disponibilidadHtml($m) ?></p><a class="btn" href="<?= $v->e($v->url('material_ver', ['id' => $m['id']])) ?>">Ver ficha <?= $v->icono('arrow') ?></a></article><?php endforeach; ?></div>

<?php elseif ($panel['modo'] === 'personal'):
    $inventario = $panel['inventario'];
    $seguimiento = $panel['seguimiento'];
    $escasos = $panel['escasos'];
    $meses = $panel['meses'];
    $devoluciones = $panel['devoluciones'];
    $areas = $panel['areas'];
    $prestamosMes = array_column($meses, 'n', 'mes');
    $devolucionesMes = array_column($devoluciones, 'n', 'mes');
    $maximo = max(1, ...array_values($prestamosMes), ...array_values($devolucionesMes));
    $nombresMes = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
?>
<?= $v->encabezado('Panel de Control General', 'Gestión de circulación, inventario y seguimiento de la biblioteca.') ?>
<div class="accesos"><?php foreach (array_slice($accesos, 0, 4) as [$pag, $tit, $perm, $ico, $desc]): if (!$v->puede($u, $perm)) continue; ?><a class="acceso" href="<?= $v->e($v->url($pag)) ?>"><span class="acceso-ico"><?= $v->icono($ico) ?></span><span><strong><?= $v->e($tit) ?></strong><small><?= $v->e($desc) ?></small></span></a><?php endforeach; ?></div>
<div class="metricas">
  <?= $v->metrica('Títulos registrados', number_format((int)$inventario['titulos']), 'Material bibliográfico activo', 'book') ?>
  <?= $v->metrica('Existencias', number_format((int)$inventario['ejemplares']), 'Ejemplares del inventario', 'shelf', 'naranja') ?>
  <?= $v->metrica('Disponibles', number_format((int)$inventario['disponibles']), 'En biblioteca para préstamo', 'check', 'verde') ?>
  <?= $v->metrica('En circulación', number_format((int)$inventario['prestados']), 'Préstamos activos', 'swap') ?>
</div>
<div class="panel-columnas">
  <section class="tarjeta"><h2>Flujo mensual de circulación bibliográfica</h2><p class="sub">Préstamos y devoluciones durante <?= (int)$panel['anio'] ?></p><div class="leyenda" style="margin-top:16px"><span><i></i>Préstamos</span><span><i></i>Devoluciones</span></div>
  <div class="grafico-barras" role="img" aria-label="Gráfico de préstamos y devoluciones mensuales. Detalle numérico en la tabla siguiente."><?php for ($i = 1; $i <= 12; $i++): ?><div class="barra-grupo" title="<?= $nombresMes[$i - 1] ?>: <?= (int)($prestamosMes[$i] ?? 0) ?> préstamos, <?= (int)($devolucionesMes[$i] ?? 0) ?> devoluciones"><i style="height:<?= round(($prestamosMes[$i] ?? 0) / $maximo * 100) ?>%"></i><i style="height:<?= round(($devolucionesMes[$i] ?? 0) / $maximo * 100) ?>%"></i><small><?= $nombresMes[$i - 1] ?></small></div><?php endfor; ?></div>
  <details><summary>Ver datos de circulación</summary><div class="tabla-envoltura"><table class="tabla"><thead><tr><th>Mes</th><th>Préstamos</th><th>Devoluciones</th></tr></thead><tbody><?php for ($i = 1; $i <= 12; $i++): ?><tr><td><?= $nombresMes[$i - 1] ?></td><td><?= (int)($prestamosMes[$i] ?? 0) ?></td><td><?= (int)($devolucionesMes[$i] ?? 0) ?></td></tr><?php endfor; ?></tbody></table></div></details>
  </section>
  <aside class="tarjeta"><h2>Distribución por áreas</h2><p class="sub">Títulos del catálogo activo</p><?php foreach ($areas as $a): ?><div class="area-barra"><div><span><?= $v->e($a['area']) ?></span><strong><?= (int)$a['n'] ?></strong></div><progress value="<?= (int)$a['n'] ?>" max="<?= max(1, (int)$inventario['titulos']) ?>" aria-label="<?= $v->e($a['area']) ?>: <?= (int)$a['n'] ?> títulos"></progress></div><?php endforeach; ?><a class="enlace-sec" href="<?= $v->e($v->url('catalogo')) ?>">Ver catálogo completo <?= $v->icono('arrow') ?></a></aside>
</div>
<div class="panel-columnas">
  <section class="tarjeta"><div class="seccion-titulo" style="margin-top:0"><h2>Préstamos en seguimiento</h2><a class="btn btn-chico" href="<?= $v->e($v->url('prestamos')) ?>">Ver todos</a></div><?php if (!$seguimiento): ?><p class="vacio">No hay préstamos activos.</p><?php else: ?><div class="tabla-envoltura"><table class="tabla"><thead><tr><th>Lector</th><th>Material</th><th>Vencimiento</th><th>Estado</th><th>Acción</th></tr></thead><tbody><?php foreach ($seguimiento as $r): ?><tr><td><strong><?= $v->e($v->nombreCompleto($r)) ?></strong><br><small><?= $v->e(trim(($r['grado'] ?? '') . ' ' . ($r['seccion'] ?? ''))) ?></small></td><td><?= $v->e($r['titulo']) ?><br><small><?= $v->e($r['codigo']) ?></small></td><td><?= $v->fechaEs($r['fecha_vencimiento']) ?></td><td><?= $v->estadoPrestamoHtml($r) ?></td><td class="acciones-fila"><a class="btn btn-chico" href="<?= $v->e($v->url('devolucion', ['id' => $r['id']])) ?>">Recibir</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
  <aside class="tarjeta"><h2><?= $v->icono('shelf') ?> Escasez de ejemplares</h2><p class="sub">Materiales con uno o ningún ejemplar disponible.</p><?php if (!$escasos): ?><p class="vacio">No hay materiales con stock crítico.</p><?php endif; ?><?php foreach ($escasos as $m): ?><div class="area-barra"><strong><?= $v->e($m['titulo']) ?></strong><div style="margin-top:6px"><?= $v->disponibilidadHtml($m) ?><a href="<?= $v->e($v->url('material_ver', ['id' => $m['id']])) ?>">Ver ficha</a></div></div><?php endforeach; ?></aside>
</div>

<?php else:
    $conteo = $panel['conteo'];
?>
<?= $v->encabezado('Panel de administración', 'Cuentas, roles y padrón de la comunidad educativa.') ?>
<div class="metricas"><?php foreach (PoliticaPermisos::ROLES as $rol => $nombre) echo $v->metrica($nombre, (int)($conteo[$rol] ?? 0), 'Cuentas activas', 'users'); ?></div>
<div class="accesos"><?php foreach ($accesos as [$pag, $tit, $perm, $ico, $desc]): if (!$v->puede($u, $perm)) continue; ?><a class="acceso" href="<?= $v->e($v->url($pag)) ?>"><span class="acceso-ico"><?= $v->icono($ico) ?></span><span><strong><?= $v->e($tit) ?></strong><small><?= $v->e($desc) ?></small></span></a><?php endforeach; ?><a class="acceso" href="<?= $v->e($v->url('roles')) ?>"><span class="acceso-ico"><?= $v->icono('shield') ?></span><span><strong>Roles y permisos</strong><small>Consulta las funciones asignadas a cada perfil.</small></span></a></div>
<section class="tarjeta" style="margin-top:24px"><h2><?= $v->icono('shield') ?> Administración de la comunidad escolar</h2><p class="sub">Gestiona las cuentas desde Usuarios, actualiza el padrón del periodo académico y revisa los permisos de cada rol.</p><div class="bienvenida-links"><a class="btn" href="<?= $v->e($v->url('usuarios')) ?>">Gestionar usuarios</a><a class="btn" href="<?= $v->e($v->url('padron')) ?>">Actualizar padrón anual</a><a class="btn" href="<?= $v->e($v->url('roles')) ?>">Consultar permisos</a></div></section>
<?php endif; ?>
