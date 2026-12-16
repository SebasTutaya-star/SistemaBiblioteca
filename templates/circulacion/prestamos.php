<?= $v->encabezado('Control de Préstamos', 'Gestión de circulación · ' . $total . ' registro(s)', '<a class="btn btn-primario" href="' . $v->e($v->url('prestamo_nuevo')) . '">+ Nuevo préstamo</a>') ?>
<nav class="tabs" aria-label="Filtrar préstamos"><?php foreach ($filtros as $k => $etq): ?><a class="<?= $filtro === $k ? 'activo' : '' ?>" href="<?= $v->e($v->url('prestamos', array_filter(['filtro' => $k, 'q' => $texto]))) ?>" <?= $filtro === $k ? 'aria-current="page"' : '' ?>><?= $v->e($etq) ?></a><?php endforeach; ?></nav>
<form method="get" class="buscador tarjeta" action="index.php">
  <input type="hidden" name="p" value="prestamos">
  <div class="fila-busqueda">
    <input type="search" name="q" value="<?= $v->e($texto) ?>" placeholder="Lector (DNI o nombre), código o título…">
    <select name="filtro"><?php foreach ($filtros as $k => $etq): ?><option value="<?= $v->e($k) ?>" <?= $k === $filtro ? 'selected' : '' ?>><?= $v->e($etq) ?></option><?php endforeach; ?></select>
    <button class="btn btn-primario">Filtrar</button>
  </div>
</form>
<?php if (!$lista): ?>
  <div class="vacio">No hay préstamos con ese criterio.</div>
<?php else: ?>
<div class="tabla-envoltura"><table class="tabla">
  <thead><tr><th>Lector</th><th>Material</th><th>Prestado</th><th>Devolver hasta</th><th>Estado</th><th>Registrado por</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): ?>
    <tr>
      <td><strong><?= $v->e($v->nombreCompleto($r)) ?></strong><br><small>DNI <?= $v->e($r['dni']) ?><?= $r['grado'] ? ' · ' . $v->e($r['grado'] . ' ' . $r['seccion']) : ' · ' . $v->e(ucfirst((string)$r['tipo_lector'])) ?></small></td>
      <td><span class="mono"><?= $v->e($r['codigo']) ?></span><br><small><?= $v->e($r['titulo']) ?></small></td>
      <td><?= $v->fechaEs($r['fecha_prestamo'], true) ?></td>
      <td><?= $v->fechaEs($r['fecha_vencimiento']) ?><?= $r['renovaciones'] ? '<br><small>Renovado ' . (int)$r['renovaciones'] . ' vez/veces</small>' : '' ?></td>
      <td><?= $v->estadoPrestamoHtml($r) ?></td>
      <td><small><?= $v->e($r['r_nombres'] . ' ' . $r['r_apellidos']) ?></small></td>
      <td class="acciones-fila">
        <?php if ($r['estado'] === 'activo'): ?>
          <a class="btn btn-chico btn-primario" href="<?= $v->e($v->url('devolucion', ['id' => $r['id']])) ?>">Devolver</a>
          <?php if ($v->puede($usuario, 'prestamos.renovar')): ?><a class="btn btn-chico" href="<?= $v->e($v->url('renovacion', ['id' => $r['id']])) ?>">Renovar</a><?php endif; ?>
        <?php else: ?>
          <a class="btn btn-chico btn-primario" href="<?= $v->e($v->url('reposicion', ['id' => $r['id']])) ?>">Registrar reposición</a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?= $v->enlacesPaginacion($total, $limite, $pag, 'prestamos', array_filter(['q' => $texto, 'filtro' => $filtro])) ?>
