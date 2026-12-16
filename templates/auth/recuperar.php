<div class="auth-recuperar">
  <div class="recuperar-identidad"><img src="assets/img/insignia-san-juan.png?v=institucion-1" alt="Escudo oficial I.E. San Juan"><h1>Recuperar contraseña</h1><p class="sub">Ingresa tu correo institucional escolar para recibir un enlace seguro de restauración de acceso.</p></div>
  <section class="tarjeta">
    <div class="pasos" aria-label="Pasos de recuperación"><span class="paso activo">1. Correo institucional</span><span class="paso <?= $enviado ? 'activo' : '' ?>">2. Enlace por correo</span><span class="paso">3. Nueva contraseña</span></div>
    <?php if ($enviado): ?>
      <div class="aviso aviso-ok" role="status"><?= $v->icono('check') ?> Si el correo está registrado y activo, recibirá un enlace para crear una nueva contraseña. Revise también la carpeta de spam.</div>
    <?php else: ?>
      <div class="tabs" aria-label="Tipo de cuenta"><button type="button" class="activo" data-rol-acceso="estudiante" aria-pressed="true"><?= $v->icono('school') ?> Estudiante</button><button type="button" data-rol-acceso="personal" aria-pressed="false"><?= $v->icono('person') ?> Docente o personal</button></div>
      <form method="post" action="<?= $v->e($v->url('recuperar')) ?>">
        <?= $v->csrfCampo() ?>
        <label>Correo institucional<div class="campo-icono"><?= $v->icono('mail') ?><input type="email" name="correo" required autofocus autocomplete="email" placeholder="estudiante@iesanjuan.edu.pe"></div></label>
        <button class="btn btn-primario btn-bloque"><?= $v->icono('mail') ?> Enviar enlace de recuperación</button>
      </form>
    <?php endif; ?>
    <div class="login-nota" id="ayuda-acceso"><?= $v->icono('info') ?><div><strong>Orientación al lector</strong><p id="nota-acceso">Revise su carpeta de correo no deseado. Si no recuerda su correo registrado, acérquese al mostrador de biblioteca con su DNI.</p></div></div>
    <a class="enlace-sec" href="<?= $v->e($v->url('login')) ?>"><?= $v->icono('back') ?> Volver al inicio de sesión</a>
  </section>
</div>
