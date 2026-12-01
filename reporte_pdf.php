<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!in_array($_SESSION['rol'] ?? '', ['admin', 'usuario'], true)) {
    http_response_code(403);
    die('Acceso denegado. Inicia sesión.');
}

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/fpdf/fpdf.php';

// FPDF usa codificación Windows-1252: esta función convierte los textos con acentos y ñ
function t($texto) {
    return iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $texto);
}

// Convierte milisegundos a fecha legible (31/12/2026 14:30)
function fecha($ms) {
    return $ms ? date('d/m/Y H:i', (int) floor($ms / 1000)) : '---';
}

// Clase propia del PDF: define encabezado y pie de cada página
class ReportePDF extends FPDF
{
    // Se dibuja solo al inicio de cada página
    function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(120, 0, 46);
        $this->Cell(0, 8, t('REPORTE GENERAL DE VEHÍCULOS'), 0, 1, 'C');
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, t('Sistema de Estacionamiento - Generado el ' . date('d/m/Y H:i:s')), 0, 1, 'C');
        $this->Ln(5);
        $this->cabeceraTabla();
    }

    // Se dibuja solo al final de cada página
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, t('Página ') . $this->PageNo() . ' / {nb}', 0, 0, 'C');
    }

    // Anchos de las 9 columnas (suman 277 mm: hoja carta horizontal)
    public $anchos = [24, 28, 26, 38, 38, 22, 28, 28, 45];

    // Fila de títulos de la tabla
    function cabeceraTabla()
    {
        $titulos = ['Folio', 'Placa', 'Tipo', 'Entrada', 'Salida', 'Monto ($)', 'Estado', 'Cliente', 'firma'];
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(135, 38, 75);
        $this->SetTextColor(255, 255, 255);
        foreach ($titulos as $i => $titulo) {
            $this->Cell($this->anchos[$i], 8, t($titulo), 1, 0, 'C', true);
        }
        $this->Ln();
    }
}

// Lee TODOS los registros de la base de datos, del más antiguo al más nuevo
$filas = $conexion->query(
    "SELECT v.*, c.codigo AS cliente_codigo FROM vehiculos v
     LEFT JOIN clientes c ON c.id = v.cliente_id ORDER BY v.id ASC"
)->fetchAll();

// Nombres amigables para el tipo de vehículo
$tipos = ['AUTO' => 'Automóvil', 'MOTO' => 'Motocicleta', 'TRUCK' => 'Camioneta'];

$pdf = new ReportePDF('L', 'mm', 'Letter');
$pdf->AliasNbPages();
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(30, 30, 30);
$total = 0;
$activos = 0;
$relleno = false;

if (!$filas) {
    $pdf->Cell(array_sum($pdf->anchos), 10, t('No hay vehículos registrados.'), 1, 1, 'C');
}

foreach ($filas as $f) {
    $pdf->SetFillColor($relleno ? 240 : 255, $relleno ? 245 : 255, $relleno ? 250 : 255);
    $w = $pdf->anchos;
    $pdf->Cell($w[0], 7, t($f['folio']), 1, 0, 'C', true);
    $pdf->Cell($w[1], 7, t($f['placa']), 1, 0, 'C', true);
    $pdf->Cell($w[2], 7, t($tipos[$f['tipo']] ?? $f['tipo']), 1, 0, 'C', true);
    $pdf->Cell($w[3], 7, fecha($f['hora_entrada']), 1, 0, 'C', true);
    $pdf->Cell($w[4], 7, fecha($f['hora_salida']), 1, 0, 'C', true);
    $pdf->Cell($w[5], 7, number_format((float) $f['monto'], 2), 1, 0, 'R', true);
    $pdf->Cell($w[6], 7, t($f['estado']), 1, 0, 'C', true);
    $pdf->Cell($w[7], 7, t($f['cliente_codigo'] ?? '---'), 1, 0, 'C', true);
    $pdf->SetFont('Courier', '', 7);
    $pdf->Cell($w[8], 7, substr($f['hash'], 0, 16) . '...', 1, 1, 'C', true);
    $pdf->SetFont('Arial', '', 8);

    $total += (float) $f['monto'];
    if ($f['estado'] === 'ACTIVO') $activos++;
    $relleno = !$relleno;
}

// Resumen al final
$pdf->Ln(4);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(30, 30, 30);
$pdf->Cell(0, 6, t('Total de registros: ' . count($filas) . '   |   Dentro del estacionamiento: ' . $activos . '   |   Total cobrado: $' . number_format($total, 2)), 0, 1, 'L');

// 'I' = mostrar en el navegador (el usuario puede descargarlo desde ahí)
$pdf->Output('I', 'Reporte_Vehiculos.pdf');
