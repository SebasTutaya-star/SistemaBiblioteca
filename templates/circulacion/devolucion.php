<?= $v->encabezado('Registrar devolución', $pr['codigo'] . ' · ' . $pr['titulo'], '<a class="btn" href="' . $v->e($v->url($volver, $filtrosVolver)) . '">‹ Volver</a>') ?>
<div class="rejilla-2">
  <section class="tarjeta">
    <div class="grupo-form-titulo"><?= $v->icono('book') ?> Datos del préstamo</div><div class="material-celda" style="margin-bottom:20px"><?= $v->portada($pr, 'portada-mini') ?><strong><?= $v->e($pr['titulo']) ?></strong></div>
    <dl class="datos-grandes">
      <dt>Lector</dt><dd><?= $v->e($v->nombreCompleto($pr)) ?> · DNI <?= $v->e($pr['dni']) ?></dd>
      <dt>Tipo</dt><dd><?= $v->e(ucfirst((string)$pr['tipo_lector'])) ?><?= $pr['grado'] ? ' · ' . $v->e($pr['grado'] . ' ' . $pr['seccion']) : '' ?></dd>
      <dt>Prestado el</dt><dd><?= $v->fechaEs($pr['fecha_prestamo'], true) ?></dd>
      <dt>Devolver hasta</dt><dd><?= $v->fechaEs($pr['fecha_vencimiento']) ?> <?= $v->estadoPrestamoHtml($pr) ?></dd>
      <?php if ($retraso > 0): ?><dt>Retraso</dt><dd><strong><?= $retraso ?> día(s)</strong></dd><?php endif; ?>
    </dl>
  </section>
  <form method="post" class="tarjeta" action="<?= $v->e($v->url('devolucion')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
    <h2>¿En qué estado se recibe?</h2>
    <label class="opcion"><input type="radio" name="resultado" value="bueno" checked> <span><strong>En buen estado</strong><small>Vuelve a estar disponible.</small></span></label>
    <label class="opcion"><input type="radio" name="resultado" value="deteriorado"> <span><strong>Deteriorado</strong><small>Se recibe, pero no se volverá a prestar hasta repararse.</small></span></label>
    <label class="opcion"><input type="radio" name="resultado" value="perdido"> <span><strong>El lector perdió el libro</strong><small>Queda pendiente la reposición del mismo libro.</small></span></label>
    <?php if ($anual): ?>
      <label>Fecha de devolución o de reporte de pérdida
        <input type="date" name="fecha_recepcion" min="<?= $v->e($fechaEntrega) ?>" max="<?= $v->hoy() ?>" value="<?= $v->e($fechaRecepcion) ?>" required>
      </label>
    <?php endif; ?>
    <label>Observación<input name="observacion" maxlength="200"></label>
    <button class="btn btn-primario">Registrar</button>
  </form>
</div>
