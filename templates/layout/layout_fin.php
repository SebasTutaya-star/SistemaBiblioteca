<?php
/**
 * @var \Biblioteca\Presentation\View\ViewHelper $v
 * @var \Biblioteca\Domain\Cuentas\Entity\Usuario|null $usuario
 * @var string $actual
 */
?></main>
<?php if ($usuario):
    $items = [['inicio', 'Inicio', 'home', null], ['catalogo', 'Catálogo', 'book', 'catalogo.consultar']];
    if ($usuario->esLector()) {
        $items[] = ['mis_prestamos', 'Préstamos', 'list', 'historial.propio'];
        $items[] = ['mis_prestamos#historial', 'Historial', 'clock', 'historial.propio'];
    } elseif ($v->puede($usuario, 'prestamos.gestionar')) {
        $items[] = ['prestamos', 'Préstamos', 'swap', 'prestamos.gestionar'];
        $items[] = ['historial', 'Historial', 'clock', 'historial.general'];
    } elseif ($v->puede($usuario, 'usuarios.gestionar')) {
        $items[] = ['usuarios', 'Usuarios', 'users', 'usuarios.gestionar'];
        $items[] = ['padron', 'Padrón', 'upload', 'usuarios.gestionar'];
    }
?>
<nav class="nav-inferior" aria-label="Navegación móvil">
<?php foreach ($items as [$pag, $etq, $ico, $perm]): if ($perm && !$v->puede($usuario, $perm)) continue; $partes = explode('#', $pag); ?><a href="<?= $v->e($v->url($partes[0]) . (isset($partes[1]) ? '#' . $partes[1] : '')) ?>" class="<?= $actual === $partes[0] && !isset($partes[1]) ? 'activo' : '' ?>"><?= $v->icono($ico) ?><span><?= $v->e($etq) ?></span></a><?php endforeach; ?>
<button type="button" class="abrir-menu" aria-label="Más opciones" aria-controls="menu-lateral" aria-expanded="false"><?= $v->icono('more_horiz') ?><span>Más</span></button>
</nav>
<footer class="pie-app"><span>Biblioteca Escolar · I.E. San Juan</span><span><?= date('Y') ?> · San Juan Bautista, Ayacucho</span></footer>
<?php else: ?>
<footer class="auth-footer"><span>I.E. San Juan · <?= date('Y') ?> · Sistema de gestión bibliotecaria</span><span>San Juan Bautista · Ayacucho</span></footer>
<?php endif; ?>
<dialog class="visor-imagen" aria-label="Imagen ampliada"><form method="dialog"><button class="visor-cerrar" aria-label="Cerrar imagen ampliada"><?= $v->icono('close') ?></button></form><img src="" alt=""></dialog>
<button type="button" class="pwa-instalar" hidden data-pwa-instalar aria-label="Instalar Biblioteca San Juan en este dispositivo"><?= $v->icono('download') ?><span>Instalar aplicación</span></button>
<script src="assets/js/movimiento.js?v=stitch-8" defer></script>
<script src="assets/js/app.js?v=stitch-14" defer></script>
<script src="assets/js/interfaz.js?v=stitch-8" defer></script>
<script src="assets/js/bienvenida.js?v=stitch-8" defer></script>
</body></html>
