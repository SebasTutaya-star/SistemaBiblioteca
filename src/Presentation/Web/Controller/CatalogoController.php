<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Catalogo\AplicarCatalogo;
use Biblioteca\Application\Catalogo\BuscarMateriales;
use Biblioteca\Application\Catalogo\CambiarEstadoMaterial;
use Biblioteca\Application\Catalogo\GenerarPlantillaImportacion;
use Biblioteca\Application\Catalogo\GuardarMaterial;
use Biblioteca\Application\Catalogo\PrevisualizarCatalogo;
use Biblioteca\Application\Catalogo\VerMaterial;
use Biblioteca\Domain\Catalogo\Enum\AccionEstadoMaterial;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;
use Biblioteca\Presentation\Http\CsrfGuard;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewHelper;
use Biblioteca\Presentation\View\ViewRenderer;

final class CatalogoController
{
    public function __construct(
        private readonly BuscarMateriales $buscarMateriales,
        private readonly VerMaterial $verMaterial,
        private readonly GuardarMaterial $guardarMaterial,
        private readonly CambiarEstadoMaterial $cambiarEstado,
        private readonly PrevisualizarCatalogo $previsualizarCatalogo,
        private readonly AplicarCatalogo $aplicarCatalogo,
        private readonly GenerarPlantillaImportacion $generarPlantilla,
        private readonly MaterialRepositoryInterface $materialesRepo,
        private readonly TipoMaterialRepositoryInterface $tiposRepo,
        private readonly PhpSessionStore $session,
        private readonly CsrfGuard $csrf,
        private readonly ViewRenderer $view,
        private readonly ViewHelper $v,
    ) {
    }

    public function catalogo(Request $request, Usuario $usuario): Response
    {
        $gestion = PoliticaPermisos::puede($usuario, 'catalogo.gestionar');
        $texto = $request->query('q');
        $campo = $request->query('campo', 'todos');
        $area = $request->query('area');
        $nivel = $request->query('nivel');
        $soloDisp = $request->query('disp') === '1';
        $inactivos = $gestion && $request->query('inactivos') === '1';
        [$offset, $limite, $pag] = $request->paginacion(25);

        $res = $this->buscarMateriales->ejecutar($texto, $campo, $area, $nivel, $soloDisp, $inactivos, $gestion, $offset, $limite);
        $filtros = array_filter([
            'q'         => $texto,
            'campo'     => $res['campo'],
            'area'      => $area,
            'nivel'     => $nivel,
            'disp'      => $soloDisp ? '1' : '',
            'inactivos' => $inactivos ? '1' : '',
        ]);

        return $this->view->renderizar('catalogo/catalogo', 'Catálogo', 'catalogo', $usuario, [
            'gestion'    => $gestion,
            'texto'      => $texto,
            'campo'      => $res['campo'],
            'campos'     => BuscarMateriales::CAMPOS_PERMITIDOS,
            'area'       => $area,
            'nivel'      => $nivel,
            'soloDisp'   => $soloDisp,
            'inactivos'  => $inactivos,
            'total'      => $res['total'],
            'materiales' => $res['items'],
            'areas'      => $res['areas'],
            'niveles'    => $res['niveles'],
            'filtros'    => $filtros,
            'limite'     => $limite,
            'pag'        => $pag,
        ], 200, 'catalogo');
    }

    public function materialVer(Request $request, Usuario $usuario): Response
    {
        $gestion = PoliticaPermisos::puede($usuario, 'catalogo.gestionar');
        try {
            $res = $this->verMaterial->ejecutar((int)$request->query('id'), $gestion);
        } catch (NotFoundException $e) {
            $this->session->flash('error', $e->getMessage());
            return Response::redirect($this->v->url('catalogo'));
        }

        return $this->view->renderizar('catalogo/material_ver', $res['material']->titulo, 'catalogo', $usuario, [
            'gestion'     => $gestion,
            'material'    => $res['material'],
            'm'           => $res['datos'],
            'fotos'       => $res['fotos'],
            'activos'     => $res['activos'],
            'movimientos' => $res['movimientos'],
        ], 200, 'material_ver');
    }

    public function materialForm(Request $request, Usuario $usuario): Response
    {
        $id = (int)($request->query('id') ?: $request->post('id'));
        $m = $id > 0 ? $this->materialesRepo->buscarPorId($id) : null;
        if ($id > 0 && $m === null) {
            $this->session->flash('error', 'Material no encontrado.');
            return Response::redirect($this->v->url('catalogo'));
        }

        $campos = ['codigo','titulo','autor','editorial','anio','area','nivel','tema','descripcion','tipo_material_id','cantidad_total','ubicacion','activo'];
        $d = $m !== null
            ? array_intersect_key($m->aArray(true), array_flip($campos))
            : array_fill_keys($campos, '') + ['cantidad_total' => 1, 'activo' => 1];
        $errores = [];
        $duplicado = null;

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            foreach ($campos as $c) {
                $d[$c] = $request->post($c);
            }
            $d['activo'] = $m !== null ? ($request->post('activo') === '0' ? 0 : 1) : 1;

            try {
                $res = $this->guardarMaterial->ejecutar($id, $d, (int)$usuario->id());
                $this->session->flash('ok', $res['es_nuevo'] ? 'Material registrado correctamente.' : 'Material actualizado.');
                return Response::redirect($this->v->url('material_ver', ['id' => $res['id']]));
            } catch (ValidationException $e) {
                $errores = $e->errores();
                $ctx = $e->contexto();
                $duplicado = is_array($ctx) ? ($ctx['duplicado'] ?? null) : null;
            }
        }

        return $this->view->renderizar('catalogo/material_form', $m ? 'Editar material' : 'Registrar material', 'catalogo', $usuario, [
            'id'        => $id,
            'm'         => $m,
            'd'         => $d,
            'errores'   => $errores,
            'duplicado' => $duplicado,
            'areas'     => $this->materialesRepo->valoresDistintos('area'),
            'niveles'   => array_unique(array_merge(['Primaria','Secundaria','1ro','2do','3ro','4to','5to'], $this->materialesRepo->valoresDistintos('nivel'))),
            'tipos'     => $this->tiposRepo->listarActivos(),
        ], 200, 'material_form');
    }

    public function materialEstado(Request $request, Usuario $usuario): Response
    {
        $id = (int)($request->query('id') ?: $request->post('id'));
        $m = $this->materialesRepo->buscarPorId($id);
        if ($m === null) {
            $this->session->flash('error', 'Material no encontrado.');
            return Response::redirect($this->v->url('catalogo'));
        }

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            try {
                $this->cambiarEstado->ejecutar(
                    $id,
                    $request->post('accion'),
                    (int)$request->post('cantidad', '0'),
                    $request->post('observacion'),
                    (int)$usuario->id(),
                );
                $this->session->flash('ok', 'Cambio registrado.');
            } catch (ValidationException|NotFoundException $e) {
                $this->session->flash('error', $e->getMessage());
            }
            return Response::redirect($this->v->url('material_estado', ['id' => $id]));
        }

        return $this->view->renderizar('catalogo/material_estado', 'Estados y cantidades', 'catalogo', $usuario, [
            'id'       => $id,
            'm'        => $m,
            'acciones' => AccionEstadoMaterial::catalogoAccionesCantidad(),
        ], 200, 'material_estado');
    }

    public function importar(Request $request, Usuario $usuario): Response
    {
        $resumen = null;

        if ($request->esPost() && $request->post('accion') === 'confirmar') {
            $this->csrf->verificar($request);
            $lote = $this->session->obtener('import_catalogo');
            if (!is_array($lote) || !hash_equals((string)$lote['token'], $request->post('token'))) {
                $this->session->flash('error', 'La vista previa expiró. Vuelva a cargar el archivo.');
                return Response::redirect($this->v->url('importar'));
            }
            $res = $this->aplicarCatalogo->ejecutar($lote['filas'], (string)$lote['archivo'], (int)$usuario->id());
            $this->session->eliminar('import_catalogo');
            $msg = "Importación terminada: {$res['insertados']} material(es) registrados."
                . ($res['omitidos'] !== [] ? ' Omitidos: ' . implode(' ', $res['omitidos']) : '');
            $this->session->flash('ok', $msg);
            return Response::redirect($this->v->url('catalogo'));
        }

        if ($request->esPost() && $request->post('accion') === 'validar') {
            $this->csrf->verificar($request);
            $arch = $request->archivo('archivo');
            try {
                if (!$arch || (int)($arch['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    throw new \RuntimeException('Seleccione un archivo para importar.');
                }
                if ((int)$arch['size'] > 5 * 1024 * 1024) {
                    throw new \RuntimeException('El archivo supera 5 MB.');
                }
                $resumen = $this->previsualizarCatalogo->ejecutar((string)$arch['tmp_name'], (string)$arch['name']);
                $this->session->guardar('import_catalogo', [
                    'token'   => $resumen['token'],
                    'filas'   => $resumen['validas'],
                    'archivo' => $resumen['archivo'],
                ]);
            } catch (\RuntimeException $ex) {
                $this->session->flash('error', $ex->getMessage());
                return Response::redirect($this->v->url('importar'));
            }
        }

        return $this->view->renderizar('catalogo/importar', 'Importar catálogo', 'importar', $usuario, [
            'resumen' => $resumen,
            'tipos'   => $this->tiposRepo->listarActivos(),
        ], 200, 'importar');
    }

    public function plantilla(Request $request, Usuario $usuario): Response
    {
        $tipo = $request->query('tipo');
        if ($tipo === 'catalogo' && !PoliticaPermisos::puede($usuario, 'catalogo.importar')) {
            return $this->denegado($usuario);
        }
        if ($tipo === 'padron' && !PoliticaPermisos::puede($usuario, 'usuarios.gestionar')) {
            return $this->denegado($usuario);
        }
        if ($tipo !== 'catalogo' && $tipo !== 'padron') {
            return Response::redirect($this->v->url('inicio'));
        }

        $res = $this->generarPlantilla->ejecutar($tipo);
        return Response::download($res['contenido'], $res['archivo'], $res['content_type']);
    }

    private function denegado(Usuario $usuario): Response
    {
        return $this->view->renderizar('auth/denegado', 'Acceso no permitido', '', $usuario, [], 403, 'plantilla');
    }
}
