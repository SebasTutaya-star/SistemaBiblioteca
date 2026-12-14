<?php
$id = (int)(g('id') ?: p('id'));
$sqlAsignacion = 'SELECT x.*, m.titulo, u.dni
                  FROM asignaciones_anuales x JOIN materiales m ON m.id = x.material_id
                  JOIN usuarios u ON u.id = x.lector_id WHERE x.id = ?';
$sqlPrestamo = 'SELECT p.id, p.estado, p.fecha_prestamo, p.fecha_vencimiento, p.fecha_devolucion
                FROM prestamos_anuales a JOIN prestamos p ON p.id = a.prestamo_id
                WHERE a.lector_id = ? AND a.anio = ? AND a.asignatura = ?';
$pdo = db();
if (es_post()) {
    csrf_verificar();
    $pdo->beginTransaction();
}
$bloqueo = es_post() ? ' FOR UPDATE' : '';
$asignacion = fila($sqlAsignacion . $bloqueo, [$id]);
$prestamo = $asignacion ? fila($sqlPrestamo . $bloqueo,
    [$asignacion['lector_id'], $asignacion['anio'], $asignacion['asignatura']]) : null;
$estado = $prestamo['estado'] ?? 'pendiente';
if (!$asignacion || !in_array($estado, ['pendiente', 'activo', 'devuelto'], true)) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', 'La fecha de esta asignación no está disponible para edición.');
    redirigir('prestamos_anuales');
}
$real = $estado === 'devuelto';
$etiqueta = $real ? 'Fecha real de devolución' : 'Fecha límite de devolución';
$minimo = $prestamo ? substr($prestamo['fecha_prestamo'], 0, 10) : $asignacion['anio'] . '-01-01';
$registrada = $real ? substr((string)$prestamo['fecha_devolucion'], 0, 10)
    : ($prestamo['fecha_vencimiento'] ?? $asignacion['fecha_limite']);
$fecha = es_post() ? p('fecha') : $registrada;
$filtros = ['anio' => $asignacion['anio'], 'q' => $asignacion['dni']];
$error = '';
if (es_post()) {
    if (p('estado') !== $estado) {
        $pdo->rollBack();
        flash('error', 'El préstamo cambió de estado. Revise la fecha antes de volver a guardar.');
        redirigir('fecha_anual', ['id' => $id]);
    } elseif (!fecha_valida($fecha) || $fecha < $minimo || ($real && $fecha > hoy())) {
        $error = $real ? 'Indique una fecha entre la entrega del libro y hoy.'
            : 'Indique una fecha límite igual o posterior a ' . fecha_es($minimo) . '.';
        $pdo->rollBack();
    } else {
        if ($real) {
            q('UPDATE prestamos SET fecha_devolucion = TIMESTAMP(?, COALESCE(TIME(fecha_devolucion), ?)) WHERE id = ?',
                [$fecha, '00:00:00', $prestamo['id']]);
        } else {
            q('UPDATE asignaciones_anuales SET fecha_limite = ? WHERE id = ?', [$fecha, $id]);
            if ($prestamo) {
                q('UPDATE prestamos SET fecha_vencimiento = ? WHERE id = ?', [$fecha, $prestamo['id']]);
            }
        }
        $pdo->commit();
        flash('ok', $etiqueta . ' actualizada al ' . fecha_es($fecha) . '.');
        redirigir('prestamos_anuales', $filtros);
    }
}
pagina_inicio('Editar fecha de devolución', 'prestamos_anuales');
encabezado($etiqueta, $asignacion['titulo'],
    '<a class="btn" href="' . e(url('prestamos_anuales', $filtros)) . '">‹ Préstamos anuales</a>');
?>
<?php if ($error !== ''): ?><p class="aviso aviso-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= e(url('fecha_anual')) ?>">
  <?= csrf_campo() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <input type="hidden" name="estado" value="<?= e($estado) ?>">
  <label><?= e($etiqueta) ?>
    <input type="date" name="fecha" value="<?= e($fecha) ?>" min="<?= e($minimo) ?>" <?= $real ? 'max="' . hoy() . '"' : '' ?> required>
  </label>
  <button class="btn btn-primario">Guardar cambios</button>
</form>
<?php pagina_fin();
