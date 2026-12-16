<?= $v->encabezado('Mis Préstamos en Curso', 'Consulta las fechas límite de devolución y tus entregas pendientes.') ?>
<div class="cupo" style="margin:0 0 20px"><div class="cupo-top"><span><?= $v->icono('book') ?> Cupo de préstamos ordinarios</span><span><?= $activosEnCurso ?><?= $limiteCupo ? ' de ' . $limiteCupo : '' ?> libro(s)</span></div><?php if ($limiteCupo): ?><progress value="<?= min($limiteCupo, $activosEnCurso) ?>" max="<?= $limiteCupo ?>" aria-label="Cupo de préstamos utilizado"></progress><?php endif; ?></div>
<?php if (!empty($pendientes)): ?>
<section class="tarjeta">
  <h2>Textos anuales pendientes de entrega</h2>
  <div class="tabla-envoltura"><table class="tabla">
    <thead><tr><th>Libro</th><th>Fecha límite de devolución</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($pendientes as $r): ?>
      <tr><td><strong><?= $v->e($r['titulo']) ?></strong><br><small><?= $v->e($r['codigo']) ?></small></td>
        <td><?= $v->fechaEs($r['fecha_limite']) ?></td>
        <td><span class="estado est-ambar">Entrega pendiente</span>
          <?php if ($r['fecha_limite'] < $v->hoy()): ?><br><small>El plazo programado ya pasó.</small><?php endif; ?>
        </td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<div class="tabs" data-tabs role="tablist" aria-label="Mis lecturas"><button type="button" id="tab-activos" data-panel="activos" role="tab" aria-controls="activos" aria-selected="true"><?= $v->icono('book') ?> Activos (<?= count($activos) ?>)</button><button type="button" id="tab-historial" data-panel="historial" role="tab" aria-controls="historial" aria-selected="false"><?= $v->icono('clock') ?> Devueltos (<?= $total ?>)</button></div>
<section id="activos" role="tabpanel" aria-labelledby="tab-activos">
<?php if (!$activos): ?><div class="vacio">No tienes libros prestados. <a href="<?= $v->e($v->url('catalogo')) ?>">Busca tu próxima lectura en el catálogo.</a></div><?php endif; ?>
<?php foreach ($activos as $r): ?>
<article class="tarjeta"><div class="ficha-cab"><span class="sobrelinea"><?= $v->icono('calendar') ?> <?= ($r['anio_anual'] ?? null) !== null ? 'Préstamo anual ' . (int)$r['anio_anual'] : 'Plazo de lectura' ?> · <?= $v->e($r['codigo']) ?></span><?= $v->estadoPrestamoHtml($r) ?></div><div class="libro-activo"><?= $v->portada($r) ?><div class="libro-activo-info"><h3><a href="<?= $v->e($v->url('material_ver', ['id' => $r['material_id']])) ?>"><?= $v->e($r['titulo']) ?></a></h3><p class="sub"><?= $v->e($r['autor']) ?></p><div class="fechas-prestamo"><div>Fecha de retiro<strong><?= $v->fechaEs($r['fecha_prestamo']) ?></strong></div><div>Fecha límite de devolución<strong><?= $v->fechaEs($r['fecha_vencimiento']) ?></strong><?= $r['renovaciones'] ? '<small>Plazo ampliado</small>' : '' ?></div></div><details class="ayuda-panel"><summary>¿Cómo solicitar una ampliación de lectura?</summary><p style="margin-top:12px">Acércate al personal de biblioteca antes del vencimiento e indica el motivo. El personal revisará tu solicitud y registrará la autorización.</p></details></div></div></article>
<?php endforeach; ?>
<div class="ayuda-panel"><h3>¿Planeando tu siguiente lectura?</h3><p>Explora obras de historia, ciencia y literatura en el catálogo escolar.</p><a class="btn btn-primario" href="<?= $v->e($v->url('catalogo')) ?>">Explorar Catálogo San Juan <?= $v->icono('arrow') ?></a></div>
</section>
<section id="historial" role="tabpanel" aria-labelledby="tab-historial" hidden>
<div class="perfil-carnet"><small>Carnet bibliotecario escolar</small><h2><?= $v->e($u->nombreCompleto()) ?></h2><p><?= $v->e($u->grado() ? $u->grado() . ' · Sección ' . $u->seccion() : $u->etiquetaPerfil()) ?></p><div class="perfil-datos"><div><small>DNI del lector</small><strong><?= $v->e($u->dni()) ?></strong></div><div><small>Biblioteca</small><strong>I.E. San Juan</strong></div></div></div>
<div class="seccion-titulo"><h2>Historial de lecturas</h2><a class="btn btn-chico" href="<?= $v->e($v->url('cambiar_clave')) ?>">Mi cuenta <?= $v->icono('person') ?></a></div>
<?php if (!$historial): ?><div class="vacio">Aún no tienes préstamos devueltos.</div><?php else: ?>
<div class="tabla-envoltura"><table class="tabla"><thead><tr><th>Obra bibliográfica</th><th>Retiro</th><th>Devolución</th><th>Estado de retorno</th></tr></thead><tbody>
<?php foreach ($historial as $r): ?><tr><td><div class="material-celda"><?= $v->portada($r, 'portada-mini') ?><div><strong><?= $v->e($r['titulo']) ?></strong><br><small><?= $v->e($r['autor']) ?></small></div></div></td><td><?= $v->fechaEs($r['fecha_prestamo']) ?></td><td><?= $v->fechaEs($r['estado'] === 'repuesto' ? $r['fecha_reposicion'] : $r['fecha_devolucion']) ?></td><td><span class="estado <?= $r['estado'] === 'repuesto' ? 'est-gris' : 'est-verde' ?>"><?= $r['estado'] === 'repuesto' ? 'Repuesto' : 'Devuelto' ?></span></td></tr><?php endforeach; ?>
</tbody></table></div>
<?= $v->enlacesPaginacion($total, $limite, $pag, 'mis_prestamos', []) ?>
<?php endif; ?>
<div class="ayuda-panel"><h3><?= $v->icono('shield') ?> Expediente de lecturas</h3><p>Este historial presenta los préstamos y devoluciones registrados por el personal de la Biblioteca Escolar I.E. San Juan.</p></div>
</section>
