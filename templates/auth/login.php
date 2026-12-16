<div class="login">
  <form method="post" class="login-form" action="<?= $v->e($v->url('login')) ?>">
    <?= $v->csrfCampo() ?>
    <div class="login-identidad"><img src="assets/img/insignia-san-juan.png?v=institucion-1" alt="Escudo oficial I.E. San Juan"><div><span class="sobrelinea">Portal institucional seguro</span><h1>Iniciar sesión</h1><p class="sub">Sistema de préstamos y consulta bibliográfica</p></div></div>
    <?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= $v->e($error) ?></div><?php endif; ?>
    <label>Correo institucional<div class="campo-icono"><?= $v->icono('mail') ?><input type="email" name="correo" value="<?= $v->e($correo) ?>" required autofocus autocomplete="username" placeholder="nombre@iesanjuan.edu.pe"></div></label>
    <div class="label-fila"><label for="clave-login">Contraseña institucional</label><a href="<?= $v->e($v->url('recuperar')) ?>">¿Olvidaste tu contraseña?</a></div>
    <div class="campo-icono"><?= $v->icono('key') ?><input type="password" name="clave" id="clave-login" required autocomplete="current-password" placeholder="Ingresa tu clave de acceso"></div>
    <label class="check recordar-correo"><input type="checkbox" id="recordar-correo"> Recordar mi correo en este equipo</label>
    <div class="login-nota"><?= $v->icono('info') ?><div><strong>Primer ingreso</strong><p>Usa el correo registrado en la biblioteca. Si tu cuenta se creó desde el padrón escolar, usa tu DNI como contraseña inicial y cámbiala al entrar.</p></div></div>
    <button class="btn btn-primario btn-bloque">Ingresar al Sistema <?= $v->icono('arrow') ?></button>
    <p class="login-ayuda"><a href="#ayuda-acceso">¿Problemas con tu cuenta? Consulta la orientación al lector</a></p>
  </form>
  <aside class="login-aside">
    <section class="reglamento"><span class="sobrelinea"><?= $v->icono('school') ?> Comunidad sanjuanista · <?= date('Y') ?></span><h2>Excelencia, Estudio y Disciplina</h2><p>Explora los recursos de aprendizaje de tu biblioteca y acompaña tu formación con nuevas lecturas.</p><ul><li><?= $v->icono('book') ?><div><strong>Catálogo bibliográfico escolar</strong><small>Consulta títulos, autores y disponibilidad de materiales.</small></div></li><li><?= $v->icono('calendar') ?><div><strong>Préstamos y devoluciones</strong><small>Revisa las fechas de entrega y mantén tus lecturas al día.</small></div></li><li><?= $v->icono('school') ?><div><strong>Lectura para toda la comunidad</strong><small>Un espacio para estudiantes, docentes y personal de biblioteca.</small></div></li></ul></section>
    <section class="tarjeta" id="ayuda-acceso"><div class="grupo-form-titulo"><?= $v->icono('info') ?> Mesa de ayuda escolar</div><p class="nota">Si no recuerda su correo o tiene dificultades con su cuenta, acérquese al personal de biblioteca con su DNI. Para recuperar una contraseña, utilice el correo registrado.</p><a class="enlace-sec" href="<?= $v->e($v->url('recuperar')) ?>">Recuperar acceso <?= $v->icono('arrow') ?></a></section>
  </aside>
</div>
