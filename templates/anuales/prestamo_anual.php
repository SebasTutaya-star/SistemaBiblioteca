<?= $v->encabezado('Asignar textos anuales', 'Seleccione los libros del estudiante. Podrá confirmar cada entrega por separado.',
    '<a class="btn" href="' . $v->e($v->url('prestamos_anuales')) . '">‹ Préstamos anuales</a>') ?>
<?php if ($error !== ''): ?><p class="aviso aviso-error" role="alert"><?= $v->e($error) ?></p><?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= $v->e($v->url('prestamo_anual')) ?>">
  <?= $v->csrfCampo() ?>
  <div class="selector" data-tipo="estudiante">
    <label>Estudiante (DNI o apellidos)
      <input type="search" class="selector-buscar" autocomplete="off" required
             value="<?= $lector ? $v->e($lector->nombreCompleto() . ' · DNI ' . $lector->dni()) : '' ?>">
    </label>
    <input type="hidden" name="lector_id" class="selector-id" value="<?= $lectorId ?: '' ?>">
    <ul class="selector-resultados" hidden></ul><div class="selector-info"></div>
  </div>
  <div class="rejilla-form">
    <?php foreach ($asignaturas as $clave => $nombre): ?>
      <label><?= $v->e($nombre) ?>
        <select name="textos[<?= $v->e($clave) ?>]">
          <option value="">Sin asignar</option>
          <?php foreach ($materiales[$clave] as $m): ?>
            <option value="<?= (int)$m['id'] ?>" <?= ($ids[$clave] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>>
              <?= $v->e($m['codigo'] . ' · ' . $m['titulo'] . ' · ' . ($m['nivel'] ?: 'Sin nivel') . ' · ' . $m['disponibles'] . ' disp.') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endforeach; ?>
  </div>
  <label>Observaciones de la asignación<input name="observacion" maxlength="255" value="<?= $v->e($observacion) ?>"></label>
  <?php foreach ($asignaturas as $clave => $nombre):
      $hayDisp = false;
      foreach ($materiales[$clave] as $mItem) { if ((int)$mItem['disponibles'] > 0) { $hayDisp = true; break; } }
      if (!$hayDisp): ?>
      <p class="aviso aviso-advertencia">No hay textos escolares de <?= $v->e($nombre) ?> disponibles.</p>
  <?php endif; endforeach; ?>
  <p class="nota">Fecha límite general de devolución: <strong><?= $v->fechaEs($cierre) ?></strong>.
    <a href="<?= $v->e($v->url('reglas') . '#condiciones-generales') ?>">Editar regla general</a></p>
  <button class="btn btn-primario">Asignar libros</button>
</form>
