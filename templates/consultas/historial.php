<?= $v->encabezado('Historial de préstamos y devoluciones', $total . ' registro(s)') ?>
<form method="get" class="buscador tarjeta" action="index.php">
  <input type="hidden" name="p" value="historial">
  <div class="fila-busqueda">
    <input type="search" name="q" value="<?= $v->e($texto) ?>" placeholder="Lector (DNI o nombre), código o título…">
    <select name="estado"><?php foreach ($estados as $k => $etq): ?><option value="<?= $v->e($k) ?>" <?= $k === $estado ? 'selected' : '' ?>><?= $v->e($etq) ?></option><?php endforeach; ?></select>
  </div>
  <div class="filtros">
    <label class="en-linea">Prestado desde <input type="date" name="desde" value="<?= $v->e($desde) ?>"></label>
    <label class="en-linea">hasta <input type="date" name="hasta" value="<?= $v->e($hasta) ?>"></label>
    <button class="btn btn-primario">Filtrar</button>
  </div>
</form>
<?php if (!$lista): ?><div class="vacio">Sin registros.</div><?php else: ?>
<div class="tabla-envoltura"><table class="tabla">
  <thead><tr><th>Lector</th><th>Material</th><th>Préstamo</th><th>Vencimiento</th><th>Devolución</th><th>Estado</th></tr></thead>
  <tbody><?php foreach ($lista as $r): ?>
    <tr>
      <td><?= $v->e($v->nombreCompleto($r)) ?><br><small>DNI <?= $v->e($r['dni']) ?></small></td>
      <td><span class="mono"><?= $v->e($r['codigo']) ?></span><br><small><?= $v->e($r['titulo']) ?></small></td>
      <td><?= $v->fechaEs($r['fecha_prestamo'], true) ?><br><small>por <?= $v->e($r['registro']) ?></small></td>
      <td><?= $v->fechaEs($r['fecha_vencimiento']) ?><?= $r['renovaciones'] ? '<br><small>' . (int)$r['renovaciones'] . ' renovación(es)</small>' : '' ?></td>
      <td><?php if ($r['fecha_devolucion']): ?><?= $v->fechaEs($r['fecha_devolucion'], true) ?><br><small>por <?= $v->e($r['recepcion']) ?><?= $r['condicion_devolucion'] === 'deteriorado' ? ' · deteriorado' : '' ?></small><?php else: ?>—<?php endif; ?></td>
      <td><?= $v->estadoPrestamoHtml($r) ?></td>
    </tr>
  <?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
<?= $v->enlacesPaginacion($total, $limite, $pag, 'historial', array_filter(['q' => $texto, 'estado' => $estado, 'desde' => $desde, 'hasta' => $hasta])) ?>
