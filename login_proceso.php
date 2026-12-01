<?php
// Recibe el formulario de login.php, verifica los datos y abre la sesión.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

// Solo se acepta el envío del formulario (POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$usuario    = trim($_POST['usuario'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';

// Si falta alguno, regresa al login con aviso
if ($usuario === '' || $contrasena === '') {
    header('Location: login.php?error=vacio');
    exit;
}

// Busca al usuario en la base de datos
$stmt = $conexion->prepare("SELECT id, usuario, contrasena, rol FROM usuarios WHERE usuario = ? LIMIT 1");
$stmt->execute([$usuario]);
$fila = $stmt->fetch();

// password_verify compara la contraseña escrita contra el cifrado guardado
if ($fila && password_verify($contrasena, $fila['contrasena'])) {
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $fila['id'];
    $_SESSION['username']   = $fila['usuario'];
    // Roles: 'admin' o 'usuario'. Las cuentas viejas (cliente / recepcion) entran como 'usuario'
    // y si el rol quedó vacío por una base sin actualizar, también se trata como 'usuario'
    $_SESSION['rol']        = ($fila['rol'] === 'admin') ? 'admin' : 'usuario';
    header('Location: index.php');
    exit;
}

header('Location: login.php?error=1');
exit;
