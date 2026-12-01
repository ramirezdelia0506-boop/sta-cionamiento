<?php
// Pantalla de inicio de sesión.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}
// Mensaje de error según el parámetro ?error= de la URL
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - Sistema de Estacionamiento</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { brand: { 50: '#f0f7ff', 500: '#9d1b4d', 600: '#87264b', 700: '#4a051f' } } } } };
    </script>
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</head>
<body class="h-full flex flex-col text-slate-800">

    <!-- Barra superior -->
    <header class="bg-[#4a051f] text-white shadow-md"> 
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center space-x-3">
            <div class="bg-brand-500 p-2 rounded-lg"><span class="w-6 h-6 flex items-center justify-center text-xl font-black leading-none">S</span></div>
            <div>
                <h1 class="font-bold text-lg leading-tight">STA-<span class="text-brand-500">CIONAMIENTO</span></h1>
                <p class="text-xs text-slate-400">Control de Estacionamiento</p>
            </div>
        </div>
    </header>

    <!-- Zona central con la tarjeta de login -->
    <main class="flex-1 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-sm p-8 rounded-2xl border border-slate-200 shadow-sm">

            <!-- Encabezado de la tarjeta -->
            <div class="text-center mb-6">
                <div class="w-12 h-12 bg-brand-50 text-brand-600 rounded-full flex items-center justify-center mx-auto mb-2">
                    <i data-lucide="lock" class="w-6 h-6"></i>
                </div>
                <h2 class="text-lg font-bold text-slate-800">Iniciar sesión</h2>
                <p class="text-xs text-slate-500">Ingresa con tu usuario y contraseña</p>
            </div>

            <!-- Mensaje de error (solo aparece si el login falló) -->
            <?php if ($error !== ''): ?>
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                    <?php
                        if ($error === 'vacio') echo 'Escribe tu usuario y contraseña.';
                        else echo 'Usuario o contraseña incorrectos.';
                    ?>
                </div>
            <?php endif; ?>

            <!-- Mensaje al cerrar sesión -->
            <?php if (($_GET['mensaje'] ?? '') === 'salio'): ?>
                <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-700">
                    Sesión cerrada correctamente.
                </div>
            <?php endif; ?>

            <!-- Formulario: envía usuario y contraseña a login_proceso.php -->
            <form method="POST" action="login_proceso.php" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Usuario</label>
                    <input type="text" name="usuario" required autofocus autocomplete="username"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Contraseña</label>
                    <div class="relative">
                        <input type="password" name="contrasena" id="contrasena" required autocomplete="current-password"
                               class="w-full p-2.5 pr-16 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <!-- Botón para mostrar/ocultar la contraseña -->
                        <button type="button" onclick="verContrasena(this)"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-xs font-semibold text-brand-600 hover:text-brand-700">Ver</button>
                    </div>
                </div>
                <button type="submit"
                        class="w-full bg-brand-600 hover:bg-brand-700 text-white py-2.5 rounded-lg text-sm font-semibold shadow transition">
                    Ingresar
                </button>
            </form>
        </div>
    </main>

    <script>
        lucide.createIcons();

        // Alterna entre mostrar y ocultar la contraseña
        function verContrasena(boton) {
            const campo = document.getElementById('contrasena');
            const oculto = campo.type === 'password';
            campo.type = oculto ? 'text' : 'password';
            boton.textContent = oculto ? 'Ocultar' : 'Ver';
        }
    </script>
</body>
</html>
