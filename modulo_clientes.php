<?php
// =====================================================================
//  modulo_clientes.php  -  MÓDULO DE CLIENTES FRECUENTES
//  No se abre solo: lo incluye index.php.
//    - Administrador: lo ve en la pestaña "Clientes Frecuentes" (alta, lista y QR).
//    - Usuario:       es su única pantalla (Control de Vehículos, Clientes Frecuentes y Entradas/Salidas).
//  La variable $esAdmin viene de index.php.
// =====================================================================
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- ================= COLUMNA IZQUIERDA ================= -->
    <div class="lg:col-span-1 space-y-6">

        <!-- ---------- Formulario de ALTA de cliente frecuente ---------- -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-bold text-slate-800 mb-1 flex items-center space-x-2">
                <i data-lucide="user-plus" class="w-5 h-5 text-brand-600"></i>
                <span>Alta de Cliente Frecuente</span>
            </h2>
            <p class="text-xs text-slate-500 mb-4">Al guardar se genera su código de ticket (CLI-1001, ...) y su QR de entrada y salida.</p>

            <!-- Al enviar se guarda en la base de datos (handleClienteSubmit en app.js) -->
            <form id="clienteForm" onsubmit="handleClienteSubmit(event)" class="space-y-4" autocomplete="off">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nombre completo</label>
                    <input type="text" id="clienteNombre" required minlength="3" maxlength="100" placeholder="Ej. Juan Pérez López"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">RFC (12 o 13 caracteres)</label>
                    <!-- RFC: 3-4 letras + 6 números + 3 caracteres -->
                    <input type="text" id="clienteRfc" required minlength="12" maxlength="13" pattern="[A-Za-zÑñ&amp;]{3,4}[0-9]{6}[A-Za-z0-9]{3}"
                           title="3 o 4 letras, 6 números y 3 caracteres. Ej: GOMA800101AB1" placeholder="Ej. GOMA800101AB1"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm uppercase font-mono focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Placa</label>
                        <!-- Placa: de 3 a 12 caracteres, letras, números, guion o espacio -->
                        <input type="text" id="clientePlaca" required minlength="3" maxlength="12" pattern="[A-Za-z0-9 \-]{3,12}"
                               title="3 a 12 caracteres: letras, números, guion o espacio" placeholder="Ej. ABC-1234"
                               class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm uppercase font-mono focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tipo de vehículo</label>
                        <select id="clienteTipo" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                            <option value="AUTO">Automóvil</option>
                            <option value="MOTO">Motocicleta</option>
                            <option value="TRUCK">Camioneta</option>
                        </select>
                    </div>
                </div>
                <!-- Aquí aparece el aviso de "guardado" o el error -->
                <div id="clienteMensaje" class="hidden p-3 rounded-lg text-xs border"></div>
                <button type="submit" id="btnGuardarCliente"
                        class="w-full bg-brand-600 hover:bg-brand-700 text-white py-2.5 rounded-lg text-sm font-semibold shadow transition flex items-center justify-center space-x-2">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Dar de alta cliente</span>
                </button>
            </form>
        </div>
    </div>

    <!-- ================= COLUMNA DERECHA ================= -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

            <!-- Barra: buscador y (solo administrador) botón de PDF -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 border-b border-slate-100">
                <div class="relative flex-1 max-w-xs">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-3 text-slate-400"></i>
                    <!-- Cada letra escrita vuelve a dibujar la lista -->
                    <input type="text" id="clientesSearch" oninput="renderClientesTable()" placeholder="Buscar por código, nombre, RFC o placa..."
                           class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <?php if ($esAdmin): ?>
                <!-- PDF con TODOS los clientes frecuentes (lo genera reporte_clientes_pdf.php) -->
                <a href="reporte_clientes_pdf.php" target="_blank" class="bg-[#320b1a] hover:bg-[#240611] text-white px-4 py-2 rounded-lg text-sm font-semibold flex items-center justify-center space-x-2 shadow transition">
                    <i data-lucide="file-down" class="w-4 h-4"></i>
                    <span>PDF Clientes</span>
                </a>
                <?php endif; ?>
            </div>

            <!-- Tabla de clientes frecuentes -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="p-4">Código</th>
                            <th class="p-4">Nombre</th>
                            <th class="p-4">RFC</th>
                            <th class="p-4">Placa</th>
                            <th class="p-4">Tipo</th>
                            <th class="p-4">Alta (día y hora)</th>
                            <th class="p-4">Estado</th>
                            <th class="p-4 text-right">QR</th>
                        </tr>
                    </thead>
                    <!-- Las filas las crea JavaScript (renderClientesTable) con datos de la base de datos -->
                    <tbody id="clientesTableBody" class="divide-y divide-slate-100 text-sm text-slate-700"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
