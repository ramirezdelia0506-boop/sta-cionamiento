<?php
// Genera un PDF con TODOS los clientes frecuentes registrados. Solo administrador.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (($_SESSION['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    die('Acceso denegado. Inicia sesión como administrador.');
}

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/fpdf/fpdf.php';

// FPDF usa codificación Windows-1252: esta función convierte los textos con acentos y ñ
function t($texto) {
    return iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $texto);
}

// Convierte milisegundos a fecha y hora legible (31/12/2026 14:30)
function fecha($ms) {
    return $ms ? date('d/m/Y H:i', (int) floor($ms / 1000)) : '---';
}

class ClientesPDF extends FPDF
{
    // Anchos de las 7 columnas (suman 277 mm: hoja carta horizontal)
    public $anchos = [24, 70, 36, 28, 28, 38, 53];

    // Se dibuja al inicio de cada página
    function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(120, 0, 46);
        $this->Cell(0, 8, t('REPORTE DE CLIENTES FRECUENTES'), 0, 1, 'C');
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, t('Sistema de Estacionamiento - Generado el ' . date('d/m/Y H:i:s')), 0, 1, 'C');
        $this->Ln(5);
        $titulos = ['Código', 'Nombre', 'RFC', 'Placa', 'Tipo', 'Fecha de alta', 'Estado'];
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(135, 38, 75);
        $this->SetTextColor(255, 255, 255);
        foreach ($titulos as $i => $titulo) {
            $this->Cell($this->anchos[$i], 8, t($titulo), 1, 0, 'C', true);
        }
        $this->Ln();
    }

    // Se dibuja al final de cada página
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, t('Página ') . $this->PageNo() . ' / {nb}', 0, 0, 'C');
    }
}

// Lee TODOS los clientes y si están dentro del estacionamiento ahora
$filas = $conexion->query(
    "SELECT c.*,
            (SELECT COUNT(*) FROM vehiculos v WHERE v.cliente_id = c.id AND v.estado = 'ACTIVO') AS dentro
     FROM clientes c ORDER BY c.id ASC"
)->fetchAll();

$tipos = ['AUTO' => 'Automóvil', 'MOTO' => 'Motocicleta', 'TRUCK' => 'Camioneta'];

$pdf = new ClientesPDF('L', 'mm', 'Letter');
$pdf->AliasNbPages();
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();
$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(30, 30, 30);

if (!$filas) {
    $pdf->Cell(array_sum($pdf->anchos), 10, t('No hay clientes frecuentes registrados.'), 1, 1, 'C');
}

$relleno = false;
foreach ($filas as $f) {
    $pdf->SetFillColor($relleno ? 240 : 255, $relleno ? 245 : 255, $relleno ? 250 : 255);
    $w = $pdf->anchos;
    $pdf->Cell($w[0], 7, t($f['codigo']), 1, 0, 'C', true);
    $pdf->Cell($w[1], 7, t($f['nombre']), 1, 0, 'L', true);
    $pdf->Cell($w[2], 7, t($f['rfc']), 1, 0, 'C', true);
    $pdf->Cell($w[3], 7, t($f['placa']), 1, 0, 'C', true);
    $pdf->Cell($w[4], 7, t($tipos[$f['tipo']] ?? $f['tipo']), 1, 0, 'C', true);
    $pdf->Cell($w[5], 7, fecha($f['fecha_alta']), 1, 0, 'C', true);
    $pdf->Cell($w[6], 7, t((int) $f['dentro'] > 0 ? 'Dentro del estacionamiento' : 'Fuera'), 1, 1, 'C', true);
    $relleno = !$relleno;
}

$pdf->Ln(4);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(30, 30, 30);
$pdf->Cell(0, 6, t('Total de clientes frecuentes: ' . count($filas)), 0, 1, 'L');

$pdf->Output('I', 'Reporte_Clientes_Frecuentes.pdf');
