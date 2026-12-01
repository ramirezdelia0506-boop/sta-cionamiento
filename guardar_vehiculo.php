<?php
// Registra un vehículo nuevo en la tabla `vehiculos`. Solo administrador.
require_once __DIR__ . '/api_helpers.php';

requerirRol(['admin', 'usuario']);           // Administrador y usuario registran entradas
$d = leerJson();

$placa = limpiarPlaca($d['placa'] ?? '');
$tipo  = $d['tipo'] ?? '';

// Valida la placa y el tipo
if (!placaValida($placa) || !tipoValido($tipo)) {
    responder(['success' => false, 'error' => 'Placa o tipo de vehículo no válidos'], 400);
}

// Crea el ticket (INSERT en MySQL) y responde con él
responder(['success' => true, 'ticket' => crearTicket($conexion, $placa, $tipo)]);
