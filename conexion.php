<?php

$servidor   = "localhost";            
$usuario    = "root";                 
$password   = "";                     
$base_datos = "estacionamiento_db";   

// Clave secreta que se mezcla al generar la firma (hash) de cada ticket.
// Debe ser IGUAL a SECURITY_SALT en js/app.js, si no el validador dirá "falsificado".
const SECURITY_SALT = 'PARK_CONTROL_SECRET_2026_KEY';

// Hora de México para que las fechas del PDF salgan en tu zona horaria
date_default_timezone_set('America/Mexico_City');

try {
    // Crea la conexión; charset=utf8mb4 para acentos y ñ
    $conexion = new PDO("mysql:host=$servidor;dbname=$base_datos;charset=utf8mb4", $usuario, $password);
    // Si una consulta falla, PDO lanza una excepción en vez de fallar en silencio
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Los resultados llegan como arreglo asociativo (['placa' => 'ABC-123'])
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Si no se puede conectar, se detiene todo y se muestra el motivo
    http_response_code(500);
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

// Calcula la firma SHA-256 del ticket. Es la misma fórmula que generateTicketHash() en app.js
function generarHash($folio, $placa, $tipo, $entrada) {
    // Une los datos con "|" y la clave secreta, calcula SHA-256 y se queda con 32 caracteres
    return substr(hash('sha256', "$folio|$placa|$tipo|$entrada|" . SECURITY_SALT), 0, 32);
}
