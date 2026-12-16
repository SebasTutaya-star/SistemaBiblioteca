<?= $v->encabezado('Registrar préstamo', 'Busque al lector y el material; el sistema verifica las reglas antes de guardar.', '<a class="btn" href="' . $v->e($v->url('prestamos')) . '">‹ Préstamos</a>') ?>
<?php foreach ($validacion->errores as $er): ?><div class="aviso aviso-error"><?= $v->e($er) ?></div><?php endforeach; ?>
<?php if ($pedirConfirmacion): foreach ($validacion->advertencias as $a): ?><div class="aviso aviso-advertencia"><strong>Advertencia:</strong> <?= $v->e($a) ?></div><?php endforeach; endif; ?>
<form method="post" class="tarjeta formulario wizard-card" action="<?= $v->e($v->url('prestamo_nuevo')) ?>" id="form-prestamo" data-wizard-step="<?= $pedirConfirmacion ? '2' : '0' ?>">
  <?= $v->csrfCampo() ?>
  <div class="grupo-form-titulo"><?= $v->icono('plus') ?> Registro de nuevo préstamo <span class="estado est-ambar" style="margin-left:auto">Biblioteca I.E. San Juan</span></div>
  <div class="pasos" id="pasos-prestamo" aria-label="Pasos de registro"><span class="paso activo">1. Lector</span><span class="paso">2. Material</span><span class="paso">3. Confirmación</span></div>
  <div class="rejilla-2 sin-margen wizard-selectores">
    <div class="selector" data-tipo="lector">
      <label>Lector (DNI, nombre o correo)
        <input type="search" class="selector-buscar" autocomplete="off" placeholder="Escriba al menos 2 caracteres…"
               value="<?= $lector ? $v->e($lector->nombreCompleto() . ' · DNI ' . $lector->dni()) : '' ?>">
      </label>
      <input type="hidden" name="lector_id" class="selector-id" value="<?= $lector ? (int)$lector->id() : '' ?>">
      <ul class="selector-resultados" hidden></ul>
      <div class="selector-info">
        <?php if ($lector && $sitLector): ?>
          <?= $v->e($lector->etiquetaPerfil()) ?><?= $lector->grado() ? ' · ' . $v->e($lector->grado() . ' ' . $lector->seccion()) : '' ?> ·
          Activos: <?= $sitLector->activos ?><?= $limite ? ' de ' . $limite : '' ?>
          <?= $sitLector->vencidos ? ' · <span class="estado est-rojo">' . $sitLector->vencidos . ' vencido(s)</span>' : '' ?>
        <?php endif; ?>
      </div>
    </div>
    <div class="selector" data-tipo="material">
      <label>Material (código o título)
        <input type="search" class="selector-buscar" autocomplete="off" placeholder="Escriba al menos 2 caracteres…"
               value="<?= $material ? $v->e($material->codigo . ' · ' . $material->titulo) : '' ?>">
      </label>
      <input type="hidden" name="material_id" class="selector-id" value="<?= $material ? (int)$material->id : '' ?>">
      <ul class="selector-resultados" hidden></ul>
      <div class="selector-info">
        <?php if ($material): ?><?= $v->disponibilidadHtml($material) ?> · <?= $v->e($material->tipoNombre ?: 'Tipo no especificado') ?> · Ubicación: <?= $v->e($material->ubicacion ?: '—') ?><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="rejilla-form wizard-fechas">
    <label>Fecha de devolución *
      <input type="date" name="fecha_vencimiento" id="f-vence" value="<?= $v->e($vence) ?>" min="<?= $v->hoy() ?>" required>
      <small class="ayuda">Se propone según el tipo de material. Puede ajustarla.</small>
    </label>
    <label>Observación<input name="observacion" value="<?= $v->e($obs) ?>" maxlength="255"></label>
  </div>
  <section class="ayuda-panel wizard-resumen" <?= $pedirConfirmacion ? '' : 'hidden' ?> aria-live="polite"><h2>Confirma el préstamo</h2><dl class="datos-grandes"><dt>Lector</dt><dd id="resumen-lector"><?= $lector ? $v->e($lector->nombreCompleto()) : '' ?></dd><dt>Material</dt><dd id="resumen-material"><?= $material ? $v->e($material->codigo . ' · ' . $material->titulo) : '' ?></dd><dt>Devolver hasta</dt><dd id="resumen-fecha"><?= $v->e($vence) ?></dd></dl><p class="nota">Revisa los datos. El sistema validará las reglas y la disponibilidad antes de guardar.</p></section>
  <div class="botonera">
    <a class="btn" href="<?= $v->e($v->url('prestamos')) ?>">Cancelar</a>
    <button type="button" class="btn wizard-atras" hidden>Anterior</button>
    <button type="button" class="btn btn-primario wizard-siguiente" hidden>Continuar al paso 2 <?= $v->icono('arrow') ?></button>
    <?php if ($pedirConfirmacion && $material && $lector): ?>
      <input type="hidden" name="confirmar" value="<?= (int)$material->id . '-' . (int)$lector->id() ?>">
      <button class="btn btn-advertencia">Confirmar préstamo</button>
    <?php else: ?>
      <button class="btn btn-primario">Registrar préstamo</button>
    <?php endif; ?>
  </div>
  <p class="nota">Se guardará automáticamente su nombre como responsable, con la fecha y hora del registro.</p>
</form>
