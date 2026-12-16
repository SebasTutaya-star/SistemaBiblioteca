<?= $v->encabezado('Roles y permisos', 'Funcionalidades que ve cada rol. Para cambiar el rol de una persona, edite su cuenta en Usuarios.') ?>
<div class="ayuda-panel" style="margin-bottom:20px"><h3><?= $v->icono('shield') ?> Perfiles de acceso de la biblioteca</h3><p>Consulta las funciones habilitadas para cada rol. Para asignar otro perfil a una persona, actualiza su cuenta desde Usuarios.</p><a class="btn" href="<?= $v->e($v->url('usuarios')) ?>">Gestionar usuarios</a></div>
<div class="tabla-envoltura tarjeta"><table class="tabla matriz">
  <thead><tr><th>Funcionalidad</th><th>Requisito</th>
    <?php foreach ($roles as $k => $nombre): ?><th class="centro"><?= $v->e($nombre) ?><br><small><?= (int)($conteo[$k] ?? 0) ?> activa(s)</small></th><?php endforeach; ?></tr></thead>
  <tbody>
    <tr><td>Iniciar sesión, cambiar y recuperar contraseña</td><td>RF-01 a RF-06</td><?php foreach ($roles as $k => $nombre): ?><td class="centro si">✓</td><?php endforeach; ?></tr>
    <?php foreach ($permisos as [$rolesPerm, $desc, $rf]): ?>
      <tr><td><?= $v->e($desc) ?></td><td><?= $v->e($rf) ?></td>
        <?php foreach ($roles as $k => $nombre): ?><td class="centro <?= in_array($k, $rolesPerm, true) ? 'si' : 'no' ?>"><?= in_array($k, $rolesPerm, true) ? '✓' : '—' ?></td><?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table></div>
<p class="nota">Los permisos se verifican en el servidor en cada página, no solo ocultando opciones del menú.</p>
