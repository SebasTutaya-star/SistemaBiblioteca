<?= $v->encabezado($etiqueta, $asignacion['titulo'],
    '<a class="btn" href="' . $v->e($v->url('prestamos_anuales', $filtros)) . '">‹ Préstamos anuales</a>') ?>
<?php if ($error !== ''): ?><p class="aviso aviso-error" role="alert"><?= $v->e($error) ?></p><?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= $v->e($v->url('fecha_anual')) ?>">
  <?= $v->csrfCampo() ?>
  <input type="hidden" name="id" value="<?= (int)$id ?>">
  <input type="hidden" name="estado" value="<?= $v->e($estado) ?>">
  <label><?= $v->e($etiqueta) ?>
    <input type="date" name="fecha" value="<?= $v->e($fecha) ?>" min="<?= $v->e($minimo) ?>" <?= $real ? 'max="' . $v->hoy() . '"' : '' ?> required>
  </label>
  <button class="btn btn-primario">Guardar cambios</button>
</form>
