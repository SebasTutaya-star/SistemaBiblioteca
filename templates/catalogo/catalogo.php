<?= $v->encabezado('Catálogo bibliográfico', $total . ' material(es) encontrados', $gestion ? '<a class="btn btn-primario" href="' . $v->e($v->url('material_form')) . '">+ Registrar material</a>' : '') ?>
<?php if ($gestion):
    $sumTotal = 0;
    $sumPrest = 0;
    $sumDisp = 0;
    foreach ($materiales as $matItem) {
        $sumTotal += $matItem->cantidadTotal;
        $sumPrest += $matItem->prestados;
        $sumDisp += $matItem->disponibles();
    }
?>
<div class="metricas">
  <?= $v->metrica('Resultados del catálogo', number_format($total), 'Títulos según los filtros actuales', 'book') ?>
  <?= $v->metrica('Ejemplares en esta página', number_format($sumTotal), 'Inventario de los materiales mostrados', 'shelf', 'naranja') ?>
  <?= $v->metrica('En circulación en esta página', number_format($sumPrest), 'Ejemplares actualmente prestados', 'swap') ?>
  <?= $v->metrica('Disponibles en esta página', number_format($sumDisp), 'Ejemplares listos para préstamo', 'check', 'verde') ?>
</div>
<?php else: ?>
<div class="ayuda-panel" style="margin-bottom:20px"><h3><?= $v->icono('book') ?> Tu próxima lectura empieza aquí</h3><p>Busca por título, autor o tema. Consulta la disponibilidad y presenta la ficha del material en el mostrador para solicitar tu préstamo.</p></div>
<?php endif; ?>
<form method="get" class="buscador tarjeta" action="index.php">
  <input type="hidden" name="p" value="catalogo">
  <div class="fila-busqueda">
    <input type="search" name="q" value="<?= $v->e($texto) ?>" placeholder="Buscar por título, autor, tema o código del libro…" aria-label="Texto a buscar">
    <select name="campo" aria-label="Buscar en">
      <?php foreach ($campos as $k => $etq): ?><option value="<?= $v->e($k) ?>" <?= $k === $campo ? 'selected' : '' ?>><?= $v->e($etq) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primario">Buscar</button>
  </div>
  <div class="filtros">
    <select name="area" aria-label="Área curricular"><option value="">Todas las áreas</option>
      <?php foreach ($areas as $a): ?><option <?= $a === $area ? 'selected' : '' ?>><?= $v->e($a) ?></option><?php endforeach; ?>
    </select>
    <select name="nivel" aria-label="Nivel educativo"><option value="">Todos los niveles</option>
      <?php foreach ($niveles as $n): ?><option <?= $n === $nivel ? 'selected' : '' ?>><?= $v->e($n) ?></option><?php endforeach; ?>
    </select>
    <label class="check"><input type="checkbox" name="disp" value="1" <?= $soloDisp ? 'checked' : '' ?>> Solo disponibles</label>
    <?php if ($gestion): ?>
      <label class="check"><input type="checkbox" name="inactivos" value="1" <?= $inactivos ? 'checked' : '' ?>> Incluir inactivos</label>
    <?php endif; ?>
    <?php if ($filtros && array_keys($filtros) !== ['campo']): ?><a class="enlace-sec" href="<?= $v->e($v->url('catalogo')) ?>">Limpiar</a><?php endif; ?>
  </div>
</form>

<?php if (!$materiales): ?>
  <div class="vacio">No se encontraron materiales con esos criterios.</div>
<?php elseif ($gestion): ?>
  <div class="tabla-envoltura">
  <table class="tabla">
    <thead><tr><th>Código</th><th>Título / autor</th><th>Área · nivel</th><th>Ubicación</th>
      <th class="num" title="Total">Total</th><th class="num">Prest.</th><th class="num" title="Deteriorados">Det.</th><th class="num" title="Perdidos">Perd.</th><th>Disponibilidad</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($materiales as $m): ?>
      <tr class="<?= $m->activo ? '' : 'inactivo' ?>">
        <td class="mono"><?= $v->e($m->codigo) ?></td>
        <td><div class="material-celda"><?= $v->portadaZoom($m, 'portada-mini') ?><div><a href="<?= $v->e($v->url('material_ver', ['id' => $m->id])) ?>"><strong><?= $v->e($m->titulo) ?></strong></a><br><small><?= $v->e($m->autor) ?><?= $m->editorial ? ' · ' . $v->e($m->editorial) : '' ?></small><small class="solo-movil"><?= $v->e($m->codigo) ?></small></div></div></td>
        <td><?= $v->e($m->area) ?><br><small><?= $v->e($m->nivel) ?></small></td>
        <td class="nowrap"><?= $v->e($m->ubicacion ?: '—') ?></td>
        <td class="num"><?= $m->cantidadTotal ?></td>
        <td class="num"><?= $m->prestados ?></td>
        <td class="num"><?= $m->cantidadDeteriorada ?></td>
        <td class="num"><?= $m->cantidadPerdida ?></td>
        <td><?= $v->disponibilidadHtml($m) ?></td>
        <td class="acciones-fila"><a href="<?= $v->e($v->url('material_form', ['id' => $m->id])) ?>">Editar</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php else: ?>
  <div class="fichas">
  <?php foreach ($materiales as $m): ?>
    <article class="ficha">
      <div class="ficha-cab">
        <span class="etiqueta"><?= $v->e($m->area ?: 'General') ?></span>
        <?= $v->disponibilidadHtml($m) ?>
      </div>
      <?= $v->portadaZoom($m) ?>
      <h3><a href="<?= $v->e($v->url('material_ver', ['id' => $m->id])) ?>"><?= $v->e($m->titulo) ?></a></h3>
      <p class="autor"><?= $v->e($m->autor ?: 'Autor no registrado') ?></p>
      <?php if ($m->descripcion): ?><p class="desc"><?= $v->e(mb_strimwidth($m->descripcion, 0, 160, '…')) ?></p><?php endif; ?>
      <dl class="datos">
        <?php if ($m->tema): ?><dt>Tema</dt><dd><?= $v->e($m->tema) ?></dd><?php endif; ?>
        <dt>Editorial</dt><dd><?= $v->e($m->editorial ?: '—') ?><?= $m->anio ? ', ' . $m->anio : '' ?></dd>
        <dt>Nivel</dt><dd><?= $v->e($m->nivel ?: '—') ?></dd>
        <dt>Código</dt><dd class="mono"><?= $v->e($m->codigo) ?></dd>
      </dl>
      <a class="btn" href="<?= $v->e($v->url('material_ver', ['id' => $m->id])) ?>">Ver ficha y disponibilidad <?= $v->icono('arrow') ?></a>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<?= $v->enlacesPaginacion($total, $limite, $pag, 'catalogo', $filtros) ?>
