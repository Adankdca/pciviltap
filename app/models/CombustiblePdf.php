<?php
/**
 * PDF del "Formato único de combustible y recorrido" (Oficialía Mayor), tamaño oficio horizontal,
 * con la misma distribución que el formato en papel: encabezado con logos, tabla de 8 renglones,
 * subtotal/total, 5 firmantes y nota. Los firmantes, el encabezado y la nota vienen de comb_ajustes.
 * Fuente: Arimo (mismas medidas que Arial, licencia OFL) en app/lib/tfpdf/font/unifont.
 */
require_once __DIR__ . '/../lib/tfpdf/tfpdf.php';
require_once __DIR__ . '/../lib/tfpdf/font/unifont/ttfonts.php';

class CombustiblePdf
{
    private const ANCHO = 1008.0;           // oficio (8.5" x 14") horizontal, en puntos
    private const ALTO = 612.0;
    private const X0 = 26.0;
    private const ANCHO_TABLA = 950.0;
    // Columnas en proporción al formato impreso
    private const COLS = [
        'econ' => 100, 'nombre' => 290, 'cap' => 100, 'marca' => 125, 'modelo' => 70, 'placas' => 98, 'serie' => 210,
        'sol' => 113, 'aut' => 116, 'importe' => 130, 'ticket' => 134, 'kmi' => 126, 'kmf' => 115, 'recorrido' => 414, 'firma' => 153,
    ];
    private const ALTO_RENGLON = 34.0;
    private const LOGO_TAPACHULA = __DIR__ . '/../../public/assets/img/logos/tapachula-2024-2027.png';
    private const LOGO_PC = __DIR__ . '/../../public/assets/img/logos/pc-tapachula.png';
    private const LOGO_OM = __DIR__ . '/../recursos/oficialia_mayor.png';

    private tFPDF $pdf;
    private array $w = [];

    /** Devuelve los bytes del PDF */
    public static function generar(array $formato, array $cargas, array $ajustes): string
    {
        $c = new self();
        $c->pagina($formato, array_slice($cargas, 0, Combustible::MAX_RENGLONES), $ajustes);
        return $c->pdf->Output('S');
    }

    private function __construct()
    {
        $this->pdf = new tFPDF('L', 'pt', [self::ALTO, self::ANCHO]);
        $this->pdf->SetAutoPageBreak(false);
        $this->pdf->SetMargins(0, 0, 0);
        $this->pdf->SetCreator('PCIVILTAP');
        $this->pdf->SetTitle('Formato único de combustible y recorrido', true);
        $this->pdf->AddFont('Arimo', '', 'Arimo-Regular.ttf', true);
        $this->pdf->AddFont('Arimo', 'B', 'Arimo-Bold.ttf', true);
        $total = array_sum(self::COLS);
        foreach (self::COLS as $k => $v) $this->w[$k] = $v * self::ANCHO_TABLA / $total;
        $this->pdf->SetLineWidth(0.6);
        $this->pdf->SetDrawColor(0, 0, 0);
        $this->pdf->SetTextColor(0, 0, 0);
    }

    private function fuente(float $tam, bool $negrita = false): void
    {
        $this->pdf->SetFont('Arimo', $negrita ? 'B' : '', $tam);
    }

    /** Escribe texto centrado vertical y horizontalmente (o alineado) dentro de una caja, partiéndolo en renglones */
    private function texto(float $x, float $y, float $w, float $h, string $txt, float $tam, bool $negrita = false, string $alin = 'C'): void
    {
        $txt = trim($txt);
        if ($txt === '') return;
        $this->fuente($tam, $negrita);
        $lineas = $this->partir($txt, $w - 4);
        // si no cabe (de alto, o una palabra más ancha que la columna), se reduce la letra
        while ((count($lineas) * $tam * 1.15 > $h - 2 || $this->masAncha($lineas) > $w - 4) && $tam > 4.5) {
            $tam -= 0.5;
            $this->fuente($tam, $negrita);
            $lineas = $this->partir($txt, $w - 4);
        }
        $alto = $tam * 1.15;
        $yy = $y + ($h - count($lineas) * $alto) / 2;
        foreach ($lineas as $l) {
            $this->pdf->SetXY($x + 2, $yy);
            $this->pdf->Cell($w - 4, $alto, $l, 0, 0, $alin);
            $yy += $alto;
        }
    }

    private function masAncha(array $lineas): float
    {
        $max = 0.0;
        foreach ($lineas as $l) $max = max($max, $this->pdf->GetStringWidth($l));
        return $max;
    }

    private function partir(string $txt, float $ancho): array
    {
        $out = [];
        foreach (preg_split('/\n/', $txt) as $parrafo) {
            $linea = '';
            foreach (preg_split('/\s+/u', trim($parrafo)) as $pal) {
                $prueba = $linea === '' ? $pal : "$linea $pal";
                if ($this->pdf->GetStringWidth($prueba) <= $ancho || $linea === '') {
                    $linea = $prueba;
                } else {
                    $out[] = $linea;
                    $linea = $pal;
                }
            }
            $out[] = $linea;
        }
        return $out;
    }

    private function caja(float $x, float $y, float $w, float $h): void
    {
        $this->pdf->Rect($x, $y, $w, $h);
    }

    private static function litros($v): string
    {
        if ($v === null || $v === '') return '';
        $v = (float) $v;
        return floor($v) == $v ? number_format($v, 0) : number_format($v, 2);
    }

    private function pagina(array $f, array $cargas, array $a): void
    {
        $p = $this->pdf;
        $p->AddPage();
        $x0 = self::X0;
        $fin = $x0 + self::ANCHO_TABLA;

        // ---- Encabezado
        if (is_file(self::LOGO_TAPACHULA)) $p->Image(self::LOGO_TAPACHULA, $x0 + 10, 30, 110);
        $p->SetLineWidth(1.6);
        $p->Line($x0 + 2, 74, $x0 + 133, 74);
        $p->SetLineWidth(0.6);
        $lineas = array_values(array_filter(array_map('trim', explode("\n", $a['encabezado'])), 'strlen'));
        $y = 30;
        foreach ($lineas as $i => $l) {
            $this->fuente($i === 0 ? 9.5 : 9, $i === 0);
            $p->SetXY(0, $y);
            $p->Cell(self::ANCHO, 11, $l, 0, 0, 'C');
            $y += 11;
        }
        if (is_file(self::LOGO_PC)) $p->Image(self::LOGO_PC, 705, 34, 0, 34);
        if (is_file(self::LOGO_OM)) $p->Image(self::LOGO_OM, 868, 44, 100);
        $p->Line(700, 76, 852, 76);

        $this->fuente(8);
        $p->SetXY($x0 + 2, 90);
        $p->Cell(400, 10, mb_strtoupper($f['area']), 0, 0, 'L');
        $marca = fn($t) => $f['combustible'] === $t ? 'X' : ' ';
        $p->SetXY(705, 90);
        $p->Cell(150, 10, 'COMBUSTIBLE:  GASOLINA (' . $marca('gasolina') . ')', 0, 0, 'L');
        $p->SetXY(830, 90);
        $p->Cell(70, 10, 'DIESEL (' . $marca('diesel') . ')', 0, 0, 'L');
        $p->SetXY(900, 90);
        $p->Cell($fin - 900, 10, date('d/m/Y', strtotime($f['fecha'])), 0, 0, 'R');

        // ---- Tabla: encabezados
        $w = $this->w;
        $y = 106;
        $h1 = 11;
        $h2 = 22;
        $x = $x0;
        $col = [];
        foreach ($w as $k => $ancho) { $col[$k] = $x; $x += $ancho; }
        $simple = ['econ' => 'No. ECON.', 'nombre' => 'NOMBRE', 'kmi' => "KM INICIAL\n(ULTIMA CARGA)", 'kmf' => "KM FINAL\n(CARGA EN\nGASOLINERA)",
                   'recorrido' => 'RECORRIDO', 'firma' => 'FIRMA'];
        foreach ($simple as $k => $t) {
            $this->caja($col[$k], $y, $w[$k], $h1 + $h2);
            $this->texto($col[$k], $y, $w[$k], $h1 + $h2, $t, 5.5);
        }
        $vehiculo = $w['cap'] + $w['marca'] + $w['modelo'] + $w['placas'] + $w['serie'];
        $this->caja($col['cap'], $y, $vehiculo, $h1);
        $this->texto($col['cap'], $y, $vehiculo, $h1, 'DATOS DEL VEHICULO', 5.5);
        $comb = $w['sol'] + $w['aut'] + $w['importe'] + $w['ticket'];
        $this->caja($col['sol'], $y, $comb, $h1);
        $this->texto($col['sol'], $y, $comb, $h1, 'COMBUSTIBLE', 5.5);
        $sub = ['cap' => "CAPACIDAD DEL\nTANQUE", 'marca' => 'MARCA', 'modelo' => 'MODELO', 'placas' => 'PLACAS', 'serie' => 'NO. SERIE',
                'sol' => 'LTS. SOLICITADOS', 'aut' => 'LTS. AUTORIZADOS', 'importe' => 'IMPORTE', 'ticket' => 'TICKET'];
        foreach ($sub as $k => $t) {
            $this->caja($col[$k], $y + $h1, $w[$k], $h2);
            $this->texto($col[$k], $y + $h1, $w[$k], $h2, $t, 5.5);
        }

        // ---- Renglones
        $y += $h1 + $h2;
        $hr = self::ALTO_RENGLON;
        for ($i = 0; $i < Combustible::MAX_RENGLONES; $i++) {
            $c = $cargas[$i] ?? null;
            $valores = $c ? [
                'econ' => $c['numero_economico'], 'nombre' => (string) $c['nombre'],
                'cap' => $c['capacidad_tanque'] ? (string) $c['capacidad_tanque'] : '', 'marca' => (string) $c['marca'],
                'modelo' => (string) $c['modelo'], 'placas' => (string) ($c['placas'] ?: 'S/P'), 'serie' => (string) $c['numero_serie'],
                'sol' => self::litros($c['litros_solicitados']), 'aut' => self::litros($c['litros_autorizados']),
                'importe' => $c['importe'] !== null ? '$' . number_format((float) $c['importe'], 2) : '', 'ticket' => (string) $c['ticket'],
                'kmi' => $c['km_inicial'] !== null ? number_format((int) $c['km_inicial']) : '',
                'kmf' => $c['km_final'] !== null ? number_format((int) $c['km_final']) : '',
                'recorrido' => (string) $c['recorrido'], 'firma' => '',
            ] : [];
            foreach ($w as $k => $ancho) {
                $this->caja($col[$k], $y, $ancho, $hr);
                if (isset($valores[$k]) && $valores[$k] !== '') {
                    $grande = in_array($k, ['econ', 'serie', 'sol'], true);
                    $this->texto($col[$k], $y, $ancho, $hr, $valores[$k], $k === 'recorrido' || $k === 'nombre' ? 7 : 8, $grande, $k === 'recorrido' ? 'L' : 'C');
                }
            }
            $y += $hr;
        }

        // ---- Subtotal y total (litros autorizados e importe)
        $litros = 0.0;
        $importe = 0.0;
        $hayL = $hayI = false;
        foreach ($cargas as $c) {
            if ($c['litros_autorizados'] !== null) { $litros += (float) $c['litros_autorizados']; $hayL = true; }
            if ($c['importe'] !== null) { $importe += (float) $c['importe']; $hayI = true; }
        }
        $hs = 12;
        $etq = $col['serie'];
        foreach (['SUBTOTAL:', 'TOTAL:'] as $j => $t) {
            $yy = $y + $j * $hs;
            $this->caja($etq, $yy, $w['serie'], $hs);
            $this->fuente(6);
            $p->SetXY($etq + 3, $yy);
            $p->Cell($w['serie'] - 6, $hs, $t, 0, 0, 'L');
            foreach (['sol', 'aut', 'importe'] as $k) $this->caja($col[$k], $yy, $w[$k], $hs);
            if ($hayL) $this->texto($col['aut'], $yy, $w['aut'], $hs, self::litros($litros), 7.5, $j === 1);
            if ($hayI) $this->texto($col['importe'], $yy, $w['importe'], $hs, '$' . number_format($importe, 2), 7.5, $j === 1);
        }

        // ---- Firmantes
        $y += 2 * $hs + 30;
        $anchos = [390, 610, 360, 473, 467];
        $suma = array_sum($anchos);
        $xf = $x0 - 2;
        $hf = 52;
        for ($i = 1; $i <= Combustible::FIRMAS; $i++) {
            $wf = $anchos[$i - 1] * (self::ANCHO_TABLA + 4) / $suma;
            $this->caja($xf, $y, $wf, $hf);
            $this->texto($xf, $y + 1, $wf, 9, mb_strtoupper($a["f{$i}_titulo"]), 5.5);
            $this->texto($xf, $y + 11, $wf, 14, mb_strtoupper($a["f{$i}_nombre"]), 6.5);
            $this->texto($xf, $y + 30, $wf, 20, mb_strtoupper($a["f{$i}_cargo"]), 6.5);
            $xf += $wf;
        }

        // ---- Nota
        $nota = trim($a['nota']);
        if ($nota !== '') {
            $y += $hf + 8;
            $this->fuente(9, true);
            $p->SetXY($x0 + 2, $y);
            $p->Cell(42, 11, 'NOTA:', 0, 0, 'L');
            $p->SetXY($x0 + 46, $y);
            $p->MultiCell(self::ANCHO_TABLA - 50, 11, mb_strtoupper($nota), 0, 'L');
        }
        if (trim((string) $f['observaciones']) !== '') {
            $this->fuente(7);
            $p->SetXY($x0 + 2, $p->GetY() + 4);
            $p->MultiCell(self::ANCHO_TABLA - 4, 9, 'Observaciones: ' . $f['observaciones'], 0, 'L');
        }
    }
}
