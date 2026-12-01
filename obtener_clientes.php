<?php
// Devuelve todos los clientes frecuentes (para la lista del módulo de clientes).
require_once __DIR__ . '/api_helpers.php';

requerirRol(['admin', 'usuario']);

// Trae los clientes y cuántas visitas ACTIVAS tiene cada uno (para saber si está dentro)
$filas = $conexion->query(
    "SELECT c.*,
            (SELECT COUNT(*) FROM vehiculos v WHERE v.cliente_id = c.id AND v.estado = 'ACTIVO') AS dentro
     FROM clientes c
     ORDER BY c.id DESC"
)->fetchAll();

responder(['success' => true, 'clientes' => array_map('filaACliente', $filas)]);
