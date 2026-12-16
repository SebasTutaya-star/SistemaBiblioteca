<?= $v->encabezado('Importar catálogo desde Excel', 'Carga masiva de libros. El registro manual sigue disponible para libros nuevos y correcciones.') ?>
<?php if (!$resumen): ?>
<div class="pasos" aria-label="Proceso de importación"><span class="paso activo">1. Cargar archivo</span><span class="paso">2. Revisar datos</span><span class="paso">3. Confirmar importación</span></div>
<div class="rejilla-2">
  <form method="post" enctype="multipart/form-data" class="tarjeta" action="<?= $v->e($v->url('importar')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="accion" value="validar">
    <h2>1. Seleccione el archivo</h2>
    <label class="zona-archivo"><?= $v->icono('upload') ?><strong>Selecciona tu archivo Excel o CSV</strong><small>Máximo 5 MB · Revisarás los datos antes de confirmar.</small><input type="file" name="archivo" accept=".xlsx,.csv" required></label>
    <button class="btn btn-primario">Validar archivo</button>
    <p class="nota">Primero verá una vista previa con los errores encontrados. Nada se guarda hasta que confirme.</p>
  </form>
  <section class="tarjeta">
    <h2>Formato esperado</h2>
    <p>La primera fila debe contener los encabezados. Obligatorios: <strong>titulo</strong> y <strong>cantidad</strong>.</p>
    <?php $nombresTipos = []; foreach ($tipos as $tItem) { $nombresTipos[] = $tItem->nombre; } ?>
    <p>Opcionales: codigo, autor, editorial, anio, area, nivel, tema, descripcion, ubicacion, tipo
      (<?= $v->e(implode(', ', $nombresTipos)) ?>).</p>
    <ul class="lista-simple">
      <li>Si un libro tiene varias copias, use <strong>una sola fila</strong> con la cantidad total.</li>
      <li>Si el código está vacío, el sistema propone uno con el formato ÁREA-TÍTULO-AÑO.</li>
      <li>Se rechazan códigos ya registrados y libros repetidos.</li>
    </ul>
    <a class="btn" href="<?= $v->e($v->url('plantilla', ['tipo' => 'catalogo'])) ?>">⬇ Descargar plantilla</a>
  </section>
</div>
<?php else: ?>
<section class="tarjeta">
  <h2>2. Revise la vista previa · <?= $v->e($resumen['archivo']) ?></h2>
  <div class="cantidades">
    <div class="c-verde"><span><?= count($resumen['validas']) ?></span>Filas válidas</div>
    <div class="c-rojo"><span><?= count($resumen['errores']) ?></span>Filas con errores</div>
    <div class="c-ambar"><span><?= count($resumen['avisos']) ?></span>Avisos</div>
  </div>
  <?php if ($resumen['ignoradas']): ?><div class="aviso aviso-info">Columnas no reconocidas (se ignorarán): <?= $v->e(implode(', ', $resumen['ignoradas'])) ?></div><?php endif; ?>
  <?php if ($resumen['errores']): ?>
    <h3>Filas que no se importarán</h3>
    <ul class="lista-errores"><?php foreach (array_slice($resumen['errores'], 0, 200) as $er): ?><li><?= $v->e($er) ?></li><?php endforeach; ?></ul>
    <?php if (count($resumen['errores']) > 200): ?><p class="nota">… y <?= count($resumen['errores']) - 200 ?> más.</p><?php endif; ?>
  <?php endif; ?>
  <?php if ($resumen['avisos']): ?>
    <h3>Avisos</h3>
    <ul class="lista-simple"><?php foreach (array_slice($resumen['avisos'], 0, 100) as $a): ?><li><?= $v->e($a) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if ($resumen['validas']): ?>
    <h3>Primeras filas a importar</h3>
    <div class="tabla-envoltura"><table class="tabla">
      <thead><tr><th>Fila</th><th>Código</th><th>Título</th><th>Autor</th><th>Área</th><th>Nivel</th><th class="num">Cant.</th><th>Ubicación</th></tr></thead>
      <tbody><?php foreach (array_slice($resumen['validas'], 0, 15) as $f): ?>
        <tr><td><?= (int)$f['_fila'] ?></td><td class="mono"><?= $v->e($f['codigo']) ?></td><td><?= $v->e($f['titulo']) ?></td><td><?= $v->e($f['autor']) ?></td>
            <td><?= $v->e($f['area']) ?></td><td><?= $v->e($f['nivel']) ?></td><td class="num"><?= (int)$f['cantidad'] ?></td><td><?= $v->e($f['ubicacion']) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
  <form method="post" class="botonera izquierda" action="<?= $v->e($v->url('importar')) ?>">
    <?= $v->csrfCampo() ?><input type="hidden" name="accion" value="confirmar"><input type="hidden" name="token" value="<?= $v->e($resumen['token']) ?>">
    <a class="btn" href="<?= $v->e($v->url('importar')) ?>">Cancelar y cargar otro archivo</a>
    <?php if ($resumen['validas']): ?><button class="btn btn-primario">Importar <?= count($resumen['validas']) ?> material(es)</button><?php endif; ?>
  </form>
</section>
<?php endif; ?>
