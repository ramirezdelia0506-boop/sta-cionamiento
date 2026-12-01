<?php
// Funciones comunes de los archivos que responden JSON a app.js
// (vehículos, clientes frecuentes, movimientos, etc.).

require_once __DIR__ . '/conexion.php';

// Inicia la sesión PHP (donde se guarda quién inició sesión)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Todas las respuestas de estos archivos son JSON
header('Content-Type: application/json; charset=utf-8');

// Si ocurre un error inesperado, responde JSON en lugar de una página de error
set_exception_handler(function ($e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error del servidor: ' . $e->getMessage()]);
});

// Envía una respuesta JSON con un código HTTP y termina el script
function responder($datos, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Exige que haya una sesión iniciada; si no, responde 401
function requerirLogin() {
    if (empty($_SESSION['usuario_id'])) {
        responder(['success' => false, 'error' => 'Sesión no iniciada'], 401);
    }
}

// Exige que el usuario tenga uno de los roles permitidos; si no, responde 403
// Ejemplo: requerirRol(['admin', 'usuario'])
function requerirRol(array $roles) {
    requerirLogin();
    if (!in_array($_SESSION['rol'] ?? '', $roles, true)) {
        responder(['success' => false, 'error' => 'No tienes permiso para hacer esto'], 403);
    }
}

// Exige que el usuario sea administrador
function requerirAdmin() {
    requerirRol(['admin']);
}

// Lee el cuerpo JSON que manda fetch(). Solo acepta POST con Content-Type JSON
// (un formulario de otro sitio no puede mandar JSON, así se evitan ataques CSRF).
function leerJson() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST'
        || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        responder(['success' => false, 'error' => 'Petición no válida'], 400);
    }
    $datos = json_decode(file_get_contents('php://input'), true);
    return is_array($datos) ? $datos : [];
}

// Limpia una placa: sin espacios sobrantes y en mayúsculas
function limpiarPlaca($placa) {
    return mb_strtoupper(trim((string) $placa), 'UTF-8');
}

// ¿La placa tiene un formato válido? (3 a 12 caracteres: letras, números, guion o espacio)
function placaValida($placa) {
    return (bool) preg_match('/^[A-Z0-9 -]{3,12}$/', $placa);
}

// ¿El tipo de vehículo es uno de los permitidos?
function tipoValido($tipo) {
    return in_array($tipo, ['AUTO', 'MOTO', 'TRUCK'], true);
}

// Hora actual en milisegundos (igual que Date.now() en JavaScript)
function ahoraMs() {
    return (int) round(microtime(true) * 1000);
}

// Convierte una fila de la tabla vehiculos al formato que usa JavaScript
function filaATicket($r) {
    return [
        'folio'         => $r['folio'],
        'plate'         => $r['placa'],
        'type'          => $r['tipo'],
        'entryTime'     => (int) $r['hora_entrada'],
        'exitTime'      => $r['hora_salida'] !== null ? (int) $r['hora_salida'] : null,
        'status'        => $r['estado'],
        'monto'         => (float) $r['monto'],
        'hash'          => $r['hash'],
        'clienteId'     => isset($r['cliente_id']) ? (int) $r['cliente_id'] : null,
        'clienteCodigo' => $r['cliente_codigo'] ?? null,
        'clienteNombre' => $r['cliente_nombre'] ?? null,
    ];
}

// Convierte una fila de la tabla clientes al formato que usa JavaScript
function filaACliente($r) {
    return [
        'id'        => (int) $r['id'],
        'codigo'    => $r['codigo'],
        'nombre'    => $r['nombre'],
        'rfc'       => $r['rfc'],
        'placa'     => $r['placa'],
        'tipo'      => $r['tipo'],
        'hash'      => $r['hash'],
        'fechaAlta' => (int) $r['fecha_alta'],
        'dentro'    => isset($r['dentro']) ? ((int) $r['dentro'] > 0) : false,
    ];
}

// Crea un ticket nuevo (INSERT en `vehiculos`) y lo devuelve en formato JavaScript.
// Lo usan "Registrar Entrada" y la entrada con el QR de un cliente frecuente.
function crearTicket($conexion, $placa, $tipo, $clienteId = null) {
    $entrada = ahoraMs();

    $conexion->beginTransaction();

    // 1) Inserta con un folio temporal para que MySQL asigne el id
    $stmt = $conexion->prepare(
        "INSERT INTO vehiculos (folio, placa, tipo, hora_entrada, hash, cliente_id) VALUES (?, ?, ?, ?, '', ?)"
    );
    $stmt->execute([uniqid('TMP'), $placa, $tipo, $entrada, $clienteId]);

    // 2) Con el id se arma el folio definitivo (id 1 -> TKT-1001) y la firma
    $id    = (int) $conexion->lastInsertId();
    $folio = 'TKT-' . (1000 + $id);
    $hash  = generarHash($folio, $placa, $tipo, $entrada);

    // 3) Actualiza el registro con el folio y la firma reales
    $stmt = $conexion->prepare("UPDATE vehiculos SET folio = ?, hash = ? WHERE id = ?");
    $stmt->execute([$folio, $hash, $id]);

    $conexion->commit();

    return [
        'folio' => $folio, 'plate' => $placa, 'type' => $tipo,
        'entryTime' => $entrada, 'exitTime' => null,
        'status' => 'ACTIVO', 'monto' => 0.0, 'hash' => $hash,
        'clienteId' => $clienteId, 'clienteCodigo' => null, 'clienteNombre' => null,
    ];
}
