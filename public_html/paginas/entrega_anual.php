<?php
$id = (int)(g('id') ?: p('id'));
$datos = static function (string $bloqueo = '') use ($id): ?array {
    return fila("SELECT x.*, m.titulo, u.dni, u.nombres, u.apellidos, u.grado, u.seccion,
                        u.activo AS lector_activo, u.rol, u.tipo_lector
                 FROM asignaciones_anuales x JOIN usuarios u ON u.id = x.lector_id
                 JOIN materiales m ON m.id = x.material_id WHERE x.id = ? $bloqueo", [$id]);
};
$asignacion = $datos();
if (!$asignacion) {
    flash('error', 'No se encontró la asignación.');
    redirigir('prestamos_anuales');
}
$filtros = ['anio' => $asignacion['anio'], 'q' => $asignacion['dni']];
$fecha = es_post() ? p('fecha_entrega') : hoy();
$error = '';
if (es_post()) {
    csrf_verificar();
    if (!fecha_valida($fecha) || $fecha > hoy() || $fecha < $asignacion['anio'] . '-01-01') {
        $error = 'Indique una fecha de entrega desde el inicio del año asignado hasta hoy.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $a = $datos('FOR UPDATE');
            if (valor('SELECT prestamo_id FROM prestamos_anuales WHERE lector_id = ? AND anio = ? AND asignatura = ?',
                      [$a['lector_id'], $a['anio'], $a['asignatura']])) {
                throw new DomainException('Esta entrega ya está completada.');
            }
            if (!$a['lector_activo'] || $a['rol'] !== 'lector' || $a['tipo_lector'] !== 'estudiante') {
                throw new DomainException('El estudiante debe estar activo en el padrón para recibir el libro.');
            }
            $m = material_por_id((int)$a['material_id']);
            if (!$m['activo'] || (int)$m['disponibles'] < 1) {
                throw new DomainException('El título no está disponible. La entrega sigue pendiente.');
            }
            q('INSERT INTO prestamos (material_id, lector_id, fecha_prestamo, fecha_vencimiento, registrado_por,
               aviso_unico_ejemplar, observacion) VALUES (?, ?, ?, ?, ?, ?, ?)',
              [$a['material_id'], $a['lector_id'], $fecha . ($fecha === hoy() ? ' ' . date('H:i:s') : ' 00:00:00'),
               $a['fecha_limite'], usuario()['id'], (int)$m['disponibles'] === 1 ? 1 : 0, $a['observacion']]);
            q('INSERT INTO prestamos_anuales (prestamo_id, lector_id, anio, asignatura, dni, nombres, apellidos, grado, seccion)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
              [$pdo->lastInsertId(), $a['lector_id'], $a['anio'], $a['asignatura'], $a['dni'],
               $a['nombres'], $a['apellidos'], $a['grado'], $a['seccion']]);
            $pdo->commit();
            flash('ok', 'Entrega completada: ' . $a['titulo'] . '.');
            redirigir('prestamos_anuales', $filtros);
        } catch (DomainException $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
pagina_inicio('Confirmar entrega', 'prestamos_anuales');
encabezado('Confirmar entrega', $asignacion['titulo'] . ' · ' . nombre_completo($asignacion),
    '<a class="btn" href="' . e(url('prestamos_anuales', $filtros)) . '">‹ Préstamos anuales</a>');
?>
<?php if ($error !== ''): ?><p class="aviso aviso-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= e(url('entrega_anual')) ?>">
  <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>">
  <p>Fecha límite de devolución: <?= fecha_es($asignacion['fecha_limite']) ?></p>
  <label>Fecha real de entrega
    <input type="date" name="fecha_entrega" min="<?= (int)$asignacion['anio'] ?>-01-01" max="<?= hoy() ?>" value="<?= e($fecha) ?>" required>
  </label>
  <button class="btn btn-primario">Marcar como entregado</button>
</form>
<?php pagina_fin();
