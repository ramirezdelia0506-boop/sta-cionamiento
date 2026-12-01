<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
$username = $_SESSION['username'];
$rol      = $_SESSION['rol'];
$esAdmin  = ($rol === 'admin');
$esUsuario = ($rol === 'usuario');
?>
<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Estacionamiento</title>

    <!-- ===== LIBRERÍAS EXTERNAS (se descargan de internet) ===== -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Personaliza Tailwind: agrega la paleta de colores "brand" (azul de la marca)
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: { colors: { brand: {
                50: '#f0f7ff', 100: '#e0effe', 500: '#88113e',
                600: '#87264b', 700: '#4a051f', 900: '#0c4a6e'
            } } } }  
        }
    </script>
    <script src="https://unpkg.com/lucide@0.469.0"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.1.1/crypto-js.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .print-only { display: none; }
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
        }
    </style>
</head>
<body class="h-full flex flex-col text-slate-800">

    <!-- ============ BARRA SUPERIOR ============ -->
    <header class="bg-[#4a051f] text-white shadow-md sticky top-0 z-40 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">

            <!-- Logo y nombre del sistema -->
            <div class="flex items-center space-x-3">
                <div class="bg-brand-500 p-2 rounded-lg text-white">
                    <span class="w-6 h-6 flex items-center justify-center text-xl font-black leading-none">S</span>
                </div>
                <div>
                    <h1 class="font-bold text-lg leading-tight">STA-<span class="text-brand-500">CIONAMIENTO</span></h1>
                    <p class="text-xs text-slate-400">Control de Estacionamiento</p>
                </div>
            </div> 

            <!-- Selector de vista, usuario y botón de salir -->
            <div class="flex items-center space-x-3">

                <?php if ($esAdmin): ?>
                <div class="flex items-center bg-[#320b1a] p-1 rounded-xl border border-[#240611]">
                    <!-- Botón: vista de administrador (llama a setRole en app.js) -->
                    <button id="btnRoleAdmin" onclick="setRole('admin')" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center space-x-1.5 bg-brand-600 text-white shadow">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                        <span>Administrador</span>
                    </button>
                    <!-- Botón: portal de pago (validar y cobrar tickets) -->
                    <button id="btnRoleUser" onclick="setRole('user')" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white transition-all flex items-center space-x-1.5">
                        <i data-lucide="user" class="w-3.5 h-3.5"></i>
                        <span>Portal de pago</span>
                    </button>
                </div>
                <?php endif; ?>

                <!-- Nombre de quien inició sesión y su rol -->
                <span class="hidden sm:flex items-center text-xs text-slate-300">
                    <i data-lucide="circle-user" class="w-4 h-4 mr-1.5"></i>
                    <strong><?= htmlspecialchars($username) ?></strong>
                    <span class="ml-2 px-2 py-0.5 rounded bg-[#240611] uppercase text-[10px]"><?= htmlspecialchars($rol) ?></span>
                </span>

                <!-- Botón para cerrar sesión (va a logout.php) -->
                <a href="logout.php" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#240611] border border-[#240611] hover:bg-[#320b1a] flex items-center space-x-1.5">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    <span>Salir</span>
                </a>
            </div>
        </div>
    </header>

    <!-- ============ CONTENEDOR PRINCIPAL ============ -->
    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col space-y-6">

        <!-- ================================================= -->
        <!--  VISTA DE ADMINISTRADOR Y USUARIO (el usuario solo ve 2 pestañas) -->
        <!-- ================================================= -->
        <?php if ($esAdmin || $esUsuario): ?>
        <div id="adminView" class="space-y-6">

            <!-- Pestañas del administrador (cada botón llama a switchAdminTab) -->
            <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2 no-print">
                <!-- Pestaña 1: control de vehículos (activa al inicio) -->
                <button onclick="switchAdminTab('crud')" id="tab-crud" class="tab-btn active-tab px-4 py-2 rounded-lg font-medium text-sm flex items-center space-x-2 bg-brand-50 text-brand-700 border border-brand-200 shadow-sm">
                    <i data-lucide="car" class="w-4 h-4"></i>
                    <span>Control de Vehículos</span>
                </button>
                <?php if ($esAdmin): ?>
                <!-- Pestaña 2: validar tickets -->
                <button onclick="switchAdminTab('validator')" id="tab-validator" class="tab-btn px-4 py-2 rounded-lg font-medium text-sm flex items-center space-x-2 text-slate-600 hover:bg-slate-100 transition">
                    <i data-lucide="qr-code" class="w-4 h-4"></i>
                    <span>Validar Ticket</span>
                </button>
                <!-- Pestaña 3: estadísticas -->
                <button onclick="switchAdminTab('dashboard')" id="tab-dashboard" class="tab-btn px-4 py-2 rounded-lg font-medium text-sm flex items-center space-x-2 text-slate-600 hover:bg-slate-100 transition">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    <span>Estadísticas</span>
                </button>
                <!-- Pestaña 4: tarifas y descuentos -->
                <button onclick="switchAdminTab('rates')" id="tab-rates" class="tab-btn px-4 py-2 rounded-lg font-medium text-sm flex items-center space-x-2 text-slate-600 hover:bg-slate-100 transition">
                    <i data-lucide="badge-percent" class="w-4 h-4"></i>
                    <span>Tarifas y Descuentos</span>
                </button>
                <?php endif; ?>
                <!-- Pestaña 5: clientes frecuentes (alta y QR) · Pestaña 6: entradas / salidas -->
                <button onclick="switchAdminTab('clientes')" id="tab-clientes" class="tab-btn px-4 py-2 rounded-lg font-medium text-sm flex items-center space-x-2 text-slate-600 hover:bg-slate-100 transition">
                    <i data-lucide="users" class="w-4 h-4"></i>
                    <span>Clientes Frecuentes</span>
                </button>
                <button onclick="switchAdminTab('movimientos')" id="tab-movimientos" class="tab-btn px-4 py-2 rounded-lg font-medium text-sm flex items-center space-x-2 text-slate-600 hover:bg-slate-100 transition">
                    <i data-lucide="scan-line" class="w-4 h-4"></i>
                    <span>Entradas / Salidas</span>
                </button>
            </div>

            <!-- ---------- PESTAÑA 1: CONTROL DE VEHÍCULOS ---------- -->
            <div id="admin-crud" class="space-y-6">

                <!-- Barra de acciones: buscador, filtro y botones -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <div class="flex flex-1 items-center space-x-3">
                        <div class="relative flex-1 max-w-xs">
                            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-3 text-slate-400"></i>
                            <!-- Buscador: cada letra que se escribe vuelve a dibujar la tabla -->
                            <input type="text" id="searchInput" oninput="renderTicketsTable()" placeholder="Buscar por Folio, Placa o Tipo..." class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <!-- Filtro por estado: al cambiarlo se vuelve a dibujar la tabla -->
                        <select id="filterStatus" onchange="renderTicketsTable()" class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="all">Todos los Estados</option>
                            <option value="ACTIVO">Activos en Estacionamiento</option>
                            <option value="FINALIZADO">Finalizados / Pagados</option>
                        </select>
                    </div>
                    <div class="flex items-center space-x-2">
                        <!-- Botón: abre la ventana para registrar un vehículo -->
                        <button onclick="openNewTicketModal()" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-semibold flex items-center space-x-2 shadow transition">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i>
                            <span>Registrar Entrada</span>
                        </button>
                        <!-- Botón: PDF con TODOS los registros de la base de datos (lo genera reporte_pdf.php) -->
                        <a href="reporte_pdf.php" target="_blank" class="bg-[#320b1a] hover:bg-[#320b1a] text-white px-4 py-2 rounded-lg text-sm font-semibold flex items-center space-x-2 shadow transition">
                            <i data-lucide="file-down" class="w-4 h-4"></i>
                            <span>PDF</span>
                        </a>
                    </div>
                </div>

                <!-- Tabla de tickets -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                    <th class="p-4">Folio Ticket</th>
                                    <th class="p-4">Placa</th>
                                    <th class="p-4">Tipo</th>
                                    <th class="p-4">Entrada (día y hora)</th>
                                    <th class="p-4">Salida (día y hora)</th>
                                    <th class="p-4">Tiempo</th>
                                    <th class="p-4">Monto ($)</th>
                                    <th class="p-4">Estado</th>
                                    <th class="p-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <!-- Las filas las crea JavaScript (renderTicketsTable) con datos de la base de datos -->
                            <tbody id="ticketsTableBody" class="divide-y divide-slate-100 text-sm text-slate-700"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <?php if ($esAdmin): ?>
            <!-- ---------- PESTAÑA 2: VALIDADOR DE TICKETS ---------- -->
            <div id="admin-validator" class="hidden space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- Columna izquierda: escáner con cámara -->
                    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col items-center">
                        <h2 class="text-base font-bold text-slate-800 mb-2 flex items-center space-x-2">
                            <i data-lucide="camera" class="w-5 h-5 text-brand-600"></i>
                            <span>Escáner QR de Seguridad</span>
                        </h2>
                        <p class="text-xs text-slate-500 mb-4 text-center">Escanee el código QR del ticket impreso o digital para autenticar la firma criptográfica SHA-256.</p>
                        <!-- Recuadro donde aparece la cámara -->
                        <div class="w-full max-w-sm aspect-square bg-slate-100 rounded-xl overflow-hidden border-2 border-dashed border-slate-300 relative flex items-center justify-center" id="qrReaderWrapper">
                            <div id="reader" class="w-full"></div>
                        </div>
                        <div class="mt-4 flex space-x-2 w-full max-w-sm">
                            <!-- Botón: enciende la cámara -->
                            <button onclick="startScanner()" class="flex-1 bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1 shadow">
                                <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                <span>Iniciar Cámara</span>
                            </button>
                            <!-- Botón: apaga la cámara -->
                            <button onclick="stopScanner()" class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1">
                                <i data-lucide="square" class="w-3.5 h-3.5"></i>
                                <span>Detener</span>
                            </button>
                        </div>
                    </div>

                    <!-- Columna derecha: validación manual -->
                    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-800 mb-2 flex items-center space-x-2">
                                <i data-lucide="binary" class="w-5 h-5 text-brand-600"></i>
                                <span>Validación Manual por Cadena/XML</span>
                            </h2>
                            <p class="text-xs text-slate-500 mb-4">Pegue la cadena codificada del ticket para verificar su autenticidad contra el hash interno.</p>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Cadena del Ticket / HASH de seguridad</label>
                                    <!-- Caja de texto donde se pega la cadena del QR -->
                                    <textarea id="manualStringInput" rows="4" placeholder="Pegue aquí el texto del QR (Ticket: ... Placa: ... Firma: ...)" class="w-full text-xs font-mono p-3 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                                </div>
                                <!-- Botón: verifica la cadena escrita -->
                                <button onclick="validateManualString()" class="w-full bg-slate-800 hover:bg-slate-900 text-white py-2.5 rounded-lg text-sm font-semibold flex items-center justify-center space-x-2 shadow transition">
                                    <i data-lucide="shield-alert" class="w-4 h-4"></i>
                                    <span>Verificar Autenticidad</span>
                                </button>
                            </div>
                        </div>
                        <!-- Aquí JavaScript muestra "AUTÉNTICO" o "FALSIFICADO" -->
                        <div id="validationResult" class="mt-6 p-4 rounded-xl border hidden transition-all"></div>
                    </div>
                </div>
            </div>

            <!-- ---------- PESTAÑA 3: ESTADÍSTICAS ---------- -->
            <div id="admin-dashboard" class="hidden space-y-6">

                <!-- Cuatro tarjetas con totales -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Tarjeta: dinero total -->
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center space-x-4">
                        <div class="p-3 bg-brand-50 text-brand-600 rounded-xl"><i data-lucide="dollar-sign" class="w-6 h-6"></i></div>
                        <div>
                            <p class="text-xs font-medium text-slate-400">Total</p>
                            <h3 id="dashTotalIncome" class="text-xl font-bold text-slate-800">$0.00</h3>
                        </div>
                    </div>
                    <!-- Tarjeta: cantidad de vehículos -->
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center space-x-4">
                        <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl"><i data-lucide="car" class="w-6 h-6"></i></div>
                        <div>
                            <p class="text-xs font-medium text-slate-400">Total Vehículos</p>
                            <h3 id="dashTotalVehicles" class="text-xl font-bold text-slate-800">0</h3>
                        </div>
                    </div>
                    <!-- Tarjeta: tiempo promedio -->
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center space-x-4">
                        <div class="p-3 bg-amber-50 text-amber-600 rounded-xl"><i data-lucide="clock" class="w-6 h-6"></i></div>
                        <div>
                            <p class="text-xs font-medium text-slate-400">Permanencia Promedio</p>
                            <h3 id="dashAvgTime" class="text-xl font-bold text-slate-800">0 hrs</h3>
                        </div>
                    </div>
                    <!-- Tarjeta: vehículos dentro ahora -->
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center space-x-4">
                        <div class="p-3 bg-purple-50 text-purple-600 rounded-xl"><i data-lucide="parking-square" class="w-6 h-6"></i></div>
                        <div>
                            <p class="text-xs font-medium text-slate-400">Ocupación Actual</p>
                            <h3 id="dashActiveCount" class="text-xl font-bold text-slate-800">0 Vehículos</h3>
                        </div>
                    </div>
                </div>

                <!-- Barra con el botón de reporte PDF de las gráficas -->
                <div class="flex justify-between items-center bg-white p-4 rounded-xl border border-slate-200 shadow-sm no-print">
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Informe General de Operaciones</h3>
                        <p class="text-xs text-slate-500">Exporte los gráficos y métricas del sistema a formato PDF para auditoría.</p>
                    </div>
                    <button onclick="exportDashboardPDF()" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-semibold flex items-center space-x-2 shadow">
                        <i data-lucide="printer" class="w-4 h-4"></i>
                        <span>Generar Reporte PDF</span>
                    </button>
                </div>

                <!-- Zona con las dos gráficas (esta zona es la que se convierte a PDF) -->
                <div id="dashboardPrintArea" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                        <h4 class="text-sm font-bold text-slate-700 mb-4 flex items-center space-x-2">
                            <i data-lucide="pie-chart" class="w-4 h-4 text-brand-600"></i>
                            <span>Distribución por Tipo de Vehículo</span>
                        </h4>
                        <div class="relative h-64"><canvas id="typeChart"></canvas></div>
                    </div>
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                        <h4 class="text-sm font-bold text-slate-700 mb-4 flex items-center space-x-2">
                            <i data-lucide="trending-up" class="w-4 h-4 text-brand-600"></i>
                            <span>Ingresos y Flujo Vehicular</span>
                        </h4>
                        <div class="relative h-64"><canvas id="incomeChart"></canvas></div>
                    </div>
                </div>
            </div>

            <!-- ---------- PESTAÑA 4: TARIFAS Y DESCUENTOS ---------- -->
            <div id="admin-rates" class="hidden space-y-6">
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm max-w-3xl">
                    <h2 class="text-base font-bold text-slate-800 mb-4 flex items-center space-x-2">
                        <i data-lucide="sliders" class="w-5 h-5 text-brand-600"></i>
                        <span>Configuración de Tarifas y Rangos de Descuento</span>
                    </h2>
                    <!-- Al enviar el formulario se ejecuta saveRateSettings -->
                    <form id="ratesForm" onsubmit="saveRateSettings(event)" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Tarifa Base Auto ($/hr)</label>
                                <input type="number" id="rateCar" step="0.5" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm" required>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Tarifa Base Moto ($/hr)</label>
                                <input type="number" id="rateMoto" step="0.5" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm" required>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Tarifa Camioneta ($/hr)</label>
                                <input type="number" id="rateTruck" step="0.5" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm" required>
                            </div>
                        </div>
                        <hr class="my-4 border-slate-200">
                        <h3 class="text-sm font-bold text-slate-700 mb-2">Descuentos por Rango de Horas</h3>
                        <div class="space-y-3">
                            <!-- Rango 0 a 2 horas: informativo, sin descuento -->
                            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg border border-slate-200 text-sm">
                                <span class="font-medium text-slate-700">Rango 0 a 2 Horas:</span>
                                <span class="text-slate-500">Tarifa Normal (0% desc.)</span>
                            </div>
                            <!-- Rango 3 a 5 horas -->
                            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg border border-slate-200 text-sm">
                                <span class="font-medium text-slate-700">Rango 3 a 5 Horas:</span>
                                <div class="flex items-center space-x-2">
                                    <input type="number" id="discRange1" min="0" max="100" value="10" class="w-20 p-1.5 bg-white border border-slate-300 rounded text-center text-sm">
                                    <span class="text-slate-600">% Descuento</span>
                                </div>
                            </div>
                            <!-- Más de 5 horas -->
                            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg border border-slate-200 text-sm">
                                <span class="font-medium text-slate-700">Más de 5 Horas (Larga Estancia):</span>
                                <div class="flex items-center space-x-2">
                                    <input type="number" id="discRange2" min="0" max="100" value="20" class="w-20 p-1.5 bg-white border border-slate-300 rounded text-center text-sm">
                                    <span class="text-slate-600">% Descuento</span>
                                </div>
                            </div>
                        </div>
                        <div class="pt-4 flex justify-end">
                            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-lg text-sm font-semibold shadow">Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php endif; ?>

            <!-- ---------- PESTAÑA 5: CLIENTES FRECUENTES ---------- -->
            <div id="admin-clientes" class="hidden space-y-6">
                <?php include __DIR__ . '/modulo_clientes.php'; ?>
            </div>

            <!-- ---------- PESTAÑA 6: ENTRADAS / SALIDAS ---------- -->
            <div id="admin-movimientos" class="hidden space-y-6">
                <?php include __DIR__ . '/modulo_movimientos.php'; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ================================================= -->
        <!--  VISTA DE CLIENTE / PORTAL DE PAGO                -->
        <!-- ================================================= -->
        <!-- Queda oculta hasta que el admin pulse "Portal de pago" -->
        <?php if ($esAdmin): ?>
        <div id="userView" class="hidden space-y-6">
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm max-w-xl mx-auto space-y-6">
                <div class="text-center">
                    <div class="w-12 h-12 bg-brand-50 text-brand-600 rounded-full flex items-center justify-center mx-auto mb-2">
                        <i data-lucide="qr-code" class="w-6 h-6"></i>
                    </div>
                    <h2 class="text-lg font-bold text-slate-800">Portal de Pago para Clientes</h2>
                    <p class="text-xs text-slate-500">Escanee el código QR de su ticket de estacionamiento para procesar su pago en línea.</p>
                </div>

                <div class="space-y-4">
                    <!-- Escáner del cliente -->
                    <div id="userScannerArea" class="bg-slate-50 p-4 rounded-xl border border-slate-200 text-center">
                        <div id="userReader" class="w-full max-w-xs mx-auto mb-3"></div>
                        <button onclick="startUserScanner()" class="w-full bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1">
                            <i data-lucide="camera" class="w-4 h-4"></i>
                            <span>Escanear QR de Ticket</span>
                        </button>
                    </div>

                    <!-- Separador "O INGRESE SU FOLIO" -->
                    <div class="relative flex py-1 items-center">
                        <div class="flex-grow border-t border-slate-200"></div>
                        <span class="flex-shrink mx-4 text-xs font-semibold text-slate-400">O INGRESE SU FOLIO</span>
                        <div class="flex-grow border-t border-slate-200"></div>
                    </div>

                    <!-- Búsqueda manual por folio -->
                    <div class="flex space-x-2">
                        <input type="text" id="userFolioInput" placeholder="Ej: TKT-1001" class="flex-1 p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 uppercase">
                        <button onclick="lookupUserTicket()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2.5 rounded-lg text-sm font-semibold">Buscar</button>
                    </div>
                </div>

                <!-- Resumen del ticket encontrado (oculto hasta que se busca uno) -->
                <div id="userTicketPaymentBox" class="hidden border border-slate-200 rounded-xl p-4 bg-slate-50 space-y-4">
                    <div class="flex justify-between items-start border-b border-slate-200 pb-3">
                        <div>
                            <span class="text-xs font-bold text-brand-600 uppercase" id="uTicketFolio">TKT-0000</span>
                            <h3 class="font-bold text-slate-800 text-lg" id="uTicketPlate">AAA-000</h3>
                        </div>
                        <span id="uTicketStatus" class="text-xs font-bold text-amber-600">Pendiente</span>
                    </div>
                    <div class="space-y-1.5 text-xs text-slate-600">
                        <div class="flex justify-between"><span>Tipo de Vehículo:</span><span class="font-semibold text-slate-800" id="uTicketType">Auto</span></div>
                        <div class="flex justify-between"><span>Entrada:</span><span class="font-semibold text-slate-800" id="uTicketIn">--</span></div>
                        <div class="flex justify-between"><span>Salida:</span><span class="font-semibold text-slate-800" id="uTicketOut">--</span></div>
                        <div class="flex justify-between"><span>Tiempo Transcurrido:</span><span class="font-semibold text-slate-800" id="uTicketDuration">0 hrs</span></div>
                        <div class="flex justify-between text-emerald-600"><span>Descuento Aplicado:</span><span class="font-semibold" id="uTicketDiscount">0%</span></div>
                        <div class="flex justify-between text-base font-bold text-slate-900 border-t border-slate-200 pt-2">
                            <span>Total a Pagar:</span><span class="text-brand-600" id="uTicketTotal">$0.00</span>
                        </div>
                    </div>
                    <!-- Botón de pago (llama a processUserPayment) -->
                    <button id="btnPayTicket" onclick="processUserPayment()" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-lg text-sm font-bold shadow flex items-center justify-center space-x-2">
                        <i data-lucide="credit-card" class="w-4 h-4"></i>
                        <span>Pagar Ticket Ahora</span>
                    </button>
                </div>
            </div>

            <!-- Historial de pagos -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm max-w-4xl mx-auto space-y-4">
                <h3 class="text-base font-bold text-slate-800 flex items-center space-x-2">
                    <i data-lucide="history" class="w-5 h-5 text-brand-600"></i>
                    <span>Historial de Compras y Pagos</span>
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                                <th class="p-3">Folio</th>
                                <th class="p-3">Placa</th>
                                <th class="p-3">Entrada (día y hora)</th>
                                <th class="p-3">Salida (día y hora)</th>
                                <th class="p-3">Monto Pagado</th>
                                <th class="p-3">Estado</th>
                                <th class="p-3 text-right">Comprobante</th>
                            </tr>
                        </thead>
                        <tbody id="userHistoryBody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ============ VENTANAS EMERGENTES (MODALES) ============ -->

    <!-- Modal: registrar un vehículo nuevo -->
    <div id="newTicketModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-100 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="font-bold text-slate-800 text-base">Registrar Nuevo Vehículo</h3>
                <button onclick="closeModal('newTicketModal')" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <!-- Al enviar se guarda en la base de datos (handleNewTicketSubmit) -->
            <form onsubmit="handleNewTicketSubmit(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Número de Placa</label>
                    <!-- Placa: de 3 a 12 caracteres, solo letras, números, guion o espacio -->
                    <input type="text" id="inputPlate" required minlength="3" maxlength="12" pattern="[A-Za-z0-9 \-]{3,12}" title="3 a 12 caracteres: letras, números, guion o espacio" placeholder="Ej. ABC-1234" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm uppercase font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tipo de Vehículo</label>
                    <select id="inputType" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                        <option value="AUTO">Automóvil</option>
                        <option value="MOTO">Motocicleta</option>
                        <option value="TRUCK">Camioneta</option>
                    </select>
                </div>
                <div class="pt-2 flex space-x-2">
                    <button type="button" onclick="closeModal('newTicketModal')" class="flex-1 py-2.5 border border-slate-200 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" id="btnGuardarTicket" class="flex-1 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-xs font-semibold shadow">Generar Ticket</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: detalle del ticket con QR, XML y PDF -->
    <div id="ticketDetailModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-xl border border-slate-100 space-y-4 my-8">
            <div class="flex justify-between items-center no-print">
                <h3 class="font-bold text-slate-800 text-base flex items-center space-x-2">
                    <i data-lucide="receipt" class="w-5 h-5 text-brand-600"></i>
                    <span>Detalle del Ticket y Validación</span>
                </h3>
                <button onclick="closeModal('ticketDetailModal')" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>

            <!-- Zona que se imprime / convierte a PDF -->
            <div id="printableTicketArea" class="bg-slate-50 p-6 rounded-xl border border-slate-200 space-y-4">
                <div class="text-center border-b border-slate-200 pb-4">
                    <h2 class="font-bold text-lg text-slate-900 uppercase tracking-widest">ESTACIONAMIENTO</h2>
                    <p class="text-xs text-slate-500">RFC: EST010325-SD0 • Tel: (287) 115-2900</p>
                    <div class="mt-2 text-xs font-mono bg-slate-200 py-1 rounded inline-block px-3" id="modalFolio">TKT-0000</div>
                </div>
                <!-- Datos del ticket (los llena openTicketDetailModal) -->
                <div class="grid grid-cols-2 gap-2 text-xs text-slate-600">
                    <div>Placa: <strong id="modalPlate" class="text-slate-900 font-mono text-sm">--</strong></div>
                    <div>Tipo: <strong id="modalType" class="text-slate-900">--</strong></div>
                    <div>Entrada: <span id="modalIn">--</span></div>
                    <div>Salida: <span id="modalOut">--</span></div>
                    <div>Estado: <span id="modalStatus" class="font-semibold">--</span></div>
                    <div>Total Cobrado: <strong id="modalTotal" class="text-slate-900 font-bold text-sm">$0.00</strong></div>
                    <!-- Solo aparece si el ticket es de un cliente frecuente -->
                    <div id="modalClienteRow" class="hidden col-span-2">Cliente frecuente: <strong id="modalCliente" class="text-slate-900"></strong></div>
                </div>
                <!-- Código QR y su hash -->
                <div class="flex flex-col items-center justify-center pt-2">
                    <div id="modalQRCode" class="p-3 bg-white rounded-lg shadow-sm border border-slate-200"></div>
                    <p class="text-[10px] text-slate-400 mt-2 font-mono text-center break-all max-w-xs" id="modalHashDisplay"></p>
                </div>
            </div>

            <!-- Botones del modal -->
            <div class="flex flex-wrap gap-2 pt-2 no-print">
                <button onclick="downloadTicketXML()" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1">
                    <i data-lucide="code" class="w-3.5 h-3.5"></i><span>Descargar XML</span>
                </button>
                <button onclick="exportSinglePDF()" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i><span>PDF Ticket</span>
                </button>
                <button onclick="openSingleDashboardModal()" class="flex-1 bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1">
                    <i data-lucide="bar-chart" class="w-3.5 h-3.5"></i><span>Ver Métrica</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: comparativa del ticket contra el promedio -->
    <div id="singleDashModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-100 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="font-bold text-slate-800 text-base">Comparativa de Registro vs General</h3>
                <button onclick="closeModal('singleDashModal')" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="relative h-64"><canvas id="singleChart"></canvas></div>
        </div>
    </div>

    <!-- Modal: QR del cliente frecuente (para imprimir o descargar en PDF) -->
    <div id="clienteQrModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-100 space-y-4 my-8">
            <div class="flex justify-between items-center no-print">
                <h3 class="font-bold text-slate-800 text-base flex items-center space-x-2">
                    <i data-lucide="qr-code" class="w-5 h-5 text-brand-600"></i>
                    <span>QR del Cliente Frecuente</span>
                </h3>
                <button onclick="closeModal('clienteQrModal')" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>

            <!-- Zona que se convierte a PDF / se imprime -->
            <div id="printableClienteArea" class="bg-slate-50 p-6 rounded-xl border border-slate-200 space-y-4">
                <div class="text-center border-b border-slate-200 pb-3">
                    <h2 class="font-bold text-lg text-slate-900 uppercase tracking-widest">CLIENTE FRECUENTE</h2>
                    <div class="mt-2 text-sm font-mono bg-slate-200 py-1 rounded inline-block px-3" id="cqCodigo">CLI-0000</div>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs text-slate-600">
                    <div class="col-span-2">Nombre: <strong id="cqNombre" class="text-slate-900">--</strong></div>
                    <div>RFC: <strong id="cqRfc" class="text-slate-900 font-mono">--</strong></div>
                    <div>Placa: <strong id="cqPlaca" class="text-slate-900 font-mono">--</strong></div>
                    <div>Tipo: <strong id="cqTipo" class="text-slate-900">--</strong></div>
                    <div>Alta: <span id="cqAlta">--</span></div>
                </div>
                <div class="flex flex-col items-center justify-center pt-2">
                    <div id="cqQR" class="p-3 bg-white rounded-lg shadow-sm border border-slate-200"></div>
                    <p class="text-[10px] text-slate-400 mt-2 font-mono text-center break-all max-w-xs" id="cqHash"></p>
                    <p class="text-[10px] text-slate-500 mt-1 text-center">Presente este QR a la entrada y a la salida.</p>
                </div>
            </div>

            <div class="flex gap-2 pt-2 no-print">
                <button onclick="exportClientePDF()" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i><span>PDF / Imprimir QR</span>
                </button>
                <button onclick="closeModal('clienteQrModal')" class="flex-1 border border-slate-200 text-slate-600 hover:bg-slate-50 py-2 rounded-lg text-xs font-semibold">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- ============ DATOS DE LA SESIÓN PARA JAVASCRIPT ============ -->
    <script>
        // PHP escribe aquí quién es el usuario; app.js lo usa para saber qué vista mostrar
        const SESION = <?= json_encode(['usuario' => $username, 'rol' => $rol], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <!-- Lógica del sistema (todo el JavaScript está en js/app.js) -->
    <script src="js/app.js?v=<?= filemtime(__DIR__ . '/js/app.js') ?>"></script>
</body>
</html>
