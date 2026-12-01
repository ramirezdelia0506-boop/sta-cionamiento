<?php
// Devuelve todos los vehículos guardados en la base de datos (para llenar la tabla).
require_once __DIR__ . '/api_helpers.php';

requerirRol(['admin', 'usuario']);           // Administrador y usuario ven los tickets

// Trae todos los registros (con los datos del cliente frecuente, si lo tienen), del más nuevo al más antiguo
$filas = $conexion->query(
    "SELECT v.*, c.codigo AS cliente_codigo, c.nombre AS cliente_nombre
     FROM vehiculos v
     LEFT JOIN clientes c ON c.id = v.cliente_id
     ORDER BY v.id DESC"
)->fetchAll();

// Convierte cada fila al formato de JavaScript y responde
responder(['success' => true, 'tickets' => array_map('filaATicket', $filas)]);
