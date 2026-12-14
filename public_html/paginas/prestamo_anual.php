<?php
$asignaturas = array_column(filas('SELECT clave, nombre FROM asignaturas_anuales WHERE activo = 1 ORDER BY nombre'), 'nombre', 'clave');
$lectorId = (int)p('lector_id');
$cierre = (string)conf('fin_periodo_academico', '');
$observacion = mb_substr(p('observacion'), 0, 255);
$seleccion = $_POST['textos'] ?? [];
$ids = is_array($seleccion) ? array_filter(array_map(
    static fn($id) => is_scalar($id) ? (int)$id : 0, $seleccion
)) : [];
$error = '';

if (es_post()) {
    csrf_verificar();
    $pdo = db();
    $pdo->beginTransaction();
    $cierre = (string)valor("SELECT valor FROM configuracion WHERE clave = 'fin_periodo_academico' FOR UPDATE");
    if (!fecha_valida($cierre)) {
        $error = 'Configure una fecha límite válida en Reglas de préstamo antes de asignar libros.';
    } elseif (!$ids) {
        $error = 'Seleccione al menos un texto escolar.';
    } else {
        $lector = fila("SELECT id, dni FROM usuarios WHERE id = ? AND rol = 'lector'
                        AND tipo_lector = 'estudiante' AND activo = 1", [$lectorId]);
        if (!$lector) {
            $error = 'Seleccione un estudiante activo del padrón.';
        } else {
            $anio = (int)substr($cierre, 0, 4);
            $guardados = 0;
            foreach ($ids as $clave => $materialId) {
                $total = q('INSERT INTO asignaciones_anuales
                            (lector_id, anio, asignatura, material_id, fecha_limite, observacion, asignado_por)
                            SELECT ?, ?, a.clave, m.id, ?, ?, ?
                            FROM asignaturas_anuales a JOIN materiales m ON m.area = a.nombre
                            JOIN tipos_material t ON t.id = m.tipo_material_id
                            WHERE a.clave = ? AND a.activo = 1 AND m.id = ? AND m.activo = 1
                              AND t.activo = 1 AND t.hasta_fin_periodo = 1
                            ON DUPLICATE KEY UPDATE id = asignaciones_anuales.id',
                    [$lectorId, $anio, $cierre, $observacion ?: null, usuario()['id'], $clave, $materialId])->rowCount();
                $guardados += $total;
                if (!$total) {
                    flash('error', ($asignaturas[$clave] ?? 'Asignatura') . ': revise si el texto sigue habilitado o ya está asignado para este año.');
                }
            }
            $pdo->commit();
            if ($guardados) flash('ok', $guardados . ' libro(s) asignado(s) con entrega pendiente.');
            redirigir('prestamos_anuales', ['anio' => $anio, 'q' => $lector['dni']]);
        }
    }
    $pdo->rollBack();
}

$lector = $lectorId ? fila("SELECT nombres, apellidos, dni FROM usuarios WHERE id = ?
                           AND rol = 'lector' AND tipo_lector = 'estudiante' AND activo = 1", [$lectorId]) : null;
$materiales = [];
foreach ($asignaturas as $clave => $nombre) {
    $materiales[$clave] = filas(sql_materiales() . ' WHERE m.activo = 1 AND t.activo = 1
                               AND t.hasta_fin_periodo = 1 AND m.area = ? ORDER BY m.titulo', [$nombre]);
}
pagina_inicio('Asignar textos anuales', 'prestamos_anuales');
encabezado('Asignar textos anuales', 'Seleccione los libros del estudiante. Podrá confirmar cada entrega por separado.',
    '<a class="btn" href="' . e(url('prestamos_anuales')) . '">‹ Préstamos anuales</a>');
?>
<?php if ($error !== ''): ?><p class="aviso aviso-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= e(url('prestamo_anual')) ?>">
  <?= csrf_campo() ?>
  <div class="selector" data-tipo="estudiante">
    <label>Estudiante (DNI o apellidos)
      <input type="search" class="selector-buscar" autocomplete="off" required
             value="<?= $lector ? e(nombre_completo($lector) . ' · DNI ' . $lector['dni']) : '' ?>">
    </label>
    <input type="hidden" name="lector_id" class="selector-id" value="<?= $lectorId ?: '' ?>">
    <ul class="selector-resultados" hidden></ul><div class="selector-info"></div>
  </div>
  <div class="rejilla-form">
    <?php foreach ($asignaturas as $clave => $nombre): ?>
      <label><?= e($nombre) ?>
        <select name="textos[<?= e($clave) ?>]">
          <option value="">Sin asignar</option>
          <?php foreach ($materiales[$clave] as $m): ?>
            <option value="<?= (int)$m['id'] ?>" <?= ($ids[$clave] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>>
              <?= e($m['codigo'] . ' · ' . $m['titulo'] . ' · ' . ($m['nivel'] ?: 'Sin nivel') . ' · ' . $m['disponibles'] . ' disp.') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endforeach; ?>
  </div>
  <label>Observaciones de la asignación<input name="observacion" maxlength="255" value="<?= e($observacion) ?>"></label>
  <?php foreach ($asignaturas as $clave => $nombre): ?>
    <?php if (!array_filter($materiales[$clave], static fn($m) => (int)$m['disponibles'] > 0)): ?>
      <p class="aviso aviso-advertencia">No hay textos escolares de <?= e($nombre) ?> disponibles.</p>
    <?php endif; ?>
  <?php endforeach; ?>
  <p class="nota">Fecha límite general de devolución: <strong><?= fecha_es($cierre) ?></strong>.
    <a href="<?= e(url('reglas') . '#condiciones-generales') ?>">Editar regla general</a></p>
  <button class="btn btn-primario">Asignar libros</button>
</form>
<?php pagina_fin();
