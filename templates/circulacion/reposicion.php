<?= $v->encabezado('Registrar reposición', $pr['codigo'] . ' · ' . $pr['titulo'], '<a class="btn" href="' . $v->e($v->url($volver, $filtrosVolver)) . '">‹ Volver</a>') ?>
<form method="post" class="tarjeta angosta" action="<?= $v->e($v->url('reposicion')) ?>">
  <?= $v->csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="grupo-form-titulo"><?= $v->icono('book') ?> Reposición de material</div><div class="material-celda" style="margin-bottom:20px"><?= $v->portada($pr, 'portada-mini') ?><strong><?= $v->e($pr['titulo']) ?></strong></div>
  <p><strong><?= $v->e($v->nombreCompleto($pr)) ?></strong> (DNI <?= $v->e($pr['dni']) ?>) perdió este libro; la pérdida se registró el <?= $v->fechaEs($pr['fecha_devolucion'], true) ?>.</p>
  <p>Confirme que el lector entregó <strong>el mismo libro</strong> en reposición.</p>
  <label>Observación<input name="observacion" maxlength="200" placeholder="Ej.: entregó ejemplar nuevo, misma edición"></label>
  <button class="btn btn-primario">Confirmar reposición</button>
</form>
