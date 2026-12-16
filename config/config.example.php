<?php
declare(strict_types=1);

/**
 * Configuración del sistema (fuera de public_html para máxima seguridad en cPanel).
 *
 * 1. Copie este archivo como config/config.php (o public_html/config/config.php en modo legado).
 * 2. Complete las credenciales de la base de datos creada en cPanel > Bases de datos MySQL.
 * 3. Nunca versione config/config.php en Git.
 */
return [
    'app_nombre' => 'Biblioteca I.E.P. San Juan',
    // URL pública sin barra final. Ej.: https://biblioteca.iesanjuan.edu.pe
    'url_base'   => 'https://biblioteca.iesanjuan.edu.pe',
    'debug'      => false,
    'zona_horaria' => 'America/Lima',

    'db' => [
        'host' => 'localhost',
        'name' => 'bbsjuan_biblioteca',
        'user' => 'bbsjuan_biblio',
        'pass' => 'CAMBIE_ESTA_CLAVE',
    ],

    // Correo remitente para recuperación de contraseña (RF-05).
    'correo_remitente' => 'no-responder@iesanjuan.edu.pe',

    // Exigir cambio de contraseña en el primer ingreso (clave inicial = DNI, RF-43).
    'forzar_cambio_clave_inicial' => true,
];
