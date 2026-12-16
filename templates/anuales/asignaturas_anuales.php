<?= $v->encabezado('Asignaturas anuales', 'Defina las áreas que pueden prestarse durante el año escolar.',
    '<a class="btn" href="' . $v->e($v->url('textos_anuales')) . '">‹ Gestionar textos</a>') ?>
<?php if ($error !== ''): ?><p class="aviso aviso-error" role="alert"><?= $v->e($error) ?></p><?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= $v->e($v->url('asignaturas_anuales')) ?>">
  <?= $v->csrfCampo() ?><input type="hidden" name="accion" value="agregar">
  <label>Área del catálogo
    <input name="nombre" list="areas-catalogo" maxlength="80" required value="<?= $v->e($nombre) ?>" placeholder="Ej. Ciencia y Tecnología">
    <datalist id="areas-catalogo"><?php foreach ($areas as $area): ?><option value="<?= $v->e($area) ?>"></option><?php endforeach; ?></datalist>
  </label>
  <button class="btn btn-primario">Agregar asignatura</button>
</form>
<div class="tabla-envoltura"><table class="tabla">
  <thead><tr><th>Asignatura</th><th>Estado</th><th>Acción</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): ?>
    <tr><td><?= $v->e($r['nombre']) ?></td><td><?= $r['activo'] ? 'Activa' : 'Inactiva' ?></td><td>
      <form method="post" action="<?= $v->e($v->url('asignaturas_anuales')) ?>">
        <?= $v->csrfCampo() ?><input type="hidden" name="clave" value="<?= $v->e($r['clave']) ?>">
        <button class="btn btn-chico" name="accion" value="<?= $r['activo'] ? 'inactivar' : 'activar' ?>"><?= $r['activo'] ? 'Inactivar' : 'Reactivar' ?></button>
      </form>
    </td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
