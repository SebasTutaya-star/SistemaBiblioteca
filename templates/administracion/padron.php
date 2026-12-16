<?= $v->encabezado('Actualizar padrón de lectores', 'Carga de estudiantes y docentes al inicio del periodo académico.') ?>
<?php if (!$resumen): ?>
<div class="pasos" aria-label="Proceso de importación"><span class="paso activo">1. Cargar archivo</span><span class="paso">2. Revisar datos</span><span class="paso">3. Confirmar importación</span></div>
<div class="rejilla-2">
  <form method="post" enctype="multipart/form-data" class="tarjeta" action="<?= $v->e($v->url('padron')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="accion" value="validar">
    <label>Periodo académico<input name="periodo" value="<?= $v->e($periodo) ?>" required maxlength="10"></label>
    <label class="zona-archivo" data-padron-archivo>
      <?= $v->icono('upload') ?>
      <strong id="padron-archivo-titulo">Arrastra tu Excel o CSV aquí, o selecciónalo</strong>
      <small id="padron-archivo-ayuda">Máximo 5 MB · Revisarás los datos antes de confirmar.</small>
      <input type="file" name="archivo" accept=".xlsx,.csv" required aria-labelledby="padron-archivo-titulo" aria-describedby="padron-archivo-ayuda padron-archivo-error">
      <span class="zona-archivo-error" id="padron-archivo-error" role="status"></span>
    </label>
    <label class="check"><input type="checkbox" name="desactivar" value="1"> Desactivar a los lectores que no figuren en este padrón (egresados, retirados). Su historial se conserva.</label>
    <button class="btn btn-primario">Validar archivo</button>
  </form>
  <section class="tarjeta">
    <h2>Cómo funciona</h2>
    <ul class="lista-simple">
      <li>Columnas: <strong>dni, nombres, apellidos, correo, tipo</strong> (estudiante o docente), grado, seccion.</li>
      <li>Si el DNI ya existe, se actualizan sus datos (por ejemplo, el nuevo grado) y se activa.</li>
      <li>Si es nuevo, se crea su cuenta con la <strong>contraseña inicial = DNI</strong>.</li>
      <li>Los traslados o ingresos durante el año se registran en <a href="<?= $v->e($v->url('usuario_form')) ?>">Nuevo usuario</a>.</li>
    </ul>
    <a class="btn" href="<?= $v->e($v->url('plantilla', ['tipo' => 'padron'])) ?>">⬇ Descargar plantilla</a>
  </section>
</div>
<?php else:
  $nuevos = 0;
  foreach ($resumen['validas'] as $fItem) { if (!$fItem['_existe']) { $nuevos++; } } ?>
<section class="tarjeta">
  <h2>Vista previa · <?= $v->e($resumen['archivo']) ?> · Periodo <?= $v->e($periodo) ?></h2>
  <div class="cantidades">
    <div class="c-verde"><span><?= $nuevos ?></span>Cuentas nuevas</div>
    <div class="c-azul"><span><?= count($resumen['validas']) - $nuevos ?></span>Se actualizarán</div>
    <div class="c-rojo"><span><?= count($resumen['errores']) ?></span>Filas con errores</div>
    <?php if ($resumen['desactivar']): ?><div class="c-ambar"><span><?= (int)$resumen['porDesactivar'] ?></span>Se desactivarán</div><?php endif; ?>
  </div>
  <?php if ($resumen['errores']): ?><h3>Filas que no se procesarán</h3><ul class="lista-errores"><?php foreach (array_slice($resumen['errores'], 0, 200) as $er): ?><li><?= $v->e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <form method="post" class="botonera izquierda" action="<?= $v->e($v->url('padron')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="accion" value="confirmar"><input type="hidden" name="token" value="<?= $v->e($resumen['token']) ?>">
    <a class="btn" href="<?= $v->e($v->url('padron')) ?>">Cancelar</a>
    <?php if ($resumen['validas']): ?><button class="btn btn-primario">Aplicar padrón (<?= count($resumen['validas']) ?> lectores)</button><?php endif; ?>
  </form>
</section>
<?php endif; ?>
