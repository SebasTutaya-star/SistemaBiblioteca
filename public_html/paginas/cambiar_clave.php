<?php
// Configuración de la cuenta del usuario autenticado.
$u = usuario();
$error = null;
$erroresPerfil = [];
$puedeEditarPerfil = in_array($u['rol'], ['bibliotecaria', 'auxiliar', 'admin'], true)
    && !($u['debe_cambiar_clave'] && !empty($GLOBALS['CONFIG']['forzar_cambio_clave_inicial']));
$perfil = array_intersect_key($u, array_flip(['dni', 'nombres', 'apellidos']));
if (es_post()) {
    csrf_verificar();
    if (p('accion') === 'guardar_perfil') {
        if (!$puedeEditarPerfil) {
            http_response_code(403);
            $error = 'Tu cuenta no tiene permiso para editar estos datos.';
        } else {
            foreach (array_keys($perfil) as $campo) {
                $perfil[$campo] = is_string($_POST[$campo] ?? null) ? trim($_POST[$campo]) : '';
            }
            if (!preg_match('/^[0-9]{8,12}$/D', $perfil['dni'])) {
                $erroresPerfil['dni'] = 'El DNI debe tener entre 8 y 12 dígitos.';
            } elseif (valor('SELECT id FROM usuarios WHERE dni = ? AND id <> ?', [$perfil['dni'], $u['id']])) {
                $erroresPerfil['dni'] = 'Ya existe un usuario con ese DNI.';
            }
            foreach (['nombres', 'apellidos'] as $campo) {
                if ($perfil[$campo] === '' || mb_strlen($perfil[$campo]) > 100) {
                    $erroresPerfil[$campo] = 'Escribe entre 1 y 100 caracteres.';
                }
            }
            if (!$erroresPerfil) {
                try {
                    q('UPDATE usuarios SET dni = ?, nombres = ?, apellidos = ? WHERE id = ? AND rol = ? AND activo = 1',
                        [$perfil['dni'], $perfil['nombres'], $perfil['apellidos'], $u['id'], $u['rol']]);
                    flash('ok', 'Cambios del perfil guardados.');
                    redirigir('cambiar_clave');
                } catch (PDOException $ex) {
                    if ((int)($ex->errorInfo[1] ?? 0) !== 1062) throw $ex;
                    $erroresPerfil['dni'] = 'Ya existe un usuario con ese DNI.';
                }
            }
        }
    } else {
        $actual = (string)($_POST['actual'] ?? '');
        $nueva  = (string)($_POST['clave'] ?? '');
        $hash = valor('SELECT clave_hash FROM usuarios WHERE id = ?', [$u['id']]);
        if (!password_verify($actual, $hash)) {
            $error = 'La contraseña actual no es correcta.';
        } elseif ($actual === $nueva) {
            $error = 'La nueva contraseña debe ser distinta de la actual.';
        } else {
            $error = validar_clave_nueva($nueva, (string)($_POST['clave2'] ?? ''), $u);
        }
        if (!$error) {
            q('UPDATE usuarios SET clave_hash = ?, debe_cambiar_clave = 0 WHERE id = ?', [password_hash($nueva, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('ok', 'Su contraseña fue actualizada.');
            redirigir('inicio');
        }
    }
}
pagina_inicio('Mi cuenta');
encabezado('Mi cuenta', 'Datos de tu cuenta y seguridad de acceso.');
?>
<?php if ($u['debe_cambiar_clave']): ?>
  <div class="aviso aviso-info">Por seguridad, cambie su contraseña inicial antes de continuar.</div>
<?php endif; ?>
<?php if ($error): ?><div class="aviso aviso-error"><?= e($error) ?></div><?php endif; ?>
<div class="cuenta-panel"><section class="perfil-carnet"><small>Cuenta de biblioteca escolar</small><h2><?= e(nombre_completo($u)) ?></h2><span><?= e(ROLES[$u['rol']]) ?><?= $u['tipo_lector'] ? ' · ' . e(ucfirst($u['tipo_lector'])) : '' ?></span><div class="perfil-datos"><div><small>DNI</small><strong><?= e($u['dni']) ?></strong></div><div><small>Correo institucional</small><strong><?= e($u['correo']) ?></strong></div></div></section>
<?php if ($puedeEditarPerfil): ?>
<form method="post" class="tarjeta" action="<?= e(url('cambiar_clave')) ?>">
  <?= csrf_campo() ?>
  <input type="hidden" name="accion" value="guardar_perfil">
  <h2 class="grupo-form-titulo"><?= icono('person') ?> Editar perfil</h2>
  <div class="rejilla-form">
    <?php foreach (['dni' => 'DNI', 'nombres' => 'Nombres', 'apellidos' => 'Apellidos'] as $campo => $etiqueta): ?>
    <label for="perfil-<?= $campo ?>"><?= $etiqueta ?>
      <input id="perfil-<?= $campo ?>" name="<?= $campo ?>" value="<?= e($perfil[$campo]) ?>" required
        <?= $campo === 'dni' ? 'inputmode="numeric" pattern="[0-9]{8,12}" maxlength="12"' : 'maxlength="100"' ?>
        <?php if (isset($erroresPerfil[$campo])): ?>aria-invalid="true" aria-describedby="error-perfil-<?= $campo ?>"<?php endif; ?>>
      <?php if (isset($erroresPerfil[$campo])): ?><span class="error-campo" id="error-perfil-<?= $campo ?>" role="alert"><?= e($erroresPerfil[$campo]) ?></span><?php endif; ?>
    </label>
    <?php endforeach; ?>
  </div>
  <div class="botonera izquierda"><button class="btn btn-primario">Guardar perfil</button></div>
</form>
<?php endif; ?>
<form method="post" class="tarjeta" action="<?= e(url('cambiar_clave')) ?>">
  <?= csrf_campo() ?><div class="grupo-form-titulo"><?= icono('key') ?> Cambiar contraseña</div>
  <label>Contraseña actual <span class="campo-icono"><input type="password" name="actual" required autocomplete="current-password"></span></label>
  <label>Nueva contraseña <span class="campo-icono"><input type="password" name="clave" required minlength="8" autocomplete="new-password"></span></label>
  <label>Repita la nueva contraseña <span class="campo-icono"><input type="password" name="clave2" required minlength="8" autocomplete="new-password"></span></label>
  <p class="nota">Mínimo 8 caracteres, con letras y números. No use su DNI.</p>
  <button class="btn btn-primario">Guardar</button>
</form></div>
<?php pagina_fin();
