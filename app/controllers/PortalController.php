<?php
/**
 * Portal público (informativo). No requiere sesión ni base de datos:
 * todo el contenido sale de app/config/portal.php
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

    /** Páginas sencillas: prensa, datos-personales */
    public function pagina(string $clave): void
    {
        $pagina = portal('paginas')[$clave];
        $this->vista('portal/pagina', [
            'activo' => $clave,
            'titulo' => $pagina['titulo'],
            'pagina' => $pagina,
        ]);
    }

    public function prensa(): void          { $this->pagina('prensa'); }
    public function datosPersonales(): void { $this->pagina('datos-personales'); }

}
