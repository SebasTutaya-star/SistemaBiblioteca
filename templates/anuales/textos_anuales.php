<?= $v->encabezado('Textos escolares anuales', 'Gestione los títulos y las cantidades del inventario anual.',
    '<a class="btn" href="' . $v->e($v->url('prestamos_anuales')) . '">‹ Préstamos anuales</a> '
    . '<a class="btn" href="' . $v->e($v->url('asignaturas_anuales')) . '">Configurar asignaturas</a> '
    . '<a class="btn btn-primario" href="' . $v->e($v->url('material_form')) . '">+ Agregar título</a>') ?>
<p class="nota">Para habilitar un título, use una de las áreas configuradas y el tipo Texto escolar.
  Para retirarlo de futuras entregas, inactívelo desde Estados y cantidades. Los préstamos existentes se pueden cerrar normalmente.</p>
<?php if (!$textos): ?>
  <div class="vacio">Aún no hay textos escolares para las asignaturas configuradas.</div>
<?php else: ?>
  <div class="tabla-envoltura"><table class="tabla">
    <thead><tr><th>Título</th><th>Área y nivel</th><th>Total</th><th>Disponibles</th><th>Prestados</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($textos as $m): ?>
      <tr>
        <td><strong><?= $v->e($m['titulo']) ?></strong><br><small><?= $v->e($m['codigo']) ?></small></td>
        <td><?= $v->e($m['area']) ?><br><small><?= $v->e($m['nivel']) ?></small></td>
        <td><?= (int)$m['cantidad_total'] ?></td>
        <td><?= (int)$m['disponibles'] ?></td>
        <td><?= (int)$m['prestados'] ?></td>
        <td><?= $m['activo'] ? 'Activo' : 'Inactivo' ?></td>
        <td class="acciones-fila">
          <a class="btn btn-chico" href="<?= $v->e($v->url('material_form', ['id' => $m['id']])) ?>">Editar título y cantidad</a>
          <a class="btn btn-chico" href="<?= $v->e($v->url('material_estado', ['id' => $m['id']])) ?>">Estados y cantidades</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
