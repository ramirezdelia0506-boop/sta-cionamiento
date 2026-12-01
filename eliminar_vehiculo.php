<?php
// Elimina un ticket de la base de datos. Solo administrador.
require_once __DIR__ . '/api_helpers.php';

requerirAdmin();
$d = leerJson();

$folio = trim($d['folio'] ?? '');
if ($folio === '') {
    responder(['success' => false, 'error' => 'Falta el folio'], 400);
}

// Borra el registro con ese folio
$stmt = $conexion->prepare("DELETE FROM vehiculos WHERE folio = ?");
$stmt->execute([$folio]);

// Si no se borró nada, el folio no existía
if ($stmt->rowCount() === 0) {
    responder(['success' => false, 'error' => 'El ticket no existe'], 404);
}

responder(['success' => true]);
