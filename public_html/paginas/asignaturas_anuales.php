<?php
$error = '';
if (es_post()) {
    csrf_verificar();
    $accion = p('accion');
    if ($accion === 'agregar') {
        $nombre = p('nombre');
        if ($nombre === '' || mb_strlen($nombre) > 80) {
            $error = 'Escriba un nombre de asignatura de hasta 80 caracteres.';
        } else {
            $guardado = q('INSERT IGNORE INTO asignaturas_anuales (clave, nombre) VALUES (?, ?)',
                [bin2hex(random_bytes(12)), $nombre])->rowCount();
            if ($guardado === 0) $error = 'Ya existe esa asignatura. Si está inactiva, puede reactivarla.';
        }
    } elseif (in_array($accion, ['activar', 'inactivar'], true)) {
        q('UPDATE asignaturas_anuales SET activo = ? WHERE clave = ?', [$accion === 'activar' ? 1 : 0, p('clave')]);
    } else {
        $error = 'Acción inválida.';
    }
    if ($error === '') {
        flash('ok', 'Configuración guardada.');
        redirigir('asignaturas_anuales');
    }
}
$lista = filas('SELECT clave, nombre, activo FROM asignaturas_anuales ORDER BY nombre');
$areas = filas("SELECT DISTINCT area FROM materiales WHERE area IS NOT NULL AND area <> '' ORDER BY area");
pagina_inicio('Asignaturas anuales', 'prestamos_anuales');
encabezado('Asignaturas anuales', 'Defina las áreas que pueden prestarse durante el año escolar.',
    '<a class="btn" href="' . e(url('textos_anuales')) . '">‹ Gestionar textos</a>');
?>
<?php if ($error !== ''): ?><p class="aviso aviso-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= e(url('asignaturas_anuales')) ?>">
  <?= csrf_campo() ?><input type="hidden" name="accion" value="agregar">
  <label>Área del catálogo
    <input name="nombre" list="areas-catalogo" maxlength="80" required value="<?= e($nombre ?? '') ?>" placeholder="Ej. Ciencia y Tecnología">
    <datalist id="areas-catalogo"><?php foreach ($areas as $area): ?><option value="<?= e($area['area']) ?>"></option><?php endforeach; ?></datalist>
  </label>
  <button class="btn btn-primario">Agregar asignatura</button>
</form>
<div class="tabla-envoltura"><table class="tabla">
  <thead><tr><th>Asignatura</th><th>Estado</th><th>Acción</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): ?>
    <tr><td><?= e($r['nombre']) ?></td><td><?= $r['activo'] ? 'Activa' : 'Inactiva' ?></td><td>
      <form method="post" action="<?= e(url('asignaturas_anuales')) ?>">
        <?= csrf_campo() ?><input type="hidden" name="clave" value="<?= e($r['clave']) ?>">
        <button class="btn btn-chico" name="accion" value="<?= $r['activo'] ? 'inactivar' : 'activar' ?>"><?= $r['activo'] ? 'Inactivar' : 'Reactivar' ?></button>
      </form>
    </td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php pagina_fin();
