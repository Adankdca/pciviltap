<?php
/**
 * PORTAL · Documentos DDSR: explorador de carpetas y archivos de la Dirección de Desarrollo
 * Sostenible y Resiliencia (actas de sesiones, programas especiales, refugios temporales...).
 *   index.php?r=documentos            carpetas principales
 *   index.php?r=documentos&c=12       contenido de una carpeta (con migas de pan y árbol)
 *   index.php?r=documentos&q=acta     búsqueda por nombre en todas las carpetas
 *   index.php?r=documentos/archivo&id=5[&ver=1]   descarga (o lo abre en el navegador si es PDF o imagen)
 */
class DocumentoPublicoController extends Controller
{
    public const DIRECCION = 'DDSR';

    private Documento $docs;
    private int $dirId;

    public function __construct()
    {
        $this->docs = new Documento();
        $this->dirId = (int) $this->docs->direccionId(self::DIRECCION);
    }

    public function index(): void
    {
        $arbol = $this->docs->arbol($this->dirId);
        $id = (int) ($_GET['c'] ?? 0);
        $actual = $arbol[$id] ?? null;
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $resultados = $q !== '' ? $this->docs->buscar($this->dirId, $q) : null;
        $raices = Documento::raices($arbol);
        $this->vista('documentos/index', [
            'activo' => 'documentos', 'titulo' => $actual ? $actual['nombre'] : 'Documentos DDSR',
            'miga' => $actual || $q !== '' ? ['Documentos DDSR', url('documentos')] : null,
            'arbol' => $arbol, 'actual' => $actual, 'migas' => Documento::ruta($arbol, $actual ? $id : null),   // no 'ruta': la usa el encabezado del portal
            'hijas' => $actual ? $actual['hijas'] : $raices, 'raices' => $raices,
            'archivos' => $actual ? $this->docs->archivos($id) : [],
            'q' => $q, 'resultados' => $resultados,
            'recientes' => !$actual && $resultados === null ? $this->docs->recientes($this->dirId) : [],
            'estilos' => ['vendors/glightbox/glightbox.min.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'js/documentos.js', 'js/arbol_tooltip.js'],
        ]);
    }

    public function archivo(): void
    {
        $a = $this->docs->archivo((int) ($_GET['id'] ?? 0));
        if (!$a || (int) $a['direccion_id'] !== $this->dirId) {
            http_response_code(404);
            exit('Documento no disponible.');
        }
        $ver = !empty($_GET['ver']);
        if (!$ver || empty($_SERVER['HTTP_RANGE'])) $this->docs->contarDescarga((int) $a['id']);
        servir_archivo($a['archivo'], $a['mime'], $a['nombre_original'], $ver);
    }
}
