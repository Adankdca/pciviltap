<?php
/**
 * Ficha técnica de un equipo (estación PCIVILTAP o radio VHF) en PDF (carta vertical): datos del equipo,
 * resguardo y ubicación vigentes, resguardos anteriores y bitácora de mantenimiento.
 * Fuente: Arimo (app/lib/tfpdf/font/unifont).
 */
require_once __DIR__ . '/../lib/tfpdf/tfpdf.php';
require_once __DIR__ . '/../lib/tfpdf/font/unifont/ttfonts.php';

class DatFichaPdf
{
    private const ANCHO = 612.0;
    private const ALTO = 792.0;
    private const X0 = 40.0;
    private const UTIL = 532.0;                 // ANCHO - 2 * X0
    private const PIE = 750.0;                  // límite inferior antes del pie de página
    private const LOGO_TAPACHULA = __DIR__ . '/../../public/assets/img/logos/tapachula-2024-2027.png';
    private const LOGO_PC = __DIR__ . '/../../public/assets/img/logos/pc-tapachula.png';
    private const GUINDA = [140, 29, 36];

    private tFPDF $pdf;
    private string $codigo = '';

    public static function generar(array $eq, array $resguardos, array $mttos): string
    {
        $c = new self();
        $c->codigo = $eq['no_inventario'];
        $c->documento($eq, $resguardos, $mttos);
        return $c->pdf->Output('S');
    }

    private function __construct()
    {
        $this->pdf = new tFPDF('P', 'pt', 'Letter');
        $this->pdf->SetAutoPageBreak(false);
        $this->pdf->SetMargins(self::X0, self::X0, self::X0);
        $this->pdf->SetCreator('PCIVILTAP');
        $this->pdf->SetTitle('Ficha técnica de equipo', true);
        $this->pdf->AddFont('Arimo', '', 'Arimo-Regular.ttf', true);
        $this->pdf->AddFont('Arimo', 'B', 'Arimo-Bold.ttf', true);
        $this->pdf->SetLineWidth(0.5);
        $this->pdf->SetDrawColor(200, 200, 205);
    }

    private function fuente(float $tam, bool $negrita = false): void
    {
        $this->pdf->SetFont('Arimo', $negrita ? 'B' : '', $tam);
    }

    private static function f(?string $fecha): string
    {
        return $fecha ? date('d/m/Y', strtotime($fecha)) : '—';
    }

    private function encabezado(): void
    {
        $p = $this->pdf;
        $p->AddPage();
        if (is_file(self::LOGO_TAPACHULA)) $p->Image(self::LOGO_TAPACHULA, self::X0, 30, 95);
        if (is_file(self::LOGO_PC)) $p->Image(self::LOGO_PC, self::ANCHO - self::X0 - 115, 32, 115);
        $p->SetTextColor(60, 60, 65);
        $this->fuente(10, true);
        $p->SetXY(0, 34);
        $p->Cell(self::ANCHO, 12, 'Secretaría de Protección Civil Tapachula', 0, 2, 'C');
        $this->fuente(9);
        $p->Cell(self::ANCHO, 12, 'Dirección de Administración Tecnológica', 0, 2, 'C');
        $p->SetDrawColor(...self::GUINDA);
        $p->SetLineWidth(1.5);
        $p->Line(self::X0, 80, self::ANCHO - self::X0, 80);
        $p->SetLineWidth(0.5);
        $p->SetDrawColor(200, 200, 205);
        // pie
        $this->fuente(7.5);
        $p->SetTextColor(130, 130, 140);
        $p->SetXY(self::X0, self::ALTO - 32);
        $p->Cell(self::UTIL / 2, 10, 'Ficha técnica ' . $this->codigo . ' · emitida el ' . date('d/m/Y H:i'), 0, 0, 'L');
        $p->Cell(self::UTIL / 2, 10, 'Página ' . $p->PageNo(), 0, 0, 'R');
        $p->SetTextColor(40, 40, 45);
        $p->SetXY(self::X0, 92);
    }

    /** Asegura $alto disponible; si no cabe, página nueva */
    private function espacio(float $alto): void
    {
        if ($this->pdf->GetY() + $alto > self::PIE) $this->encabezado();
    }

    private function titulo(string $txt): void
    {
        $this->espacio(40);
        $p = $this->pdf;
        $p->Ln(8);
        $this->fuente(11, true);
        $p->SetTextColor(...self::GUINDA);
        $p->SetX(self::X0);
        $p->Cell(self::UTIL, 16, $txt, 'B', 1, 'L');
        $p->SetTextColor(40, 40, 45);
        $p->Ln(4);
    }

    /** Pares etiqueta / valor en dos columnas */
    private function datos(array $pares): void
    {
        $p = $this->pdf;
        $col = self::UTIL / 2;
        $etq = 100;
        foreach (array_chunk($pares, 2, true) as $fila) {
            $alto = 14;
            foreach ($fila as $v) $alto = max($alto, 12 * count($this->partir((string) $v, $col - $etq - 8, 9)) + 2);
            $this->espacio($alto);
            $y = $p->GetY();
            $i = 0;
            foreach ($fila as $k => $v) {
                $x = self::X0 + $i * $col;
                $this->fuente(8, true);
                $p->SetTextColor(120, 120, 130);
                $p->SetXY($x, $y + 1);
                $p->Cell($etq, 12, $k);
                $this->fuente(9);
                $p->SetTextColor(40, 40, 45);
                $p->SetXY($x + $etq, $y + 1);
                $p->MultiCell($col - $etq - 8, 12, (string) $v, 0, 'L');
                $i++;
            }
            $p->SetXY(self::X0, $y + $alto);
        }
    }

    /** Tabla con renglones de alto variable. $cols = [[encabezado, ancho], ...]; $filas = [[celda, ...], ...] */
    private function tabla(array $cols, array $filas, string $vacio): void
    {
        $p = $this->pdf;
        if (!$filas) {
            $this->fuente(9);
            $p->SetTextColor(130, 130, 140);
            $p->SetX(self::X0);
            $p->Cell(self::UTIL, 14, $vacio, 0, 1);
            $p->SetTextColor(40, 40, 45);
            return;
        }
        $cabeza = function () use ($p, $cols) {
            $this->fuente(8, true);
            $p->SetFillColor(244, 245, 248);
            $p->SetX(self::X0);
            foreach ($cols as [$txt, $w]) $p->Cell($w, 16, $txt, 1, 0, 'L', true);
            $p->Ln(16);
        };
        $this->espacio(40);
        $cabeza();
        foreach ($filas as $fila) {
            $lineas = [];
            foreach ($cols as $i => [, $w]) $lineas[$i] = $this->partir((string) $fila[$i], $w - 6, 8.5);
            $alto = max(array_map('count', $lineas)) * 11 + 6;
            if ($p->GetY() + $alto > self::PIE) {
                $this->encabezado();
                $cabeza();
            }
            $y = $p->GetY();
            $x = self::X0;
            $this->fuente(8.5);
            foreach ($cols as $i => [, $w]) {
                $p->Rect($x, $y, $w, $alto);
                $yy = $y + 3;
                foreach ($lineas[$i] as $l) {
                    $p->SetXY($x + 3, $yy);
                    $p->Cell($w - 6, 11, $l);
                    $yy += 11;
                }
                $x += $w;
            }
            $p->SetXY(self::X0, $y + $alto);
        }
    }

    private function partir(string $txt, float $ancho, float $tam): array
    {
        $this->fuente($tam);
        $out = [];
        foreach (preg_split('/\R/u', trim($txt)) as $parrafo) {
            $linea = '';
            foreach (preg_split('/\s+/u', trim($parrafo)) as $pal) {
                // palabras más anchas que la columna (p. ej. una MAC o un folio largo) se cortan
                while ($this->pdf->GetStringWidth($pal) > $ancho && mb_strlen($pal) > 1) {
                    $n = mb_strlen($pal);
                    while ($n > 1 && $this->pdf->GetStringWidth(mb_substr($pal, 0, $n)) > $ancho) $n--;
                    if ($linea !== '') { $out[] = $linea; $linea = ''; }
                    $out[] = mb_substr($pal, 0, $n);
                    $pal = mb_substr($pal, $n);
                }
                $prueba = $linea === '' ? $pal : "$linea $pal";
                if ($linea === '' || $this->pdf->GetStringWidth($prueba) <= $ancho) $linea = $prueba;
                else { $out[] = $linea; $linea = $pal; }
            }
            $out[] = $linea;
        }
        return $out ?: [''];
    }

    private function documento(array $eq, array $resguardos, array $mttos): void
    {
        $p = $this->pdf;
        $this->encabezado();
        $this->fuente(15, true);
        $p->SetX(self::X0);
        $vhf = $eq['seccion'] === 'vhf';
        $p->Cell(self::UTIL, 20, $vhf ? 'Ficha técnica de equipo VHF · ' . Dat::nombreTipo($eq) : 'Ficha técnica de estación PCIVILTAP', 0, 1, 'L');
        $this->fuente(11);
        $p->SetX(self::X0);
        $p->Cell(self::UTIL, 16, $eq['no_inventario'] . ' · ' . (Dat::ETIQUETAS[$eq['estatus']][0] ?? $eq['estatus']) . ($vhf ? ' · Dictamen: ' . (Dat::DICTAMENES[$eq['dictamen']][0] ?? 'sin inspección') : ''), 0, 1, 'L');

        $this->titulo('Datos del equipo');
        $datos = [
            'No. de inventario' => $eq['no_inventario'], 'Estatus' => Dat::ETIQUETAS[$eq['estatus']][0] ?? $eq['estatus'],
            'Marca' => $eq['marca'] ?: '—', 'Modelo' => $eq['modelo'] ?: '—',
            'Número de serie' => $eq['numero_serie'] ?: '—',
        ];
        $datos += $vhf ? ['Tipo de equipo' => Dat::nombreTipo($eq), 'Dictamen actual' => Dat::DICTAMENES[$eq['dictamen']][0] ?? 'Sin inspección',
                          'Frecuencias' => $eq['frecuencias'] ?: '—']
                       : ['MAC Address' => $eq['mac_address'] ?: '—'];
        $datos += ['Adquisición' => self::f($eq['fecha_adquisicion']), 'Registro' => self::f(substr($eq['creado_en'], 0, 10))];
        $this->datos($datos);
        if ($eq['observaciones']) $this->datos(['Observaciones' => $eq['observaciones']]);

        $vig = ($resguardos && $resguardos[0]['fecha_retiro'] === null) ? $resguardos[0] : null;
        $this->titulo('Resguardo y ubicación actuales');
        if (!$vig) {
            $this->fuente(9);
            $p->SetX(self::X0);
            $p->Cell(self::UTIL, 14, 'Sin resguardo vigente.', 0, 1);
        } else {
            $d = [
                'Asignación' => Dat::ASIGNACIONES[$vig['tipo_asignacion']], 'Desde' => self::f($vig['fecha_asignacion']),
                'Resguardante' => $vig['resguardante'] ?: '—', 'Cargo / institución' => $vig['cargo'] ?: '—',
                'Teléfono' => $vig['telefono'] ?: '—',
            ];
            if ($vig['sitio']) {
                $d += ['Sitio' => $vig['sitio'], 'Zona' => $vig['zona'] ? Dat::ZONAS[$vig['zona']] : '—',
                       'Coordenadas' => $vig['latitud'] !== null ? (float) $vig['latitud'] . ', ' . (float) $vig['longitud'] : '—',
                       'Altitud' => $vig['altitud'] !== null ? number_format((float) $vig['altitud'], 1) . ' msnm' : '—'];
                if ($vig['direccion']) $d['Dirección'] = $vig['direccion'];
            } elseif ($vig['numero_economico']) {
                $d['Unidad'] = $vig['numero_economico'] . ' · ' . $vig['unidad'];
            }
            $this->datos($d);
        }

        $ant = array_values(array_filter($resguardos, fn($r) => $r['fecha_retiro'] !== null));
        $this->titulo('Resguardos anteriores');
        $this->tabla([['Del', 62], ['Al', 62], ['Ubicación', 158], ['Resguardante', 140], ['Cargo', 110]],
            array_map(fn($r) => [self::f($r['fecha_asignacion']), self::f($r['fecha_retiro']),
                                 $r['sitio'] ?? ($r['numero_economico'] ? 'Unidad ' . $r['numero_economico'] : Dat::ASIGNACIONES[$r['tipo_asignacion']]),
                                 $r['resguardante'] ?: '—', $r['cargo'] ?: '—'], $ant),
            'Sin resguardos anteriores.');

        $hechos = array_values(array_filter($mttos, fn($m) => $m['estado'] === 'realizado'));
        $programados = array_values(array_filter($mttos, fn($m) => $m['estado'] === 'programado'));
        if ($programados) {
            $this->titulo('Servicios programados');
            $this->tabla([['Fecha', 70], ['Tipo', 90], ['Trabajo a realizar', 252], ['Técnico', 120]],
                array_map(fn($m) => [self::f($m['fecha_programada']), Dat::TIPOS_SERVICIO[$m['tipo']] ?? $m['tipo'], $m['descripcion'], $m['tecnico'] ?: '—'],
                          array_reverse($programados)), '');
        }
        $this->titulo($vhf ? 'Historial de inspecciones y mantenimiento' : 'Bitácora de mantenimiento');
        $detalle = function ($m) use ($vhf) {
            $txt = $m['descripcion'];
            if ($m['componentes']) {
                $c = [];
                foreach (Dat::COMPONENTES as $k => $n) if (isset($m['componentes'][$k])) $c[] = $n . ': ' . Dat::DICTAMENES[$m['componentes'][$k]][0];
                $txt .= "\n" . implode(' · ', $c);
            }
            if ($m['refacciones']) $txt .= "\n" . ($vhf ? 'Repuestos: ' : 'Refacciones: ') . $m['refacciones'];
            return $txt;
        };
        if ($vhf) {
            $this->tabla([['Fecha', 58], ['Servicio', 72], ['Trabajo / componentes / repuestos', 222], ['Dictamen', 62], ['Técnico', 118]],
                array_map(fn($m) => [self::f($m['fecha_realizada']), Dat::TIPOS_SERVICIO[$m['tipo']] ?? $m['tipo'], $detalle($m),
                                     Dat::DICTAMENES[$m['dictamen']][0] ?? '—', $m['tecnico'] ?: '—'], $hechos),
                'Sin inspecciones ni mantenimientos registrados.');
        } else {
            $this->tabla([['Fecha', 58], ['Tipo', 62], ['Falla o trabajo / refacciones', 236], ['Técnico', 106], ['Próximo', 70]],
                array_map(fn($m) => [self::f($m['fecha_realizada']), Dat::TIPOS_SERVICIO[$m['tipo']] ?? $m['tipo'], $detalle($m),
                                     $m['tecnico'] ?: '—', self::f($m['proxima_fecha'])], $hechos),
                'Sin servicios registrados.');
        }
    }
}
