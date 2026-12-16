<?= $v->encabezado('Reglas de préstamo', 'Condiciones que el sistema verifica al registrar cada préstamo.') ?>
<div class="rejilla-2">
  <form method="post" class="tarjeta" id="condiciones-generales" action="<?= $v->e($v->url('reglas')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="accion" value="config">
    <h2>Condiciones generales</h2>
    <?php foreach ($claves as $k => [$etq, $tipo]): $val = (string)($mapa[$k] ?? ''); ?>
      <?php if ($tipo === 'bool'): ?>
        <label class="check"><input type="checkbox" name="<?= $v->e($k) ?>" value="1" <?= $val === '1' ? 'checked' : '' ?>> <?= $v->e($etq) ?></label>
      <?php else: ?>
        <label><?= $v->e($etq) ?><input type="<?= $v->e($tipo) ?>" name="<?= $v->e($k) ?>" value="<?= $v->e($val) ?>" <?= $tipo === 'number' ? 'min="0" max="365"' : '' ?> <?= $k === 'patron_codigo' ? 'placeholder="Ej.: ^[A-Z]{3}-[A-Z]{3}-\d{4}$  (vacío = libre)"' : '' ?>></label>
      <?php endif; ?>
    <?php endforeach; ?>
    <p class="nota">La fecha límite general se aplica a las asignaciones pendientes, los préstamos anuales activos y las nuevas asignaciones del año indicado.</p>
    <button class="btn btn-primario">Guardar condiciones</button>
  </form>
  <section class="tarjeta">
    <h2>Tipos de material y plazos</h2>
    <p class="nota">El plazo se propone al registrar el préstamo; el personal puede ajustarlo en cada caso.</p>
    <?php foreach ($tipos as $t): ?>
      <form method="post" class="tipo-fila" action="<?= $v->e($v->url('reglas')) ?>">
        <?= $v->csrfCampo() ?><input type="hidden" name="accion" value="tipo"><input type="hidden" name="id" value="<?= (int)$t->id ?>">
        <input name="nombre" value="<?= $v->e($t->nombre) ?>" aria-label="Nombre" required>
        <label class="en-linea"><input type="number" name="dias_prestamo" value="<?= $t->diasPrestamo ?>" min="0" max="365" aria-label="Días"> días</label>
        <label class="check"><input type="checkbox" name="hasta_fin_periodo" value="1" <?= $t->hastaFinPeriodo ? 'checked' : '' ?>> hasta fin del periodo</label>
        <select name="activo" aria-label="Estado"><option value="1" <?= $t->activo ? 'selected' : '' ?>>Activo</option><option value="0" <?= !$t->activo ? 'selected' : '' ?>>Inactivo</option></select>
        <button class="btn btn-chico">Guardar</button>
        <small><?= $t->usados ?> material(es)</small>
      </form>
    <?php endforeach; ?>
    <h3>Nuevo tipo</h3>
    <form method="post" class="tipo-fila" action="<?= $v->e($v->url('reglas')) ?>">
      <?= $v->csrfCampo() ?><input type="hidden" name="accion" value="tipo"><input type="hidden" name="id" value="0">
      <input name="nombre" placeholder="Nombre" required>
      <label class="en-linea"><input type="number" name="dias_prestamo" value="5" min="0" max="365"> días</label>
      <label class="check"><input type="checkbox" name="hasta_fin_periodo" value="1"> hasta fin del periodo</label>
      <button class="btn btn-chico btn-primario">Agregar</button>
    </form>
  </section>
</div>
