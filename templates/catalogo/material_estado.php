<?= $v->encabezado('Estados y cantidades', $m->codigo . ' · ' . $m->titulo, '<a class="btn" href="' . $v->e($v->url('material_ver', ['id' => $id])) . '">‹ Volver a la ficha</a>') ?>
<div class="cantidades tarjeta">
  <div><span><?= $m->cantidadTotal ?></span>Total</div>
  <div class="c-verde"><span><?= $m->disponibles() ?></span>Disponibles</div>
  <div class="c-azul"><span><?= $m->prestados ?></span>Prestados</div>
  <div class="c-ambar"><span><?= $m->cantidadDeteriorada ?></span>Deteriorados</div>
  <div class="c-rojo"><span><?= $m->cantidadPerdida ?></span>Perdidos</div>
</div>
<p class="nota">Los ejemplares prestados se actualizan solos al registrar préstamos y devoluciones. Use esta página para los cambios que ocurren dentro de la biblioteca.</p>

<div class="rejilla-2">
  <form method="post" class="tarjeta" action="<?= $v->e($v->url('material_estado')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
    <h2>Actualizar estado de ejemplares</h2>
    <label>Cambio
      <select name="accion" required>
        <?php foreach ($acciones as $k => [$t, $ayuda]): ?><option value="<?= $v->e($k) ?>"><?= $v->e($t) ?> — <?= $v->e($ayuda) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Cantidad de ejemplares<input type="number" name="cantidad" min="1" value="1" required></label>
    <label>Observación<input name="observacion" maxlength="200" placeholder="Ej.: hojas arrancadas, humedad…"></label>
    <button class="btn btn-primario">Registrar cambio</button>
  </form>

  <form method="post" class="tarjeta" action="<?= $v->e($v->url('material_estado')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
    <h2>Estado del material</h2>
    <?php if ($m->activo): ?>
      <p>El material está <strong>activo</strong>. Si ya no se utilizará (por ejemplo, todos los ejemplares están inservibles), puede inactivarlo. No se borra: su historial de préstamos se conserva y deja de aparecer para los lectores.</p>
      <?php if ($m->prestados > 0): ?><div class="aviso aviso-info">Tiene <?= $m->prestados ?> ejemplar(es) prestado(s); podrán devolverse normalmente.</div><?php endif; ?>
      <input type="hidden" name="accion" value="inactivar">
      <label>Motivo *<input name="observacion" required maxlength="200"></label>
      <button class="btn btn-peligro" data-confirmar="¿Inactivar este material?">Inactivar material</button>
    <?php else: ?>
      <p>El material está <strong>inactivo</strong> y no puede prestarse.</p>
      <input type="hidden" name="accion" value="activar">
      <label>Observación<input name="observacion" maxlength="200"></label>
      <button class="btn btn-primario">Reactivar material</button>
    <?php endif; ?>
  </form>
</div>
