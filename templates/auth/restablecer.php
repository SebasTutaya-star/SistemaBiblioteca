<div class="auth-recuperar"><div class="recuperar-identidad"><img src="assets/img/insignia-san-juan.png?v=institucion-1" alt="Insignia I.E. San Juan"><p class="sobrelinea">Biblioteca escolar · Acceso seguro</p></div><div class="tarjeta" id="ayuda-acceso">
  <h1>Nueva contraseña</h1>
  <?php if (!$reg): ?>
    <div class="aviso aviso-error">El enlace no es válido o ya expiró. Solicite uno nuevo.</div>
    <a class="enlace-sec" href="<?= $v->e($v->url('recuperar')) ?>">Solicitar otro enlace</a>
  <?php else: ?>
    <?php if ($error): ?><div class="aviso aviso-error"><?= $v->e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= $v->e($v->url('restablecer')) ?>">
      <?= $v->csrfCampo() ?>
      <input type="hidden" name="token" value="<?= $v->e($token) ?>">
      <label>Nueva contraseña <span class="campo-icono"><input type="password" name="clave" required minlength="8" autocomplete="new-password"></span></label>
      <label>Repita la contraseña <span class="campo-icono"><input type="password" name="clave2" required minlength="8" autocomplete="new-password"></span></label>
      <p class="nota">Mínimo 8 caracteres, con letras y números.</p>
      <button class="btn btn-primario btn-bloque">Guardar contraseña</button>
    </form>
  <?php endif; ?>
<a class="enlace-sec" href="<?= $v->e($v->url('login')) ?>">Volver al inicio de sesión</a></div>
</div>
