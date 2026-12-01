<?php
// Cierra la sesión y regresa al login.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION = [];
session_destroy();
header('Location: login.php?mensaje=salio');
exit;
