<?php
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', 0);
ob_start();

session_start();
require('fpdf/fpdf.php');
include('config.php');

if (!isset($_SESSION['rol'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) die("ID no proporcionado");
$id = intval($_GET['id']);
$res = $conn->query("SELECT * FROM reportes WHERE id = $id");
$data = $res->fetch_assoc();

if (!$data) die("Reporte no encontrado");
$fotos = json_decode($data['fotos'], true);

if (!function_exists('to_iso')) {
    function to_iso($t) {
        return mb_convert_encoding($t ?? '', 'ISO-8859-1', 'UTF-8');
    }
}

class PDF extends FPDF {
    protected $datos_unidad;
    function setUnidad($d) { $this->datos_unidad = $d; }

    function Header() {
        if (file_exists('logo_cdmx.png')) {
            $this->Image('logo_cdmx.png', 10, 8, 82.5);
        }

        $posX = 135;
        $this->SetXY($posX, 8);
        $this->SetFont('Arial', '', 6);
        $this->Cell(70, 2.5, to_iso('CIUDAD DE MÉXICO'), 0, 1, 'L');
        $this->SetX($posX); $this->Cell(70, 2.5, to_iso('CAPITAL DE LA TRANSFORMACIÓN'), 0, 1, 'L');
        $this->SetX($posX); $this->Cell(70, 2.5, to_iso('SECRETARÍA DE SEGURIDAD CIUDADANA'), 0, 1, 'L');
        $this->SetX($posX); $this->Cell(70, 2.5, to_iso('OFICIALÍA MAYOR'), 0, 1, 'L');
        $this->SetX($posX); $this->Cell(70, 2.5, to_iso('SUBDIRECCIÓN DE RIESGOS Y ASEGURAMIENTO'), 0, 1, 'L');

        $this->SetY(33);
        $this->SetTextColor(107, 30, 52);

        if ($this->PageNo() == 1) {
            $this->SetFont('Arial', 'B', 14);
            $this->Cell(0, 10, to_iso('REPORTE FOTOGRÁFICO DE REPARACION'), 0, 1, 'C');
        } else {
            $this->SetFont('Arial', 'B', 10);
            $texto_pag2 = "REPORTE FOTOGRÁFICO DE DISPOSITIVO ELECTRÓNICO PARA ABASTECIMIENTO DE COMBUSTIBLE (TAG, CODIGO DE BARRAS, IBUTTON)";
            $this->MultiCell(190, 4, to_iso($texto_pag2), 0, 'C');
        }

        $this->SetTextColor(0, 0, 0);

        $ancho_caja = 51.4;
        $separacion = 7.75;
        $x_ini = 10 + 10.15;
        $y_box = 52;

        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(240, 240, 240);

        $this->SetXY($x_ini, $y_box - 6);
        $this->Cell($ancho_caja, 6, to_iso('NO. SINIESTRO'), 0, 0, 'C');
        $this->SetX($x_ini + $ancho_caja + $separacion);
        $this->Cell($ancho_caja, 6, to_iso('NO. PLACA'), 0, 0, 'C');
        $this->SetX($x_ini + ($ancho_caja + $separacion) * 2);
        $this->Cell($ancho_caja, 6, to_iso('TIPO DE UNIDAD'), 0, 1, 'C');

        $this->SetXY($x_ini, $y_box);
        $this->Cell($ancho_caja, 11, to_iso($this->datos_unidad['n_inventario'] ?? ''), 1, 0, 'C', true);
        $this->SetX($x_ini + $ancho_caja + $separacion);
        $this->Cell($ancho_caja, 11, to_iso($this->datos_unidad['n_placa'] ?? ''), 1, 0, 'C', true);
        $this->SetX($x_ini + ($ancho_caja + $separacion) * 2);
        $this->Cell($ancho_caja, 11, strtoupper(to_iso($this->datos_unidad['n_tipo'] ?? '')), 1, 1, 'C', true);
    }

    function Footer() {
        $this->SetDrawColor(107, 30, 52);
        $this->SetLineWidth(0.8);
        $y_l = $this->GetPageHeight() - 20;
        $this->Line(10, $y_l, 200, $y_l);

        if (file_exists('logo_ssc.png')) {
            $this->Image('logo_ssc.png', 160, $y_l + 2, 40);
        }

        $this->SetXY(10, $y_l + 3);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(107, 30, 52);
        $this->Cell(0, 4, to_iso('CONDICIONES DE LA UNIDAD'), 0, 1, 'L');

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 6);
        $this->MultiCell(130, 2.5, to_iso("Arcos de Belen #78 SSC \nDocumento generado para fines de archivo"), 0, 'L');

        $this->SetY($y_l + 12);
        $this->SetFont('Arial', 'I', 7);
        $this->Cell(0, 5, to_iso('Página ') . $this->PageNo() . ' de {nb}', 0, 0, 'C');
    }
}

if (ob_get_length()) ob_end_clean();

$pdf = new PDF();
$pdf->setUnidad($data);
$pdf->AliasNbPages();
$pdf->AddPage();

if ($fotos && is_array($fotos)) {
    $fotos_validas = [];
    foreach ($fotos as $foto) {
        $path = 'uploads/' . $foto;
        if (file_exists($path) && filesize($path) > 0 && @getimagesize($path)) {
            $fotos_validas[] = $path;
        }
    }

    $total = count($fotos_validas);
    if ($total > 0) {
        $pageW = 210;
        $pageH = $pdf->GetPageHeight();
        $footerY = $pageH - 20;
        $bottomMargin = 6;
        $startY = 74;
        $usableH = $footerY - $bottomMargin - $startY;

        if ($total <= 4) {
            $cols = 2; $rows_per_page = 2; $gapX = 10; $gapY = 10;
        } elseif ($total <= 12) {
            $cols = 2; $rows_per_page = 3; $gapX = 10; $gapY = 8;
        } else {
            $cols = 3; $rows_per_page = 4; $gapX = 6; $gapY = 6;
        }

        $w = (190 - ($cols - 1) * $gapX) / $cols;
        $h = ($usableH - ($rows_per_page - 1) * $gapY) / $rows_per_page;

        $fotos_max_pagina = $cols * $rows_per_page;
        $offsetX = ($pageW - ($cols * $w + ($cols - 1) * $gapX)) / 2;

        $pdf->SetDrawColor(107, 30, 52);
        $pdf->SetLineWidth(0.4);

        foreach ($fotos_validas as $idx => $path) {
            if ($idx > 0 && $idx % $fotos_max_pagina === 0) {
                $pdf->AddPage();
                $pdf->SetDrawColor(107, 30, 52);
                $pdf->SetLineWidth(0.4);
            }

            $pos = $idx % $fotos_max_pagina;
            $fila = intdiv($pos, $cols);
            $columna = $pos % $cols;

            $x = $offsetX + ($columna * ($w + $gapX));
            $y = $startY + ($fila * ($h + $gapY));

            // Ajuste directo a las líneas del cuadro
            $pdf->Image($path, $x, $y, $w, $h);
            $pdf->Rect($x, $y, $w, $h);
        }
    }
}

$pdf->Output('I', 'Reporte_SSC_' . ($data['n_inventario'] ?? '0') . '.pdf');
?>
