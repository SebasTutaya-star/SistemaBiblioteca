<?= $v->encabezado('Alertas y notificaciones', 'Actualizado al ' . $v->fechaEs($actualizado, true)) ?>
<div class="metricas">
  <?= $v->metrica('Préstamos vencidos', count($vencidos), 'Requieren regularización', 'bell', 'roja') ?>
  <?= $v->metrica('Próximos vencimientos', count($proximos), 'Dentro del plazo de aviso', 'clock', 'naranja') ?>
  <?= $v->metrica('Lectores con pendientes', count($pendientes), 'Materiales por devolver', 'users') ?>
  <?= $v->metrica('Anticipación de alertas', $dias . ' días', 'Configuración vigente', 'calendar') ?>
</div>
<nav class="tabs" aria-label="Tipos de alerta"><a href="#alertas-vencidos">Vencidos</a><a href="#alertas-proximos">Próximos a vencer</a><a href="#alertas-pendientes">Lectores con pendientes</a></nav>
<?php foreach ([['alertas-vencidos', 'borde-rojo', 'Préstamos vencidos', $vencidos], ['alertas-proximos', 'borde-ambar', 'Próximos a vencer (hoy y ' . (int)$dias . ' día(s) siguientes)', $proximos]] as [$secId, $secClase, $secTitulo, $secFilas]): ?>
<section class="tarjeta <?= $secClase ?>" id="<?= $secId ?>">
  <h2><?= $v->e($secTitulo) ?> <span class="contador"><?= count($secFilas) ?></span></h2>
  <?php if (!$secFilas): ?><p class="vacio">Nada pendiente.</p><?php else: ?>
  <div class="tabla-envoltura"><table class="tabla"><thead><tr><th>Lector</th><th>Grado / sección</th><th>Material</th><th>Devolver hasta</th><th>Estado</th><th></th></tr></thead><tbody>
  <?php foreach ($secFilas as $r): ?>
    <tr><td><strong><?= $v->e($v->nombreCompleto($r)) ?></strong><br><small>DNI <?= $v->e($r['dni']) ?></small></td>
      <td><?= $r['grado'] ? $v->e($r['grado'] . ' ' . $r['seccion']) : $v->e(ucfirst((string)$r['tipo_lector'])) ?></td>
      <td><span class="mono"><?= $v->e($r['codigo']) ?></span><br><small><?= $v->e($r['titulo']) ?></small></td>
      <td><?= $v->fechaEs($r['fecha_vencimiento']) ?></td><td><?= $v->estadoPrestamoHtml($r) ?></td>
      <td class="acciones-fila"><a class="btn btn-chico" href="<?= $v->e($v->url('devolucion', ['id' => $r['id']])) ?>">Devolver</a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<section class="tarjeta" id="alertas-pendientes">
  <h2>Lectores con materiales pendientes de devolución <span class="contador"><?= count($pendientes) ?></span></h2>
  <?php if (!$pendientes): ?><p class="vacio">Ningún lector tiene materiales pendientes.</p><?php else: ?>
  <div class="tabla-envoltura"><table class="tabla">
    <thead><tr><th>Lector</th><th>Grado / sección</th><th class="num">En préstamo</th><th class="num">Vencidos</th><th class="num">Perdidos</th><th>Materiales</th></tr></thead>
    <tbody><?php foreach ($pendientes as $r): ?>
      <tr><td><strong><?= $v->e($v->nombreCompleto($r)) ?></strong><br><small>DNI <?= $v->e($r['dni']) ?></small></td>
          <td><?= $r['grado'] ? $v->e($r['grado'] . ' ' . $r['seccion']) : $v->e(ucfirst((string)$r['tipo_lector'])) ?></td>
          <td class="num"><?= (int)$r['activos'] ?></td>
          <td class="num"><?= $r['vencidos'] ? '<span class="estado est-rojo">' . (int)$r['vencidos'] . '</span>' : '0' ?></td>
          <td class="num"><?= $r['perdidos'] ? '<span class="estado est-rojo">' . (int)$r['perdidos'] . '</span>' : '0' ?></td>
          <td><small><?= $v->e($r['materiales']) ?></small></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
