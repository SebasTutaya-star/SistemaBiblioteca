<?= $v->encabezado('Renovar o ampliar plazo', $pr['titulo'] . ' · ' . $v->nombreCompleto($pr), '<a class="btn" href="' . $v->e($v->url('prestamos')) . '">‹ Préstamos</a>') ?>
<?php if ($error): ?><div class="aviso aviso-error"><?= $v->e($error) ?></div><?php endif; ?>
<div class="rejilla-2">
  <form method="post" class="tarjeta" action="<?= $v->e($v->url('renovacion')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="grupo-form-titulo"><?= $v->icono('clock') ?> Renovar plazo de lectura</div><p>Fecha de devolución actual: <strong><?= $v->fechaEs($pr['fecha_vencimiento']) ?></strong> <?= $v->estadoPrestamoHtml($pr) ?></p>
    <label>Nueva fecha de devolución *<input type="date" name="fecha_nueva" value="<?= $v->e($nueva) ?>" min="<?= $v->hoy() ?>" required></label>
    <label>Justificación presentada por el lector *<textarea name="justificacion" rows="3" maxlength="255" required><?= $v->e($just) ?></textarea></label>
    <button class="btn btn-primario">Autorizar ampliación</button>
    <p class="nota">Quedará registrado que usted autorizó la ampliación, con fecha y hora.</p>
  </form>
  <section class="tarjeta">
    <h2>Renovaciones anteriores</h2>
    <?php if (!$previas): ?><p class="vacio">Este préstamo no tiene renovaciones.</p><?php else: ?>
      <ul class="lista-simple"><?php foreach ($previas as $r): ?>
        <li><?= $v->fechaEs($r->fecha, true) ?> — de <?= $v->fechaEs($r->fechaAnterior) ?> a <?= $v->fechaEs($r->fechaNueva) ?>.
          <em><?= $v->e($r->justificacion) ?></em> (<?= $v->e($r->autorizadoPorNombre) ?>)</li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>
