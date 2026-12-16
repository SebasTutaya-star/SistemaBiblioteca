<?= $v->encabezado('Confirmar entrega', $asignacion['titulo'] . ' · ' . $v->nombreCompleto($asignacion),
    '<a class="btn" href="' . $v->e($v->url('prestamos_anuales', $filtros)) . '">‹ Préstamos anuales</a>') ?>
<?php if ($error !== ''): ?><p class="aviso aviso-error" role="alert"><?= $v->e($error) ?></p><?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= $v->e($v->url('entrega_anual')) ?>">
  <?= $v->csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <p>Fecha límite de devolución: <?= $v->fechaEs($asignacion['fecha_limite']) ?></p>
  <label>Fecha real de entrega
    <input type="date" name="fecha_entrega" min="<?= (int)$asignacion['anio'] ?>-01-01" max="<?= $v->hoy() ?>" value="<?= $v->e($fecha) ?>" required>
  </label>
  <button class="btn btn-primario">Marcar como entregado</button>
</form>
