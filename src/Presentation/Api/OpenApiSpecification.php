<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Api;

/**
 * Especificación OpenAPI 3.0.3 de la API REST v1 del Sistema de Gestión Bibliotecaria.
 */
final class OpenApiSpecification
{
    /** @return array<string, mixed> */
    public static function construir(string $serverUrl = ''): array
    {
        $base = $serverUrl !== '' ? rtrim($serverUrl, '/') . '/api.php' : '/api.php';

        return [
            'openapi' => '3.0.3',
            'info'    => [
                'title'       => 'API REST — Sistema de Gestión Bibliotecaria I.E.P. San Juan',
                'version'     => '1.0.0',
                'description' => 'API REST JSON v1 construida sobre Clean Architecture (reutiliza los mismos Casos de Uso que la interfaz Web SSR). Autenticación basada en sesión segura (`BIBSJ`, cookie HttpOnly + SameSite=Lax) con control RBAC en servidor.',
                'contact'     => [
                    'name' => 'Biblioteca Escolar I.E.P. San Juan (Ayacucho)',
                ],
            ],
            'servers' => [
                ['url' => $base, 'description' => 'Servidor actual'],
                ['url' => 'https://biblioteca.iesanjuan.edu.pe/api.php', 'description' => 'Producción (cPanel)'],
                ['url' => 'http://127.0.0.1:8080/api.php', 'description' => 'Entorno local de pruebas'],
            ],
            'tags' => [
                ['name' => 'Sistema', 'description' => 'Verificación de disponibilidad y documentación'],
                ['name' => 'Cuentas', 'description' => 'Autenticación, sesión y perfil autenticado (RF-01..RF-06)'],
                ['name' => 'Catálogo', 'description' => 'Consulta, codificación y gestión de materiales bibliográficos (RF-12, RF-13, RF-47..RF-51)'],
                ['name' => 'Circulación', 'description' => 'Préstamos, devoluciones, renovaciones y reposiciones (RF-27..RF-40, RF-54, RF-55)'],
                ['name' => 'Consultas', 'description' => 'Mis préstamos, historial, alertas y reportes (RF-11, RF-17..RF-20, RF-39, RF-57)'],
                ['name' => 'Configuración', 'description' => 'Reglas de préstamo y tipos de material (RF-53)'],
                ['name' => 'Administración', 'description' => 'Gestión de usuarios, roles y permisos (RF-07..RF-09, RF-44)'],
            ],
            'components' => [
                'securitySchemes' => [
                    'SessionCookie' => [
                        'type'        => 'apiKey',
                        'in'          => 'cookie',
                        'name'        => 'BIBSJ',
                        'description' => 'Cookie de sesión obtenida mediante POST /v1/auth/login',
                    ],
                ],
                'schemas' => [
                    'ErrorResponse' => [
                        'type'       => 'object',
                        'properties' => [
                            'error'   => ['type' => 'string'],
                            'errores' => ['type' => 'object', 'additionalProperties' => ['type' => 'string']],
                        ],
                        'required' => ['error'],
                    ],
                    'LoginRequest' => [
                        'type'       => 'object',
                        'required'   => ['correo', 'clave'],
                        'properties' => [
                            'correo' => ['type' => 'string', 'format' => 'email', 'example' => 'bibliotecaria@iesanjuan.edu.pe'],
                            'clave'  => ['type' => 'string', 'format' => 'password', 'example' => 'ClaveSegura2026'],
                        ],
                    ],
                    'Usuario' => [
                        'type'       => 'object',
                        'properties' => [
                            'id'                 => ['type' => 'integer'],
                            'dni'                => ['type' => 'string'],
                            'nombres'            => ['type' => 'string'],
                            'apellidos'          => ['type' => 'string'],
                            'nombre_completo'    => ['type' => 'string'],
                            'correo'             => ['type' => 'string', 'format' => 'email'],
                            'rol'                => ['type' => 'string', 'enum' => ['admin', 'bibliotecaria', 'auxiliar', 'lector']],
                            'tipo_lector'        => ['type' => 'string', 'nullable' => true, 'enum' => ['estudiante', 'docente', null]],
                            'grado'              => ['type' => 'string', 'nullable' => true],
                            'seccion'            => ['type' => 'string', 'nullable' => true],
                            'activo'             => ['type' => 'boolean'],
                            'debe_cambiar_clave' => ['type' => 'boolean'],
                        ],
                    ],
                    'Material' => [
                        'type'       => 'object',
                        'properties' => [
                            'id'                   => ['type' => 'integer'],
                            'codigo'               => ['type' => 'string'],
                            'titulo'               => ['type' => 'string'],
                            'autor'                => ['type' => 'string', 'nullable' => true],
                            'editorial'            => ['type' => 'string', 'nullable' => true],
                            'anio'                 => ['type' => 'integer', 'nullable' => true],
                            'area'                 => ['type' => 'string', 'nullable' => true],
                            'nivel'                => ['type' => 'string', 'nullable' => true],
                            'tema'                 => ['type' => 'string', 'nullable' => true],
                            'descripcion'          => ['type' => 'string', 'nullable' => true],
                            'tipo_material_id'     => ['type' => 'integer', 'nullable' => true],
                            'tipo_nombre'          => ['type' => 'string', 'nullable' => true],
                            'cantidad_total'       => ['type' => 'integer'],
                            'prestados'            => ['type' => 'integer'],
                            'disponibles'          => ['type' => 'integer'],
                            'ubicacion'            => ['type' => 'string', 'nullable' => true],
                            'cantidad_deteriorada' => ['type' => 'integer'],
                            'cantidad_perdida'     => ['type' => 'integer'],
                            'activo'               => ['type' => 'boolean'],
                        ],
                    ],
                    'MaterialInput' => [
                        'type'       => 'object',
                        'required'   => ['codigo', 'titulo', 'cantidad_total'],
                        'properties' => [
                            'codigo'           => ['type' => 'string', 'example' => 'COM-RIO-1958'],
                            'titulo'           => ['type' => 'string', 'example' => 'Los ríos profundos'],
                            'autor'            => ['type' => 'string'],
                            'editorial'        => ['type' => 'string'],
                            'anio'             => ['type' => 'integer', 'example' => 1958],
                            'area'             => ['type' => 'string', 'example' => 'Comunicación'],
                            'nivel'            => ['type' => 'string', 'example' => 'Secundaria'],
                            'tema'             => ['type' => 'string'],
                            'descripcion'      => ['type' => 'string'],
                            'tipo_material_id' => ['type' => 'integer', 'nullable' => true],
                            'cantidad_total'   => ['type' => 'integer', 'minimum' => 1, 'example' => 3],
                            'ubicacion'        => ['type' => 'string', 'example' => 'Estante C-01'],
                            'activo'           => ['type' => 'integer', 'enum' => [0, 1]],
                        ],
                    ],
                    'PrestamoInput' => [
                        'type'       => 'object',
                        'required'   => ['lector_id', 'material_id', 'fecha_vencimiento'],
                        'properties' => [
                            'lector_id'              => ['type' => 'integer'],
                            'material_id'            => ['type' => 'integer'],
                            'fecha_vencimiento'      => ['type' => 'string', 'format' => 'date', 'example' => '2026-12-20'],
                            'observacion'            => ['type' => 'string', 'maxLength' => 255],
                            'confirmar_advertencias' => ['type' => 'boolean', 'default' => false],
                        ],
                    ],
                    'DevolucionInput' => [
                        'type'       => 'object',
                        'required'   => ['resultado'],
                        'properties' => [
                            'resultado'   => ['type' => 'string', 'enum' => ['bueno', 'deteriorado', 'perdido']],
                            'observacion' => ['type' => 'string', 'maxLength' => 255],
                        ],
                    ],
                    'RenovacionInput' => [
                        'type'       => 'object',
                        'required'   => ['fecha_nueva', 'justificacion'],
                        'properties' => [
                            'fecha_nueva'   => ['type' => 'string', 'format' => 'date'],
                            'justificacion' => ['type' => 'string', 'minLength' => 5, 'maxLength' => 255],
                        ],
                    ],
                    'ReposicionInput' => [
                        'type'       => 'object',
                        'properties' => [
                            'observacion' => ['type' => 'string', 'maxLength' => 200],
                        ],
                    ],
                ],
            ],
            'paths' => [
                '/v1/health' => [
                    'get' => [
                        'tags'      => ['Sistema'],
                        'summary'   => 'Estado de salud del servicio y base de datos',
                        'responses' => [
                            '200' => ['description' => 'Servicio operativo'],
                        ],
                    ],
                ],
                '/v1/openapi.json' => [
                    'get' => [
                        'tags'      => ['Sistema'],
                        'summary'   => 'Documento OpenAPI 3.0.3 en formato JSON',
                        'responses' => [
                            '200' => ['description' => 'Especificación OpenAPI'],
                        ],
                    ],
                ],
                '/v1/auth/login' => [
                    'post' => [
                        'tags'        => ['Cuentas'],
                        'summary'     => 'Iniciar sesión (RF-01, RF-03, RF-43)',
                        'requestBody' => [
                            'required' => true,
                            'content'  => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/LoginRequest']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Sesión iniciada', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Usuario']]]],
                            '401' => ['description' => 'Credenciales inválidas o cuenta bloqueada', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ErrorResponse']]]],
                        ],
                    ],
                ],
                '/v1/auth/logout' => [
                    'post' => [
                        'tags'      => ['Cuentas'],
                        'summary'   => 'Cerrar sesión activa (RF-06)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Sesión cerrada']],
                    ],
                ],
                '/v1/auth/me' => [
                    'get' => [
                        'tags'      => ['Cuentas'],
                        'summary'   => 'Obtener perfil y permisos del usuario autenticado (RF-02, RF-10)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => [
                            '200' => ['description' => 'Perfil actual'],
                            '401' => ['description' => 'No autenticado'],
                        ],
                    ],
                ],
                '/v1/materiales' => [
                    'get' => [
                        'tags'       => ['Catálogo'],
                        'summary'    => 'Buscar materiales en el catálogo (RF-12, RF-13)',
                        'security'   => [['SessionCookie' => []]],
                        'parameters' => [
                            ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'campo', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['todos', 'titulo', 'autor', 'tema', 'area', 'nivel', 'codigo']]],
                            ['name' => 'area', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'nivel', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'disp', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['0', '1']]],
                            ['name' => 'pag', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 1]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Lista paginada de materiales'],
                            '401' => ['description' => 'No autenticado'],
                            '403' => ['description' => 'Sin permiso catalogo.consultar'],
                        ],
                    ],
                    'post' => [
                        'tags'        => ['Catálogo'],
                        'summary'     => 'Registrar nuevo material bibliográfico (RF-47, RF-48)',
                        'security'    => [['SessionCookie' => []]],
                        'requestBody' => [
                            'required' => true,
                            'content'  => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/MaterialInput']]],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Material creado'],
                            '422' => ['description' => 'Errores de validación'],
                        ],
                    ],
                ],
                '/v1/materiales/{id}' => [
                    'get' => [
                        'tags'       => ['Catálogo'],
                        'summary'    => 'Consultar ficha bibliográfica por ID (RF-12, RF-13, RF-51)',
                        'security'   => [['SessionCookie' => []]],
                        'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses'  => [
                            '200' => ['description' => 'Detalle del material'],
                            '404' => ['description' => 'No encontrado'],
                        ],
                    ],
                    'put' => [
                        'tags'        => ['Catálogo'],
                        'summary'     => 'Actualizar material bibliográfico (RF-47, RF-49)',
                        'security'    => [['SessionCookie' => []]],
                        'parameters'  => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'requestBody' => [
                            'required' => true,
                            'content'  => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/MaterialInput']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Material actualizado'],
                            '404' => ['description' => 'No encontrado'],
                            '422' => ['description' => 'Errores de validación'],
                        ],
                    ],
                ],
                '/v1/materiales/{id}/estado' => [
                    'post' => [
                        'tags'        => ['Catálogo'],
                        'summary'     => 'Gestionar deterioro, recuperación, baja, pérdida, reposición o estado activo (RF-50)',
                        'security'    => [['SessionCookie' => []]],
                        'parameters'  => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'required'   => ['accion'],
                                        'properties' => [
                                            'accion'      => ['type' => 'string', 'enum' => ['deterioro', 'reparado', 'baja', 'perdida', 'reposicion', 'inactivar', 'activar']],
                                            'cantidad'    => ['type' => 'integer', 'minimum' => 1],
                                            'observacion' => ['type' => 'string'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Estado actualizado'],
                            '422' => ['description' => 'Regla de inventario incumplida'],
                        ],
                    ],
                ],
                '/v1/prestamos' => [
                    'get' => [
                        'tags'       => ['Circulación'],
                        'summary'    => 'Listar préstamos activos, vencidos, próximos o perdidos (RF-18, RF-39)',
                        'security'   => [['SessionCookie' => []]],
                        'parameters' => [
                            ['name' => 'filtro', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['activos', 'vencidos', 'proximos', 'perdidos']]],
                            ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'pag', 'in' => 'query', 'schema' => ['type' => 'integer']],
                        ],
                        'responses' => ['200' => ['description' => 'Listado paginado de préstamos']],
                    ],
                    'post' => [
                        'tags'        => ['Circulación'],
                        'summary'     => 'Registrar un nuevo préstamo validando reglas y disponibilidad (RF-27..RF-34, RF-54)',
                        'security'    => [['SessionCookie' => []]],
                        'requestBody' => [
                            'required' => true,
                            'content'  => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/PrestamoInput']]],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Préstamo registrado'],
                            '409' => ['description' => 'Requiere confirmación explícita por advertencias (único ejemplar o duplicado)'],
                            '422' => ['description' => 'Errores de reglas de préstamo'],
                        ],
                    ],
                ],
                '/v1/prestamos/{id}/devolucion' => [
                    'post' => [
                        'tags'        => ['Circulación'],
                        'summary'     => 'Registrar devolución o pérdida de un préstamo activo (RF-36..RF-38)',
                        'security'    => [['SessionCookie' => []]],
                        'parameters'  => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'requestBody' => [
                            'required' => true,
                            'content'  => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/DevolucionInput']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Devolución registrada'],
                            '409' => ['description' => 'El préstamo ya fue cerrado'],
                        ],
                    ],
                ],
                '/v1/prestamos/{id}/renovacion' => [
                    'post' => [
                        'tags'        => ['Circulación'],
                        'summary'     => 'Autorizar renovación/ampliación de plazo (RF-35, RF-55)',
                        'security'    => [['SessionCookie' => []]],
                        'parameters'  => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'requestBody' => [
                            'required' => true,
                            'content'  => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/RenovacionInput']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Préstamo renovado'],
                            '422' => ['description' => 'Fecha o justificación inválida'],
                        ],
                    ],
                ],
                '/v1/prestamos/{id}/reposicion' => [
                    'post' => [
                        'tags'        => ['Circulación'],
                        'summary'     => 'Registrar reposición física de libro perdido (RF-40)',
                        'security'    => [['SessionCookie' => []]],
                        'parameters'  => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'requestBody' => [
                            'required' => false,
                            'content'  => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ReposicionInput']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Reposición registrada'],
                            '409' => ['description' => 'El préstamo no está perdido'],
                        ],
                    ],
                ],
                '/v1/mis-prestamos' => [
                    'get' => [
                        'tags'      => ['Consultas'],
                        'summary'   => 'Consultar préstamos activos e historial propio del lector (RF-11, RF-39)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Préstamos e historial del lector']],
                    ],
                ],
                '/v1/historial' => [
                    'get' => [
                        'tags'       => ['Consultas'],
                        'summary'    => 'Consultar historial general de circulación (RF-17, RF-41)',
                        'security'   => [['SessionCookie' => []]],
                        'parameters' => [
                            ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'estado', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'desde', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']],
                            ['name' => 'hasta', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']],
                        ],
                        'responses' => ['200' => ['description' => 'Historial paginado']],
                    ],
                ],
                '/v1/alertas' => [
                    'get' => [
                        'tags'      => ['Consultas'],
                        'summary'   => 'Consultar préstamos vencidos, próximos a vencer y lectores pendientes (RF-19, RF-39)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Resumen de alertas']],
                    ],
                ],
                '/v1/reportes/{tipo}' => [
                    'get' => [
                        'tags'       => ['Consultas'],
                        'summary'    => 'Generar datos de reporte de gestión (RF-57)',
                        'security'   => [['SessionCookie' => []]],
                        'parameters' => [
                            ['name' => 'tipo', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'enum' => ['prestamos', 'devoluciones', 'pendientes', 'deudores', 'mensual', 'anual']]],
                            ['name' => 'desde', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']],
                            ['name' => 'hasta', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']],
                            ['name' => 'mes', 'in' => 'query', 'schema' => ['type' => 'integer']],
                            ['name' => 'anio', 'in' => 'query', 'schema' => ['type' => 'integer']],
                        ],
                        'responses' => ['200' => ['description' => 'Datos tabulares del reporte']],
                    ],
                ],
                '/v1/reglas' => [
                    'get' => [
                        'tags'      => ['Configuración'],
                        'summary'   => 'Consultar reglas de préstamo y tipos de material (RF-53)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Reglas vigentes y tipos']],
                    ],
                    'put' => [
                        'tags'      => ['Configuración'],
                        'summary'   => 'Actualizar parámetros de reglas de préstamo (RF-53)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Reglas actualizadas']],
                    ],
                ],
                '/v1/usuarios' => [
                    'get' => [
                        'tags'      => ['Administración'],
                        'summary'   => 'Listar cuentas de usuarios (RF-07)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Listado paginado de usuarios']],
                    ],
                    'post' => [
                        'tags'      => ['Administración'],
                        'summary'   => 'Crear nueva cuenta de usuario (RF-07, RF-09)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => ['201' => ['description' => 'Usuario creado']],
                    ],
                ],
                '/v1/roles' => [
                    'get' => [
                        'tags'      => ['Administración'],
                        'summary'   => 'Consultar matriz de roles y permisos (RF-02, RF-07)',
                        'security'  => [['SessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Matriz RBAC']],
                    ],
                ],
            ],
        ];
    }
}
