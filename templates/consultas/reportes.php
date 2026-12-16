<?= $v->encabezado('Reportes de la biblioteca', 'Elija el reporte y el periodo; luego descárguelo en Excel o PDF.') ?>
<form method="get" class="tarjeta formulario" action="index.php" id="form-reporte">
  <input type="hidden" name="p" value="reportes">
  <div class="grupo-form-titulo"><?= $v->icono('chart') ?> Generar reporte de biblioteca</div>
  <div class="rejilla-form">
    <label>Reporte
      <select name="tipo" onchange="this.form.submit()">
        <?php foreach ($tipos as $k => $etq): ?><option value="<?= $v->e($k) ?>" <?= $k === $tipo ? 'selected' : '' ?>><?= $v->e($etq) ?></option><?php endforeach; ?>
      </select>
    </label>
    <?php if ($usaRango): ?>
      <label>Desde<input type="date" name="desde" value="<?= $v->e($desde) ?>"></label>
      <label>Hasta<input type="date" name="hasta" value="<?= $v->e($hasta) ?>"></label>
    <?php elseif ($tipo === 'mensual'): ?>
      <label>Mes<select name="mes"><?php foreach ($meses as $n => $nom): ?><option value="<?= $n ?>" <?= $n === $mes ? 'selected' : '' ?>><?= $v->e($nom) ?></option><?php endforeach; ?></select></label>
      <label>Año<input type="number" name="anio" value="<?= (int)$anio ?>" min="2020" max="2100"></label>
    <?php elseif ($tipo === 'anual'): ?>
      <label>Año<input type="number" name="anio" value="<?= (int)$anio ?>" min="2020" max="2100"></label>
    <?php else: ?>
      <p class="nota col-2">Este reporte muestra la situación actual; no requiere fechas.</p>
    <?php endif; ?>
  </div>
  <div class="botonera izquierda">
    <button class="btn btn-primario">Ver reporte</button>
    <button class="btn" name="formato" value="xlsx"><?= $v->icono('download') ?> Descargar Excel</button>
    <button class="btn" name="formato" value="pdf"><?= $v->icono('download') ?> Descargar PDF</button>
  </div>
</form>

<section class="tarjeta">
  <h2><?= $v->e($rep['titulo']) ?></h2>
  <p class="sub"><?= $v->e($rep['periodo']) ?> · <?= count($rep['filas']) ?> fila(s)</p>
  <?php if (!$rep['filas']): ?><p class="vacio">Sin registros para el periodo seleccionado.</p><?php else: ?>
  <div class="tabla-envoltura"><table class="tabla">
    <thead><tr><?php foreach ($rep['columnas'] as $c): ?><th><?= $v->e($c) ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($rep['filas'] as $f): ?><tr><?php foreach ($f as $val): ?><td<?= is_int($val) ? ' class="num"' : '' ?>><?= $v->e($val) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <p class="nota">Los reportes presentan datos de gestión. Las conclusiones y recomendaciones institucionales las redacta la Bibliotecaria.</p>
</section>
