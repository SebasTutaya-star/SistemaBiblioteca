<?php
$anio = (int)g('anio', date('Y'));
$texto = g('q');
$estado = g('estado', 'todos');
$estados = ['todos' => 'Todos', 'pendiente' => 'Entregas pendientes', 'completado' => 'Entregas completadas',
            'activo' => 'Activos', 'vencido' => 'Vencidos',
            'devuelto' => 'Devueltos', 'perdido' => 'Perdidos', 'repuesto' => 'Repuestos'];
if (!isset($estados[$estado])) $estado = 'todos';
$where = ['x.anio = ?'];
$params = [$anio];
if ($estado === 'pendiente') {
    $where[] = 'p.id IS NULL';
} elseif ($estado === 'completado') {
    $where[] = 'p.id IS NOT NULL';
} elseif ($estado === 'vencido') {
    $where[] = "p.estado = 'activo' AND p.fecha_vencimiento < CURDATE()";
} elseif ($estado === 'activo') {
    $where[] = "p.estado = 'activo' AND p.fecha_vencimiento >= CURDATE()";
} elseif ($estado !== 'todos') {
    $where[] = 'p.estado = ?';
    $params[] = $estado;
}
if ($texto !== '') {
    $where[] = "(COALESCE(a.dni, u.dni) LIKE ?
                  OR CONCAT(COALESCE(a.apellidos, u.apellidos), ' ', COALESCE(a.nombres, u.nombres)) LIKE ?
                  OR CONCAT(COALESCE(a.nombres, u.nombres), ' ', COALESCE(a.apellidos, u.apellidos)) LIKE ?
                  OR m.codigo LIKE ?)";
    array_push($params, ...array_fill(0, 4, "%$texto%"));
}
$sql = "FROM asignaciones_anuales x
        JOIN usuarios u ON u.id = x.lector_id
        JOIN materiales m ON m.id = x.material_id
        LEFT JOIN prestamos_anuales a ON a.lector_id = x.lector_id AND a.anio = x.anio AND a.asignatura = x.asignatura
        LEFT JOIN prestamos p ON p.id = a.prestamo_id
        LEFT JOIN asignaturas_anuales s ON s.clave = x.asignatura
        JOIN usuarios r ON r.id = COALESCE(p.registrado_por, x.asignado_por)
        LEFT JOIN usuarios d ON d.id = p.recibido_por
        WHERE " . implode(' AND ', $where);
$total = (int)valor("SELECT COUNT(*) $sql", $params);
[$offset, $limite, $pag] = paginacion(30);
$lista = filas("SELECT p.*, x.id AS asignacion_id, COALESCE(a.dni, u.dni) AS dni,
                       COALESCE(a.nombres, u.nombres) AS nombres, COALESCE(a.apellidos, u.apellidos) AS apellidos,
                       IF(p.id IS NULL, u.grado, a.grado) AS grado, IF(p.id IS NULL, u.seccion, a.seccion) AS seccion,
                       COALESCE(s.nombre, x.asignatura) AS asignatura, COALESCE(p.fecha_vencimiento, x.fecha_limite) AS fecha_limite,
                       COALESCE(p.observacion, x.observacion) AS nota,
                       m.titulo, m.codigo, CONCAT(r.nombres, ' ', r.apellidos) AS responsable,
                       CONCAT(d.nombres, ' ', d.apellidos) AS receptor
                $sql ORDER BY apellidos, nombres, x.lector_id, asignatura, x.id LIMIT $limite OFFSET $offset", $params);
pagina_inicio('Préstamos anuales', 'prestamos_anuales');
encabezado('Préstamos anuales', $total . ' libro(s) registrado(s)',
    '<a class="btn" href="' . e(url('textos_anuales')) . '">Gestionar textos</a> '
    . '<a class="btn" href="' . e(url('reglas') . '#condiciones-generales') . '">Fecha límite general</a> '
    . '<a class="btn btn-primario" href="' . e(url('prestamo_anual')) . '">+ Asignar libros</a>');
?>
<form method="get" class="tarjeta formulario" action="index.php">
  <input type="hidden" name="p" value="prestamos_anuales">
  <div class="rejilla-form">
    <label>Año<input type="number" name="anio" min="1000" max="9999" value="<?= $anio ?>" required></label>
    <label>DNI, apellidos o código<input type="search" name="q" value="<?= e($texto) ?>"></label>
    <label>Estado
      <select name="estado"><?php foreach ($estados as $clave => $etiqueta): ?>
        <option value="<?= e($clave) ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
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
      <td><strong><?= e($r['apellidos'] . ', ' . $r['nombres']) ?></strong><br><small>DNI <?= e($r['dni']) ?> · <?= e(trim($r['grado'] . ' ' . $r['seccion'])) ?></small></td>
      <td><strong><?= e($r['asignatura']) ?></strong><br><?= e($r['titulo']) ?><br><small><?= e($r['codigo']) ?></small></td>
      <td><?php if ($r['id']): ?>
        <span class="estado est-verde">Completada</span><br><?= fecha_es($r['fecha_prestamo']) ?>
      <?php else: ?><span class="estado est-ambar">Pendiente</span><?php endif; ?></td>
      <td><?= fecha_es($r['fecha_limite']) ?></td>
      <td><?= $r['estado'] === 'devuelto' ? fecha_es($r['fecha_devolucion']) : '—' ?></td>
      <td><?= $r['id'] ? estado_prestamo_html($r) : '—' ?>
        <?php if ($r['condicion_devolucion']): ?><br><small><?= $r['condicion_devolucion'] === 'bueno' ? 'Buen estado' : 'Deteriorado' ?></small><?php endif; ?>
        <?php if (in_array($r['estado'], ['perdido', 'repuesto'], true)): ?><br><small>Pérdida registrada el <?= fecha_es($r['fecha_devolucion']) ?></small><?php endif; ?>
        <?php if ($r['fecha_reposicion']): ?><br><small>Repuesto el <?= fecha_es($r['fecha_reposicion']) ?></small><?php endif; ?>
        <?php if ($r['nota']): ?><br><small><?= e($r['nota']) ?></small><?php endif; ?>
      </td>
      <td><?= e($r['responsable']) ?><?php if ($r['receptor']): ?><br><small>Cierre: <?= e($r['receptor']) ?></small><?php endif; ?></td>
      <td>
        <?php if (!$r['id']): ?>
          <a class="btn btn-chico btn-primario" href="<?= e(url('entrega_anual', ['id' => $r['asignacion_id']])) ?>">Confirmar entrega</a>
        <?php elseif ($r['estado'] === 'activo'): ?>
          <a class="btn btn-chico btn-primario" href="<?= e(url('devolucion', ['id' => $r['id']])) ?>">Recibir</a>
        <?php elseif ($r['estado'] === 'perdido'): ?>
          <a class="btn btn-chico" href="<?= e(url('reposicion', ['id' => $r['id']])) ?>">Registrar reposición</a>
        <?php endif; ?>
        <?php if (!$r['id'] || in_array($r['estado'], ['activo', 'devuelto'], true)): ?>
          <a class="btn btn-chico" href="<?= e(url('fecha_anual', ['id' => $r['asignacion_id']])) ?>">
            <?= $r['estado'] === 'devuelto' ? 'Corregir fecha de devolución' : 'Editar fecha límite' ?>
          </a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?= enlaces_paginacion($total, $limite, $pag, 'prestamos_anuales', ['anio' => $anio, 'q' => $texto, 'estado' => $estado]) ?>
<?php pagina_fin();
