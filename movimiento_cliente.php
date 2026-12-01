<?php
// Registra la ENTRADA de un cliente frecuente al leer su QR (o escribir su código).
// Si el cliente ya está dentro, NO crea nada: devuelve su ticket activo para que app.js registre la SALIDA.
require_once __DIR__ . '/api_helpers.php';

requerirRol(['admin', 'usuario']);
$d = leerJson();

$codigo = mb_strtoupper(trim((string) ($d['codigo'] ?? '')), 'UTF-8');

// Busca al cliente por su código
$stmt = $conexion->prepare("SELECT * FROM clientes WHERE codigo = ? LIMIT 1");
$stmt->execute([$codigo]);
$cliente = $stmt->fetch();
if (!$cliente) {
    responder(['success' => false, 'error' => 'No existe un cliente frecuente con ese código'], 404);
}

// Si el QR trae firma, debe coincidir con la guardada (así se detecta un QR alterado)
$firma = (string) ($d['firma'] ?? '');
if ($firma !== '' && !hash_equals($cliente['hash'], $firma)) {
    responder(['success' => false, 'error' => 'El QR fue alterado: la firma no coincide'], 403);
}

// Revisa si ya tiene una visita activa (está dentro del estacionamiento)
$stmt = $conexion->prepare(
    "SELECT v.*, c.codigo AS cliente_codigo, c.nombre AS cliente_nombre
     FROM vehiculos v JOIN clientes c ON c.id = v.cliente_id
     WHERE v.cliente_id = ? AND v.estado = 'ACTIVO' ORDER BY v.id DESC LIMIT 1"
);
$stmt->execute([$cliente['id']]);
$activo = $stmt->fetch();

if ($activo) {
    // Ya está dentro: esto es una SALIDA. app.js calcula el cobro y llama a actualizar_vehiculo.php
    responder([
        'success' => true,
        'accion'  => 'salida',
        'cliente' => filaACliente($cliente),
        'ticket'  => filaATicket($activo),
    ]);
}

// No está dentro: esto es una ENTRADA. Se crea un ticket ligado al cliente
$ticket = crearTicket($conexion, $cliente['placa'], $cliente['tipo'], (int) $cliente['id']);
$ticket['clienteCodigo'] = $cliente['codigo'];
$ticket['clienteNombre'] = $cliente['nombre'];

responder([
    'success' => true,
    'accion'  => 'entrada',
    'cliente' => filaACliente($cliente),
    'ticket'  => $ticket,
]);
