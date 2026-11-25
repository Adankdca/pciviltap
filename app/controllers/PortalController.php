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

    /** Acceso al sistema (por ahora solo la pantalla; el login real va en la fase dinámica) */
    public function acceso(): void
    {
        require __DIR__ . '/../views/portal/acceso.php';   // pantalla completa, sin header/footer
    }
}
