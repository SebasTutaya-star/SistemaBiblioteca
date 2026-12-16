<?php
$acciones = '<a class="btn" href="' . $v->e($v->url('catalogo')) . '">‹ Catálogo</a>';
if ($gestion) {
    $acciones .= ' <a class="btn" href="' . $v->e($v->url('material_form', ['id' => $m['id']])) . '">Editar</a>'
        . ' <a class="btn btn-primario" href="' . $v->e($v->url('material_estado', ['id' => $m['id']])) . '">Estados y cantidades</a>';
}
echo $v->encabezado($m['titulo'], $m['autor'] ?: '', $acciones);
?>
<div class="rejilla-2">
  <section class="tarjeta">
    <div class="grupo-form-titulo"><?= $v->icono('book') ?> Ficha bibliográfica <?= $gestion ? '' : 'del lector' ?></div>
    <div class="libro-activo" style="margin-bottom:24px">
      <?= $v->portadaZoom($m) ?>
      <div class="libro-activo-info"><span class="etiqueta"><?= $v->e($m['area'] ?: 'General') ?></span><h3><?= $v->e($m['titulo']) ?></h3><p class="sub"><?= $v->e($m['autor'] ?: 'Autor no registrado') ?></p><p style="margin-top:16px"><?= $v->disponibilidadHtml($m) ?></p></div>
    </div>
    <dl class="datos-grandes detalles-bibliograficos">
      <div><dt>Código</dt><dd class="mono"><?= $v->e($m['codigo']) ?></dd></div>
      <div><dt>Autor</dt><dd><?= $v->e($m['autor'] ?: '—') ?></dd></div>
      <div><dt>Editorial</dt><dd><?= $v->e($m['editorial'] ?: '—') ?></dd></div>
      <div><dt>Año</dt><dd><?= $v->e($m['anio'] ?: '—') ?></dd></div>
      <div><dt>Área</dt><dd><?= $v->e($m['area'] ?: '—') ?></dd></div>
      <div><dt>Nivel / grado</dt><dd><?= $v->e($m['nivel'] ?: '—') ?></dd></div>
      <div><dt>Tema</dt><dd><?= $v->e($m['tema'] ?: '—') ?></dd></div>
      <div><dt>Tipo de material</dt><dd><?= $v->e($m['tipo_nombre'] ?: ($fotos ? 'Libro' : '—')) ?></dd></div>
      <div><dt>Disponibilidad</dt><dd><?= $v->disponibilidadHtml($m) ?></dd></div>
    </dl>
    <?php if ($m['descripcion']): ?><h3>Descripción</h3><p><?= nl2br($v->e($m['descripcion'])) ?></p><?php endif; ?>
    <?php if ($fotos): ?>
    <section class="fotos-libro" aria-label="Fotografías del ejemplar">
      <h3>Fotografías del ejemplar <span class="sub">(<?= count($fotos) ?>)</span></h3>
      <p class="sub">Selecciona una fotografía para verla a tamaño completo en otra pestaña.</p>
      <div class="fotos-libro-rejilla">
        <?php foreach ($fotos as $i => $foto): ?>
        <button type="button" data-zoom-imagen data-src="<?= $v->e($foto['src']) ?>" data-alt="Fotografía <?= $i + 1 ?> de <?= $v->e($m['titulo']) ?>" aria-label="Ampliar fotografía <?= $i + 1 ?> de <?= $v->e($m['titulo']) ?>">
          <img src="<?= $v->e($foto['src']) ?>" alt="Fotografía <?= $i + 1 ?> de <?= $v->e($m['titulo']) ?>" width="<?= (int)$foto['width'] ?>" height="<?= (int)$foto['height'] ?>" loading="lazy" decoding="async">
          <span>Fotografía <?= $i + 1 ?><i class="lupa-imagen" aria-hidden="true"><?= $v->icono('search') ?></i></span>
        </button>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
  </section>

  <?php if ($gestion): ?>
  <section class="tarjeta">
    <h2>Información administrativa</h2>
    <dl class="datos-grandes">
      <dt>Ubicación física</dt><dd><strong><?= $v->e($m['ubicacion'] ?: 'Sin registrar') ?></strong></dd>
      <dt>Estado del registro</dt><dd><?= $m['activo'] ? 'Activo' : '<span class="estado est-gris">Inactivo</span>' ?></dd>
    </dl>
    <div class="cantidades">
      <div><span><?= (int)$m['cantidad_total'] ?></span>Total</div>
      <div class="c-verde"><span><?= (int)$m['disponibles'] ?></span>Disponibles</div>
      <div class="c-azul"><span><?= (int)$m['prestados'] ?></span>Prestados</div>
      <div class="c-ambar"><span><?= (int)$m['cantidad_deteriorada'] ?></span>Deteriorados</div>
      <div class="c-rojo"><span><?= (int)$m['cantidad_perdida'] ?></span>Perdidos</div>
    </div>
    <?php if ($activos): ?>
      <h3>Ejemplares fuera de la biblioteca</h3>
      <ul class="lista-simple">
      <?php foreach ($activos as $a): ?>
        <li><?= $v->e($v->nombreCompleto($a)) ?> <?= $a['grado'] ? '(' . $v->e($a['grado'] . ' ' . $a['seccion']) . ')' : '' ?> — vence <?= $v->fechaEs($a['fecha_vencimiento']) ?> <?= $v->estadoPrestamoHtml($a) ?></li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <?php else: ?>
  <section class="tarjeta"><h2><?= $v->icono('info') ?> ¿Cómo solicitar este libro?</h2><ol class="lista-simple"><li>Acércate al mostrador de biblioteca con tu identificación.</li><li>Indica el título o presenta esta ficha al personal.</li><li>El personal verificará la disponibilidad y registrará el préstamo según las reglas vigentes.</li></ol><div class="aviso aviso-info">Para ampliar un plazo de lectura, solicita la renovación directamente al personal de biblioteca antes del vencimiento.</div><a class="btn btn-primario" href="<?= $v->e($v->url('catalogo')) ?>">Entendido, volver al catálogo</a></section>
  <?php endif; ?>
</div>

<?php if ($gestion): ?>
<section class="tarjeta">
  <h2>Historial del material</h2>
  <?php if (!$movimientos): ?><p class="vacio">Sin movimientos registrados.</p><?php else: ?>
  <div class="tabla-envoltura"><table class="tabla">
    <thead><tr><th>Fecha y hora</th><th>Movimiento</th><th class="num">Cantidad</th><th>Observación</th><th>Responsable</th></tr></thead>
    <tbody><?php foreach ($movimientos as $mv): ?>
      <tr><td><?= $v->fechaEs($mv->fecha, true) ?></td><td><?= $v->e($mv->tipo->etiqueta()) ?></td>
          <td class="num"><?= $mv->cantidad ?></td><td><?= $v->e($mv->observacion) ?></td><td><?= $v->e($mv->responsableNombre) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
