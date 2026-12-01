<?php
// Registra la salida y el cobro de un ticket (lo usan el admin y el usuario al leer el QR de un cliente frecuente).
require_once __DIR__ . '/api_helpers.php';

requerirRol(['admin', 'usuario']);
$d = leerJson();

$folio  = trim($d['folio'] ?? '');
$salida = (int) ($d['exitTime'] ?? 0);
$monto  = round((float) ($d['monto'] ?? 0), 2);

// Valida que lleguen datos coherentes
if ($folio === '' || $salida <= 0 || $monto < 0) {
    responder(['success' => false, 'error' => 'Datos de salida no válidos'], 400);
}

// Solo actualiza si el ticket sigue ACTIVO (evita cobrar dos veces el mismo ticket)
$stmt = $conexion->prepare(
    "UPDATE vehiculos SET hora_salida = ?, monto = ?, estado = 'FINALIZADO'
     WHERE folio = ? AND estado = 'ACTIVO'"
);
$stmt->execute([$salida, $monto, $folio]);

// Si no se modificó ninguna fila, el ticket no existe o ya estaba pagado
if ($stmt->rowCount() === 0) {
    responder(['success' => false, 'error' => 'El ticket no existe o ya estaba finalizado'], 404);
}

responder(['success' => true]);
