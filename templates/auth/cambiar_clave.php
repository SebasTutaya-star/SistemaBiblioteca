<?= $v->encabezado('Mi cuenta', 'Datos de tu cuenta y seguridad de acceso.') ?>
<?php if ($u->debeCambiarClave()): ?>
  <div class="aviso aviso-info">
    <?php if ($esPersonal && $cambioObligatorio): ?>
      Ingresa tu contraseña temporal en «Contraseña actual» y guarda una nueva. Después podrás editar tu DNI, nombres y apellidos en esta misma pantalla.
    <?php else: ?>
      Por seguridad, cambie su contraseña inicial antes de continuar.
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php if ($error): ?><div class="aviso aviso-error"><?= $v->e($error) ?></div><?php endif; ?>
<div class="cuenta-panel"><section class="perfil-carnet"><small>Cuenta de biblioteca escolar</small><h2><?= $v->e($u->nombreCompleto()) ?></h2><span><?= $v->e($u->rol()->etiqueta()) ?><?= $u->tipoLector() ? ' · ' . $v->e($u->tipoLector()->etiqueta()) : '' ?></span><div class="perfil-datos"><div><small>DNI</small><strong><?= $v->e($u->dni()) ?></strong></div><div><small>Correo institucional</small><strong><?= $v->e($u->correo()) ?></strong></div></div></section>
<?php if ($puedeEditarPerfil): ?>
<form method="post" class="tarjeta" action="<?= $v->e($v->url('cambiar_clave')) ?>">
  <?= $v->csrfCampo() ?>
  <input type="hidden" name="accion" value="guardar_perfil">
  <h2 class="grupo-form-titulo"><?= $v->icono('person') ?> Editar perfil</h2>
  <div class="rejilla-form">
    <?php foreach (['dni' => 'DNI', 'nombres' => 'Nombres', 'apellidos' => 'Apellidos'] as $campo => $etiqueta): ?>
    <label for="perfil-<?= $campo ?>"><?= $etiqueta ?>
      <input id="perfil-<?= $campo ?>" name="<?= $campo ?>" value="<?= $v->e($perfil[$campo]) ?>" required
        <?= $campo === 'dni' ? 'inputmode="numeric" pattern="[0-9]{8,12}" maxlength="12"' : 'maxlength="100"' ?>
        <?php if (isset($erroresPerfil[$campo])): ?>aria-invalid="true" aria-describedby="error-perfil-<?= $campo ?>"<?php endif; ?>>
      <?php if (isset($erroresPerfil[$campo])): ?><span class="error-campo" id="error-perfil-<?= $campo ?>" role="alert"><?= $v->e($erroresPerfil[$campo]) ?></span><?php endif; ?>
    </label>
    <?php endforeach; ?>
  </div>
  <div class="botonera izquierda"><button class="btn btn-primario">Guardar perfil</button></div>
</form>
<?php endif; ?>
<form method="post" class="tarjeta" action="<?= $v->e($v->url('cambiar_clave')) ?>">
  <?= $v->csrfCampo() ?><div class="grupo-form-titulo"><?= $v->icono('key') ?> Cambiar contraseña</div>
  <label>Contraseña actual <span class="campo-icono"><input type="password" name="actual" required autocomplete="current-password"></span></label>
  <label>Nueva contraseña <span class="campo-icono"><input type="password" name="clave" required minlength="8" autocomplete="new-password"></span></label>
  <label>Repita la nueva contraseña <span class="campo-icono"><input type="password" name="clave2" required minlength="8" autocomplete="new-password"></span></label>
  <p class="nota">Mínimo 8 caracteres, con letras y números. No use su DNI.</p>
  <button class="btn btn-primario">Guardar</button>
</form></div>
