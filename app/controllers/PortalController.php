<?php
/**
 * Portal público (informativo). No requiere sesión. El contenido sale de app/config/portal.php;
 * el catálogo de trámites y los comunicados se leen de la base de datos.
 */
class PortalController extends Controller
{
    public function inicio(): void
    {
        $this->vista('portal/inicio', [
            'activo'       => 'inicio',
            'conocenos'    => portal('conocenos'),
            'spcm'         => portal('spcm'),
            'normatividad' => portal('normatividad'),
            'areas'        => portal('areas'),
            'tramitesN'    => array_sum(array_map('count', (new TramiteTipo())->catalogoPublico('DIAR'))),
        ]);
    }

    public function conocenos(): void
    {
        $this->vista('portal/conocenos', [
            'activo'    => 'conocenos',
            'titulo'    => 'Conócenos',
            'conocenos' => portal('conocenos'),
            'areas'     => portal('areas'),
        ]);
    }

    public function normatividad(): void
    {
        $this->vista('portal/normatividad', [
            'activo'       => 'normatividad',
            'titulo'       => 'Normatividad',
            'normatividad' => portal('normatividad'),
        ]);
    }

    /** Servicios SPCM: index.php?r=spcm&s=refugios */
    public function spcm(): void
    {
        $servicios = portal('spcm');
        $slug = $_GET['s'] ?? '';
        if ($slug === 'mapas') {                 // los mapas tienen su propio módulo
            $this->redirigir('atlas');
        }
        if ($slug === 'tramites') {              // y los trámites también
            $this->redirigir('tramites');
        }

        if (!isset($servicios[$slug])) {        // sin slug válido: mostrar todos
            $this->vista('portal/spcm', ['activo' => 'spcm', 'titulo' => 'SPCM', 'spcm' => $servicios]);
            return;
        }

        $this->vista('portal/pagina', [
            'activo' => 'spcm',
            'titulo' => $servicios[$slug]['titulo'],
            'pagina' => $servicios[$slug],
            'miga'   => ['SPCM', url('spcm')],
        ]);
    }

    /** Mapas del Atlas de Peligros y Riesgos: 4 categorías en acordeón, visor con zoom y descarga en PDF */
    public function atlas(): void
    {
        $this->vista('portal/atlas', [
            'activo'     => 'spcm',
            'titulo'     => 'Mapas del Atlas de Peligros y Riesgos',
            'miga'       => ['SPCM', url('spcm')],
            'categorias' => require __DIR__ . '/../config/atlas.php',
            'estilos'    => ['vendors/glightbox/glightbox.min.css'],
            'scripts'    => ['vendors/glightbox/glightbox.min.js', 'js/atlas.js'],
        ]);
    }

    /** Trámites y servicios de la DIAR: categorías en acordeón; cada tarjeta inicia el trámite ya seleccionado */
    public function tramites(): void
    {
        $tipos = new TramiteTipo();
        $this->vista('portal/tramites', [
            'activo'       => 'tramites',
            'titulo'       => 'Trámites y Servicios',
            'miga'         => ['SPCM', url('spcm')],
            'categorias'   => $tipos->catalogoPublico('DIAR'),
            'requisitos'   => $tipos->requisitosDeTodos(),
            'presentacion' => require __DIR__ . '/../config/tramites_portal.php',
            'estilos'      => ['vendors/glightbox/glightbox.min.css'],
            'scripts'      => ['vendors/glightbox/glightbox.min.js', 'js/tramites-portal.js'],
        ]);
    }

    /** Páginas sencillas: datos-personales */
    public function pagina(string $clave): void
    {
        $pagina = portal('paginas')[$clave];
        $this->vista('portal/pagina', [
            'activo' => $clave,
            'titulo' => $pagina['titulo'],
            'pagina' => $pagina,
        ]);
    }

    /** "Prensa" ahora es "Comunicado": la dirección vieja lleva a la nueva */
    public function prensa(): void          { $this->redirigir('comunicados'); }

    /**
     * COMUNICADO: lo que capturan todas las direcciones en el panel (módulo Comunicado),
     * del más reciente al más antiguo, 10 por página, con filtro por dirección.
     */
    public function comunicados(): void
    {
        $eventos = new Evento();
        $direcciones = $eventos->direccionesConComunicados();
        $dir = 0;
        foreach ($direcciones as $d) {
            if (strcasecmp($d['siglas'], (string) ($_GET['d'] ?? '')) === 0) $dir = (int) $d['id'];
        }
        $porPagina = 10;
        $pagina = max(1, (int) ($_GET['p'] ?? 1));
        [$lista, $total] = $eventos->comunicadosPublicos($pagina, $porPagina, $dir);
        $paginas = max(1, (int) ceil($total / $porPagina));
        if ($pagina > $paginas) {
            [$lista, $total] = $eventos->comunicadosPublicos($pagina = $paginas, $porPagina, $dir);
        }
        $this->vista('portal/comunicados', [
            'activo' => 'comunicados', 'titulo' => 'Comunicado',
            'lista' => $lista, 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas, 'porPagina' => $porPagina,
            'direcciones' => $direcciones, 'dirSiglas' => $dir ? strtoupper($_GET['d']) : '',
            'estilos' => ['vendors/glightbox/glightbox.min.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'js/comunicados.js'],
        ]);
    }

    /** GET: imagen de un comunicado (pública; solo imágenes de comunicados vigentes) */
    public function comunicadoImagen(): void
    {
        $a = (new Evento())->imagenPublica((int) ($_GET['id'] ?? 0));
        $base = realpath(STORAGE_PATH . '/eventos');
        $ruta = $a ? realpath(STORAGE_PATH . '/eventos/' . $a['archivo']) : false;
        if (!$a || !$ruta || !$base || strpos($ruta, $base) !== 0 || !is_file($ruta)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $a['mime']);
        header('Content-Length: ' . filesize($ruta));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($ruta);
        exit;
    }
    public function datosPersonales(): void { $this->pagina('datos-personales'); }

}
