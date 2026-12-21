<?php
/**
 * Genera las constancias de capacitación de la DRR en PDF, sobre el diseño oficial (A4 horizontal).
 * El fondo (logos, marca de agua, barra dorada y líneas de firma) es app/recursos/constancia_fondo.jpg;
 * los textos se escriben encima con la fuente Poppins (app/lib/tfpdf/font/unifont).
 *
 * Texto de la constancia: admite **negritas** y [[guinda en negritas]]; {capacitacion} se cambia por el
 * nombre de la capacitación en negritas.
 *   Ej.: Por su destacada participación en la capacitación dirigida a la [[Unidad Interna de Protección Civil (UIPC)]]
 *        mediante actividades formativas en {capacitacion}.
 */
require_once __DIR__ . '/../lib/tfpdf/tfpdf.php';
require_once __DIR__ . '/../lib/tfpdf/font/unifont/ttfonts.php';

class ConstanciaPdf
{
    private const FONDO = __DIR__ . '/../recursos/constancia_fondo.jpg';
    private const ANCHO = 841.89;
    private const ALTO = 595.28;
    private const NEGRO = [20, 20, 20];
    private const GUINDA = [130, 25, 28];
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
                           'septiembre', 'octubre', 'noviembre', 'diciembre'];

    private tFPDF $pdf;

    /**
     * Devuelve el PDF (bytes) con una página por participante.
     * $datos: capacitacion, texto, instructor_nombre, instructor_folio, fecha (Y-m-d), secretario_nombre, secretario_cargo
     */
    public static function generar(array $datos, array $nombres): string
    {
        $c = new self();
        foreach ($nombres as $nombre) {
            $c->pagina($datos, (string) $nombre);
        }
        return $c->pdf->Output('S');
    }

    private function __construct()
    {
        $this->pdf = new tFPDF('L', 'pt', [self::ALTO, self::ANCHO]);
        $this->pdf->SetAutoPageBreak(false);
        $this->pdf->SetMargins(0, 0, 0);
        $this->pdf->SetCreator('PCIVILTAP');
        $this->pdf->SetTitle('Constancias de capacitación', true);
        foreach (['' => 'Regular', 'SB' => 'SemiBold', 'B' => 'Bold'] as $estilo => $archivo) {
            // tFPDF acepta estilos '', 'B', 'I', 'BI': el seminegrita va como familia aparte
            $familia = 'Poppins' . ($estilo === 'SB' ? 'SB' : '');
            $this->pdf->AddFont($familia, $estilo === 'B' ? 'B' : '', 'Poppins-' . $archivo . '.ttf', true);
        }
    }

    private function fuente(string $peso, float $tam, array $color = self::NEGRO): void
    {
        [$familia, $estilo] = match ($peso) {
            'SB' => ['PoppinsSB', ''], 'B' => ['Poppins', 'B'], default => ['Poppins', ''],
        };
        $this->pdf->SetFont($familia, $estilo, $tam);
        $this->pdf->SetTextColor(...$color);
    }

    /** Texto en (x, y = línea base); alineado a la izquierda, al centro ('C') o a la derecha ('R') de x */
    private function texto(float $x, float $y, string $t, string $al = 'L'): void
    {
        $w = $this->pdf->GetStringWidth($t);
        if ($al === 'C') $x -= $w / 2;
        if ($al === 'R') $x -= $w;
        $this->pdf->Text($x, $y, $t);
    }

    private function pagina(array $d, string $nombre): void
    {
        $p = $this->pdf;
        $p->AddPage();
        $p->Image(self::FONDO, 0, 0, self::ANCHO, self::ALTO);

        $this->fuente('', 22);
        $this->texto(79, 175, 'Otorga la presente');
        $this->fuente('B', 57);
        $this->texto(75, 240, 'CONSTANCIA');

        // A: y el nombre sobre la franja dorada
        $this->fuente('B', 30);
        $this->texto(80, 300, 'A:');
        $tam = 24;
        $this->fuente('B', $tam);
        while ($tam > 12 && $p->GetStringWidth($nombre) > 650) {
            $tam -= 1;
            $this->fuente('B', $tam);
        }
        $this->texto(120, 298, $nombre);

        // Texto justificado de la constancia
        $texto = str_replace('{capacitacion}', '**' . trim((string) $d['capacitacion']) . '**', (string) $d['texto']);
        $this->parrafo($texto, 75, 342, 628, 16.5, 22.6);

        // Instructor (izquierda)
        $folio = trim((string) ($d['instructor_folio'] ?? ''));
        $this->bloqueFirma(183.6, 512, (string) $d['instructor_nombre'],
                           array_filter(['INSTRUCTOR', $folio !== '' ? 'FOLIO CONOCER ' . mb_strtoupper($folio) : '']), 250, 12);

        // Fecha de emisión (centro)
        $this->fuente('SB', 12);
        $this->texto(436, 506, self::fechaLarga((string) $d['fecha']), 'C');
        $this->fuente('', 12);
        $this->texto(436, 522, 'Fecha de Emisión', 'C');

        // Secretario (derecha)
        $this->bloqueFirma(691.7, 509, (string) $d['secretario_nombre'], [mb_strtoupper((string) $d['secretario_cargo'])], 205, 12);
    }

    /** Nombre (en una o dos líneas, centrado bajo la línea de firma) y debajo el cargo (y el folio) */
    private function bloqueFirma(float $cx, float $y, string $nombre, array $abajo, float $ancho, float $tam): void
    {
        $this->fuente('B', $tam);
        $nombre = mb_strtoupper(trim($nombre));
        $lineas = $this->partir($nombre, $ancho);
        if (count($lineas) > 2) {                       // nombre muy largo: más chico
            $this->fuente('B', $tam - 2);
            $lineas = array_slice($this->partir($nombre, $ancho), 0, 2);
        }
        foreach ($lineas as $i => $l) $this->texto($cx, $y + $i * 15, $l, 'C');
        $this->fuente('SB', 9.5);
        foreach (array_values($abajo) as $i => $l) $this->texto($cx, $y + count($lineas) * 15 + 1 + $i * 12, $l, 'C');
    }

    /** Parte un texto (fuente actual) en líneas de cuando mucho $ancho */
    private function partir(string $t, float $ancho): array
    {
        $lineas = [];
        $actual = '';
        foreach (preg_split('/\s+/u', $t, -1, PREG_SPLIT_NO_EMPTY) as $pal) {
            $prueba = $actual === '' ? $pal : "$actual $pal";
            if ($actual !== '' && $this->pdf->GetStringWidth($prueba) > $ancho) {
                $lineas[] = $actual;
                $actual = $pal;
            } else {
                $actual = $prueba;
            }
        }
        if ($actual !== '') $lineas[] = $actual;
        return $lineas ?: [''];
    }

    /** Párrafo justificado con **negritas** y [[guinda]] */
    private function parrafo(string $texto, float $x, float $y, float $ancho, float $tam, float $interlinea): void
    {
        // 1) palabras con su estilo
        $palabras = [];
        foreach (preg_split('/(\*\*.+?\*\*|\[\[.+?\]\])/su', $texto, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $trozo) {
            $estilo = 'n';
            if (str_starts_with($trozo, '**')) { $estilo = 'b'; $trozo = substr($trozo, 2, -2); }
            elseif (str_starts_with($trozo, '[[')) { $estilo = 'g'; $trozo = substr($trozo, 2, -2); }
            $partes = preg_split('/(\s+)/u', $trozo, -1, PREG_SPLIT_DELIM_CAPTURE);
            foreach ($partes as $parte) {
                if ($parte === '') continue;
                if (preg_match('/^\s+$/u', $parte)) {
                    if ($palabras) $palabras[count($palabras) - 1]['esp'] = true;
                    continue;
                }
                // Una palabra pegada a la anterior (sin espacio) se une a ella: "UIPC)." o "**Primeros**,"
                $palabras[] = ['t' => $parte, 'e' => $estilo, 'esp' => false];
            }
        }
        $ancho_de = function (array $w) use ($tam) {
            $this->estiloParrafo($w['e'], $tam);
            return $this->pdf->GetStringWidth($w['t']);
        };
        $this->estiloParrafo('n', $tam);
        $espacio = $this->pdf->GetStringWidth(' ');

        // 2) líneas: una "palabra visual" junta los trozos sin espacio entre ellos
        $grupos = [];
        $g = [];
        foreach ($palabras as $w) {
            $g[] = $w;
            if ($w['esp']) { $grupos[] = $g; $g = []; }
        }
        if ($g) $grupos[] = $g;
        $lineas = [];
        $actual = [];
        $largo = 0;
        foreach ($grupos as $grupo) {
            $w = array_sum(array_map($ancho_de, $grupo));
            $nuevo = $largo + ($actual ? $espacio : 0) + $w;
            if ($actual && $nuevo > $ancho) {
                $lineas[] = [$actual, $largo];
                $actual = [];
                $largo = 0;
                $nuevo = $w;
            }
            $actual[] = [$grupo, $w];
            $largo = $nuevo;
        }
        if ($actual) $lineas[] = [$actual, $largo];

        // 3) escribir, justificando todas menos la última
        foreach ($lineas as $i => [$grupos_linea, $largo]) {
            $ultima = $i === count($lineas) - 1;
            $huecos = count($grupos_linea) - 1;
            $extra = !$ultima && $huecos > 0 ? ($ancho - $largo) / $huecos : 0;
            $cx = $x;
            foreach ($grupos_linea as [$grupo, $w]) {
                foreach ($grupo as $pal) {
                    $this->estiloParrafo($pal['e'], $tam);
                    $this->pdf->Text($cx, $y + $i * $interlinea, $pal['t']);
                    $cx += $this->pdf->GetStringWidth($pal['t']);
                }
                $cx += $espacio + $extra;
            }
        }
    }

    private function estiloParrafo(string $e, float $tam): void
    {
        if ($e === 'g') $this->fuente('B', $tam, self::GUINDA);
        elseif ($e === 'b') $this->fuente('B', $tam);
        else $this->fuente('', $tam);
    }

    public static function fechaLarga(string $ymd): string
    {
        $t = strtotime($ymd);
        if (!$t) return '';
        return (int) date('j', $t) . ' de ' . self::MESES[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
    }
}
