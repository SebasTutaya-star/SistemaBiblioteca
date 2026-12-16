<?= $v->encabezado($obj ? 'Editar usuario' : 'Registrar usuario', $obj ? $obj->nombreCompleto() : 'Para ingresos durante el año: traslados, incorporaciones u otros casos.') ?>
<form method="post" class="tarjeta formulario" action="<?= $v->e($v->url('usuario_form')) ?>" id="form-usuario">
  <?= $v->csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="grupo-form-titulo"><?= $v->icono('users') ?> Identidad y perfil del usuario</div>
  <div class="rejilla-form">
    <label>DNI *<input name="dni" value="<?= $v->e($d['dni']) ?>" inputmode="numeric" maxlength="12" required><?= $v->errorCampo($errores, 'dni') ?></label>
    <label>Correo institucional *<input type="email" name="correo" value="<?= $v->e($d['correo']) ?>" required><?= $v->errorCampo($errores, 'correo') ?></label>
    <label>Nombres *<input name="nombres" value="<?= $v->e($d['nombres']) ?>" required maxlength="100"><?= $v->errorCampo($errores, 'nombres') ?></label>
    <label>Apellidos *<input name="apellidos" value="<?= $v->e($d['apellidos']) ?>" required maxlength="100"><?= $v->errorCampo($errores, 'apellidos') ?></label>
    <label>Rol *
      <select name="rol" id="f-rol"><?php foreach ($roles as $k => $etq): ?><option value="<?= $v->e($k) ?>" <?= $k === $d['rol'] ? 'selected' : '' ?>><?= $v->e($etq) ?></option><?php endforeach; ?></select><?= $v->errorCampo($errores, 'rol') ?>
    </label>
    <label class="solo-lector" <?= $d['rol'] === 'lector' ? '' : 'hidden' ?>>Tipo de lector
      <select name="tipo_lector" id="f-tipo"><option value="estudiante" <?= $d['tipo_lector'] === 'estudiante' ? 'selected' : '' ?>>Estudiante</option><option value="docente" <?= $d['tipo_lector'] === 'docente' ? 'selected' : '' ?>>Docente</option></select><?= $v->errorCampo($errores, 'tipo_lector') ?>
    </label>
    <label class="solo-estudiante" <?= $d['rol'] === 'lector' && $d['tipo_lector'] !== 'docente' ? '' : 'hidden' ?>>Grado<input name="grado" value="<?= $v->e($d['grado']) ?>" maxlength="20" placeholder="Ej.: 4to"></label>
    <label class="solo-estudiante" <?= $d['rol'] === 'lector' && $d['tipo_lector'] !== 'docente' ? '' : 'hidden' ?>>Sección<input name="seccion" value="<?= $v->e($d['seccion']) ?>" maxlength="10" placeholder="Ej.: A"></label>
  </div>
  <?php if (!$obj): ?><p class="nota">La contraseña inicial será el DNI y se pedirá cambiarla en el primer ingreso.</p><?php endif; ?>
  <div class="botonera"><a class="btn" href="<?= $v->e($v->url('usuarios')) ?>">Cancelar</a><button class="btn btn-primario">Guardar</button></div>
</form>
