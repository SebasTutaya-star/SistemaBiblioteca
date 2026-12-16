<?= $v->encabezado('Usuarios', $total . ' cuenta(s)', '<a class="btn" href="' . $v->e($v->url('padron')) . '">Importar padrón</a> <a class="btn btn-primario" href="' . $v->e($v->url('usuario_form')) . '">+ Nuevo usuario</a>') ?>
<form method="get" class="buscador tarjeta" action="index.php">
  <input type="hidden" name="p" value="usuarios">
  <div class="fila-busqueda">
    <input type="search" name="q" value="<?= $v->e($texto) ?>" placeholder="DNI, nombre o correo…">
    <select name="rol"><option value="">Todos los roles</option><?php foreach ($roles as $k => $etq): ?><option value="<?= $v->e($k) ?>" <?= $k === $rol ? 'selected' : '' ?>><?= $v->e($etq) ?></option><?php endforeach; ?></select>
    <select name="estado"><option value="">Activos e inactivos</option><option value="1" <?= $estado === '1' ? 'selected' : '' ?>>Solo activos</option><option value="0" <?= $estado === '0' ? 'selected' : '' ?>>Solo inactivos</option></select>
    <button class="btn btn-primario">Buscar</button>
  </div>
</form>
<div class="tabla-envoltura"><table class="tabla">
  <thead><tr><th>Nombre</th><th>DNI</th><th>Correo</th><th>Rol</th><th>Grado</th><th>Estado</th><th>Último acceso</th><th></th></tr></thead>
  <tbody><?php foreach ($lista as $r): ?>
    <tr class="<?= $r->estaActivo() ? '' : 'inactivo' ?>">
      <td><div class="material-celda"><span class="avatar"><?= $v->e(mb_substr($r->nombres(), 0, 1) . mb_substr($r->apellidos(), 0, 1)) ?></span><strong><?= $v->e($r->apellidos() . ', ' . $r->nombres()) ?></strong></div></td>
      <td><?= $v->e($r->dni()) ?></td>
      <td><small><?= $v->e($r->correo()) ?></small></td>
      <td><?= $v->e($r->rol()->etiqueta()) ?><?= $r->tipoLector() ? '<br><small>' . $v->e($r->tipoLector()->etiqueta()) . '</small>' : '' ?></td>
      <td><?= $v->e(trim(($r->grado() ?? '') . ' ' . ($r->seccion() ?? ''))) ?: '—' ?></td>
      <td><?= $r->estaActivo() ? '<span class="estado est-verde">Activo</span>' : '<span class="estado est-gris">Inactivo</span>' ?></td>
      <td><small><?= $v->fechaEs($r->ultimoAcceso(), true) ?></small></td>
      <td class="acciones-fila">
        <a href="<?= $v->e($v->url('usuario_form', ['id' => $r->id()])) ?>">Editar</a>
        <form method="post" action="<?= $v->e($v->url('usuarios', array_filter(['q' => $texto, 'rol' => $rol]))) ?>" class="en-linea">
          <?= $v->csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$r->id() ?>">
          <?php if ((int)$r->id() !== $actorId): ?>
            <button class="enlace" name="accion" value="estado" data-confirmar="<?= $r->estaActivo() ? '¿Desactivar esta cuenta?' : '¿Activar esta cuenta?' ?>"><?= $r->estaActivo() ? 'Desactivar' : 'Activar' ?></button>
          <?php endif; ?>
          <button class="enlace" name="accion" value="restablecer" data-confirmar="¿Restablecer la contraseña al DNI?">Clave = DNI</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?></tbody>
</table></div>
<?= $v->enlacesPaginacion($total, $limite, $pag, 'usuarios', array_filter(['q' => $texto, 'rol' => $rol, 'estado' => $estado])) ?>
