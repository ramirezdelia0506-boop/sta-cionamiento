<?php
// Da de alta a un cliente frecuente en la tabla `clientes`.
// Lo pueden usar el administrador y el usuario de recepción (que solo puede dar de alta).
require_once __DIR__ . '/api_helpers.php';

requerirRol(['admin', 'usuario']);
$d = leerJson();

// Limpia los datos recibidos
$nombre = trim(preg_replace('/\s+/u', ' ', (string) ($d['nombre'] ?? '')));
$rfc    = mb_strtoupper(trim((string) ($d['rfc'] ?? '')), 'UTF-8');
$placa  = limpiarPlaca($d['placa'] ?? '');
$tipo   = $d['tipo'] ?? '';

// Valida cada dato y responde con un mensaje claro si algo está mal
if (!preg_match('/^[\p{L} .\'-]{3,100}$/u', $nombre)) {
    responder(['success' => false, 'error' => 'El nombre debe tener de 3 a 100 letras'], 400);
}
// RFC: 3 o 4 letras + 6 dígitos de fecha + 3 caracteres (12 para empresas, 13 para personas)
if (!preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u', $rfc)) {
    responder(['success' => false, 'error' => 'El RFC no es válido (12 o 13 caracteres, ej. GOMA800101AB1)'], 400);
}
if (!placaValida($placa)) {
    responder(['success' => false, 'error' => 'La placa no es válida (3 a 12 letras, números o guion)'], 400);
}
if (!tipoValido($tipo)) {
    responder(['success' => false, 'error' => 'Tipo de vehículo no válido'], 400);
}

// Revisa que el RFC y la placa no estén ya registrados
$stmt = $conexion->prepare("SELECT rfc, placa FROM clientes WHERE rfc = ? OR placa = ? LIMIT 1");
$stmt->execute([$rfc, $placa]);
if ($existe = $stmt->fetch()) {
    $campo = ($existe['rfc'] === $rfc) ? 'RFC' : 'placa';
    responder(['success' => false, 'error' => "Ya existe un cliente frecuente con ese $campo"], 409);
}

$fechaAlta = ahoraMs();

$conexion->beginTransaction();

// 1) Inserta con un código temporal para que MySQL asigne el id
$stmt = $conexion->prepare(
    "INSERT INTO clientes (codigo, nombre, rfc, placa, tipo, hash, fecha_alta, creado_por) VALUES (?, ?, ?, ?, ?, '', ?, ?)"
);
$stmt->execute([uniqid('TMP'), $nombre, $rfc, $placa, $tipo, $fechaAlta, (int) $_SESSION['usuario_id']]);

// 2) Con el id se arma el código del cliente (id 1 -> CLI-1001) y su firma
$id     = (int) $conexion->lastInsertId();
$codigo = 'CLI-' . (1000 + $id);
$hash   = generarHash($codigo, $placa, $tipo, $rfc);

// 3) Actualiza el registro con el código y la firma reales
$stmt = $conexion->prepare("UPDATE clientes SET codigo = ?, hash = ? WHERE id = ?");
$stmt->execute([$codigo, $hash, $id]);

$conexion->commit();

// Devuelve el cliente ya guardado
responder([
    'success' => true,
    'cliente' => [
        'id' => $id, 'codigo' => $codigo, 'nombre' => $nombre, 'rfc' => $rfc,
        'placa' => $placa, 'tipo' => $tipo, 'hash' => $hash,
        'fechaAlta' => $fechaAlta, 'dentro' => false,
    ],
]);
