<?php
// =====================================================================
//  modulo_movimientos.php  -  PESTAÑA "ENTRADAS / SALIDAS"
//  Lo incluye index.php (administrador y usuario).
//    - Izquierda: lector de QR: entrada/salida de clientes FRECUENTES y salida de tickets de NO frecuentes.
//    - Derecha:   entrada de clientes NO frecuentes (placa y tipo).
// =====================================================================
?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- ---------- Clientes frecuentes: entrada / salida con QR ---------- -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-bold text-slate-800 mb-1 flex items-center space-x-2">
                <i data-lucide="scan-line" class="w-5 h-5 text-brand-600"></i>
                <span>Escanear QR (entrada / salida)</span>
            </h2>
            <p class="text-xs text-slate-500 mb-4">Escanee un QR. <strong>Cliente frecuente:</strong> si está fuera se registra su entrada; si está dentro, su salida y el cobro. <strong>Ticket de cliente no frecuente:</strong> se registra su salida y el cobro.</p>

            <div id="clienteReader" class="w-full max-w-xs mx-auto mb-3"></div>
            <div class="flex space-x-2 mb-4">
                <button onclick="startClienteScanner()" class="flex-1 bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1 shadow">
                    <i data-lucide="camera" class="w-3.5 h-3.5"></i><span>Iniciar Cámara</span>
                </button>
                <button onclick="stopClienteScanner()" class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 py-2 rounded-lg text-xs font-semibold flex items-center justify-center space-x-1">
                    <i data-lucide="square" class="w-3.5 h-3.5"></i><span>Detener</span>
                </button>
            </div>

            <!-- Alternativa: escribir el código a mano -->
            <div class="flex space-x-2">
                <input type="text" id="clienteCodigoInput" placeholder="Número de ticket: TKT-1005"
                       class="flex-1 p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm uppercase font-mono focus:outline-none focus:ring-2 focus:ring-brand-500">
                <button onclick="registrarMovimientoManual()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2.5 rounded-lg text-sm font-semibold">Registrar</button>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Escriba el número del ticket (TKT-1005 o solo 1005) para registrar su salida. Para la entrada de un cliente frecuente use su QR o su código CLI-1001.</p>

            <!-- Aquí aparece el resultado: entrada o salida registrada -->
            <div id="movimientoResultado" class="hidden mt-4 p-4 rounded-xl border text-xs"></div>
        </div>

    <!-- ---------- Clientes no frecuentes: registrar entrada ---------- -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm self-start">
        <h2 class="text-base font-bold text-slate-800 mb-1 flex items-center space-x-2">
            <i data-lucide="log-in" class="w-5 h-5 text-brand-600"></i>
            <span>Entrada de cliente no frecuente</span>
        </h2>
        <p class="text-xs text-slate-500 mb-4">Registre la placa y el tipo de vehículo. Se genera su ticket con día y hora de entrada; la salida y el cobro se hacen en «Control de Vehículos».</p>

        <form id="entradaGeneralForm" onsubmit="handleEntradaGeneral(event)" class="space-y-4" autocomplete="off">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Placa</label>
                    <input type="text" id="movPlaca" required minlength="3" maxlength="12" pattern="[A-Za-z0-9 \-]{3,12}"
                           title="3 a 12 caracteres: letras, números, guion o espacio" placeholder="Ej. ABC-1234"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm uppercase font-mono focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tipo de vehículo</label>
                    <select id="movTipo" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                        <option value="AUTO">Automóvil</option>
                        <option value="MOTO">Motocicleta</option>
                        <option value="TRUCK">Camioneta</option>
                    </select>
                </div>
            </div>
            <button type="submit" id="btnMovEntrada"
                    class="w-full bg-brand-600 hover:bg-brand-700 text-white py-2.5 rounded-lg text-sm font-semibold shadow transition flex items-center justify-center space-x-2">
                <i data-lucide="log-in" class="w-4 h-4"></i>
                <span>Registrar entrada</span>
            </button>
        </form>

        <!-- Aquí aparece el ticket creado -->
        <div id="entradaGeneralResultado" class="hidden mt-4 p-4 rounded-xl border text-xs"></div>
    </div>
</div>
