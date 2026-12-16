<?= $v->encabezado('Préstamos anuales', $total . ' libro(s) registrado(s)',
    '<a class="btn" href="' . $v->e($v->url('textos_anuales')) . '">Gestionar textos</a> '
    . '<a class="btn" href="' . $v->e($v->url('reglas') . '#condiciones-generales') . '">Fecha límite general</a> '
    . '<a class="btn btn-primario" href="' . $v->e($v->url('prestamo_anual')) . '">+ Asignar libros</a>') ?>
<form method="get" class="tarjeta formulario" action="index.php">
  <input type="hidden" name="p" value="prestamos_anuales">
  <div class="rejilla-form">
    <label>Año<input type="number" name="anio" min="1000" max="9999" value="<?= (int)$anio ?>" required></label>
    <label>DNI, apellidos o código<input type="search" name="q" value="<?= $v->e($texto) ?>"></label>
    <label>Estado
      <select name="estado"><?php foreach ($estados as $clave => $etiqueta): ?>
        <option value="<?= $v->e($clave) ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= $v->e($etiqueta) ?></option>
      <?php endforeach; ?></select>
    </label>
  </div>
  <button class="btn btn-primario">Filtrar</button>
</form>
<?php if (!$lista): ?>
  <div class="vacio">No hay préstamos anuales para estos filtros.</div>
<?php else: ?>
<div class="tabla-envoltura"><table class="tabla">
  <thead><tr><th>Estudiante</th><th>Texto escolar</th><th>Entrega</th><th>Fecha límite</th><th>Devolución</th>
    <th>Estado y condición</th><th>Registrado por</th><th>Acción</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): ?>
    <tr>
      <td><strong><?= $v->e($r['apellidos'] . ', ' . $r['nombres']) ?></strong><br><small>DNI <?= $v->e($r['dni']) ?> · <?= $v->e(trim(($r['grado'] ?? '') . ' ' . ($r['seccion'] ?? ''))) ?></small></td>
      <td><strong><?= $v->e($r['asignatura']) ?></strong><br><?= $v->e($r['titulo']) ?><br><small><?= $v->e($r['codigo']) ?></small></td>
      <td><?php if ($r['id']): ?>
        <span class="estado est-verde">Completada</span><br><?= $v->fechaEs($r['fecha_prestamo']) ?>
      <?php else: ?><span class="estado est-ambar">Pendiente</span><?php endif; ?></td>
      <td><?= $v->fechaEs($r['fecha_limite']) ?></td>
      <td><?= $r['estado'] === 'devuelto' ? $v->fechaEs($r['fecha_devolucion']) : '—' ?></td>
      <td><?= $r['id'] ? $v->estadoPrestamoHtml($r) : '—' ?>
        <?php if ($r['condicion_devolucion']): ?><br><small><?= $r['condicion_devolucion'] === 'bueno' ? 'Buen estado' : 'Deteriorado' ?></small><?php endif; ?>
        <?php if (in_array($r['estado'], ['perdido', 'repuesto'], true)): ?><br><small>Pérdida registrada el <?= $v->fechaEs($r['fecha_devolucion']) ?></small><?php endif; ?>
        <?php if ($r['fecha_reposicion']): ?><br><small>Repuesto el <?= $v->fechaEs($r['fecha_reposicion']) ?></small><?php endif; ?>
        <?php if ($r['nota']): ?><br><small><?= $v->e($r['nota']) ?></small><?php endif; ?>
      </td>
      <td><?= $v->e($r['responsable']) ?><?php if ($r['receptor']): ?><br><small>Cierre: <?= $v->e($r['receptor']) ?></small><?php endif; ?></td>
      <td>
        <?php if (!$r['id']): ?>
          <a class="btn btn-chico btn-primario" href="<?= $v->e($v->url('entrega_anual', ['id' => $r['asignacion_id']])) ?>">Confirmar entrega</a>
        <?php elseif ($r['estado'] === 'activo'): ?>
          <a class="btn btn-chico btn-primario" href="<?= $v->e($v->url('devolucion', ['id' => $r['id']])) ?>">Recibir</a>
        <?php elseif ($r['estado'] === 'perdido'): ?>
          <a class="btn btn-chico" href="<?= $v->e($v->url('reposicion', ['id' => $r['id']])) ?>">Registrar reposición</a>
        <?php endif; ?>
        <?php if (!$r['id'] || in_array($r['estado'], ['activo', 'devuelto'], true)): ?>
          <a class="btn btn-chico" href="<?= $v->e($v->url('fecha_anual', ['id' => $r['asignacion_id']])) ?>">
            <?= $r['estado'] === 'devuelto' ? 'Corregir fecha de devolución' : 'Editar fecha límite' ?>
          </a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?= $v->enlacesPaginacion($total, $limite, $pag, 'prestamos_anuales', ['anio' => $anio, 'q' => $texto, 'estado' => $estado]) ?>
