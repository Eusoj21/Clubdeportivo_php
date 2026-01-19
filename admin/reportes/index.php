<?php
session_start();

include __DIR__ . '/../../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php");
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$activePage = 'reportes'; 
$pageTitle = 'Generar Reportes';

require_once 'reportes_datas.php';

if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
    include __DIR__ . '/../../config/conexion.php'; 
}

$miembros_lista = obtenerTodosLosMiembros($conn);


$plantillas_como_equipos_lista = obtenerPlantillasComoEquiposSimple($conn); 

if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}

include __DIR__ . '/../includes/header.php'; 
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <h1>Generación de Reportes</h1>
            <p>Selecciona el tipo de reporte que deseas generar y descarga la información en formato PDF.</p>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Opciones de Reporte</h5>
                    <form id="reporteForm" action="" method="GET" target="_blank">
                        <div class="form-group mb-3">
                            <label for="tipo_reporte">Tipo de Reporte:</label>
                            <select id="tipo_reporte" name="tipo_reporte" class="form-select" required>
                                <option value="">Selecciona un tipo</option>
                                <option value="miembros">Reporte de Miembros</option>
                                <option value="pagos">Reporte de Pagos</option>
                                <option value="eventos">Reporte de Eventos</option>
                                <option value="plantillas">Reporte de Plantillas</option>
                                <option value="jugadores">Reporte de Jugadores (Estadísticas)</option>
                            </select>
                        </div>
                        
                        <div class="form-group mb-3" id="filtros_miembros" style="display:none;">
                            <h6>Filtros para Reporte de Miembros:</h6>
                            <label for="tipo_miembro">Tipo de Miembro:</label>
                            <select id="tipo_miembro" name="tipo_miembro" class="form-select mb-2">
                                <option value="">Todos los tipos</option>
                                <option value="Jugador">Jugador</option>
                                <option value="Entrenador">Entrenador</option>
                                <option value="Directivo">Directivo</option>
                                <option value="Administrativo">Administrativo</option>
                                <option value="Socio">Socio</option>
                            </select>
                            <label for="estado_miembro">Estado del Miembro:</label>
                            <select id="estado_miembro" name="estado_miembro" class="form-select mb-2">
                                <option value="">Todos los estados</option>
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                                <option value="Lesionado">Lesionado</option>
                                <option value="Suspendido">Suspendido</option>
                            </select>
                            <label for="fecha_ingreso_desde">Fecha de Ingreso Desde:</label>
                            <input type="date" id="fecha_ingreso_desde" name="fecha_ingreso_desde" class="form-control mb-2">
                            <label for="fecha_ingreso_hasta">Fecha de Ingreso Hasta:</label>
                            <input type="date" id="fecha_ingreso_hasta" name="fecha_ingreso_hasta" class="form-control">
                        </div>

                        <div class="form-group mb-3" id="filtros_pagos" style="display:none;">
                            <h6>Filtros para Reporte de Pagos:</h6>
                            <label for="miembro_id_pago">Miembro:</label>
                            <select id="miembro_id_pago" name="miembro_id" class="form-select mb-2">
                                <option value="">Todos los miembros</option>
                                <?php foreach ($miembros_lista as $miembro): ?>
                                    <option value="<?= htmlspecialchars($miembro['id']) ?>">
                                        <?= htmlspecialchars($miembro['nombre_completo']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="concepto">Concepto de Pago:</label>
                            <input type="text" id="concepto" name="concepto" class="form-control mb-2" placeholder="Ej. Cuota Mensual, Inscripción">
                            <label for="estado_pago">Estado del Pago:</label>
                            <select id="estado_pago" name="estado_pago" class="form-select mb-2">
                                <option value="">Todos los estados</option>
                                <option value="Completado">Completado</option>
                                <option value="Pendiente">Pendiente</option>
                                <option value="Fallido">Fallido</option>
                                <option value="Reembolsado">Reembolsado</option>
                            </select>
                            <label for="metodo_pago">Método de Pago:</label>
                            <select id="metodo_pago" name="metodo_pago" class="form-select mb-2">
                                <option value="">Todos los métodos</option>
                                <option value="Efectivo">Efectivo</option>
                                <option value="Transferencia">Transferencia Bancaria</option>
                                <option value="Tarjeta de Crédito">Tarjeta de Crédito</option>
                                <option value="Tarjeta de Débito">Tarjeta de Débito</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Otro">Otro</option>
                            </select>
                            <label for="fecha_pago_desde">Fecha de Pago Desde:</label>
                            <input type="date" id="fecha_pago_desde" name="fecha_pago_desde" class="form-control mb-2">
                            <label for="fecha_pago_hasta">Fecha de Pago Hasta:</label>
                            <input type="date" id="fecha_pago_hasta" name="fecha_pago_hasta" class="form-control">
                        </div>

                        <div class="form-group mb-3" id="filtros_eventos" style="display:none;">
                            <h6>Filtros para Reporte de Eventos:</h6>
                            <label for="estado_evento">Estado del Evento:</label>
                            <select id="estado_evento" name="estado_evento" class="form-select mb-2">
                                <option value="">Todos los estados</option>
                                <option value="Programado">Programado</option>
                                <option value="En Curso">En Curso</option>
                                <option value="Finalizado">Finalizado</option>
                                <option value="Cancelado">Cancelado</option>
                                <option value="Pospuesto">Pospuesto</option>
                            </select>
                            <label for="fecha_desde">Fecha Desde:</label>
                            <input type="date" id="fecha_desde" name="fecha_desde" class="form-control mb-2">
                            <label for="fecha_hasta">Fecha Hasta:</label>
                            <input type="date" id="fecha_hasta" name="fecha_hasta" class="form-control">
                        </div>

                        <div class="form-group mb-3" id="filtros_plantillas" style="display:none;">
                            <h6>Filtros para Reporte de Plantillas:</h6>
                            <label for="equipo_id_plantilla">Plantilla (Equipo):</label>
                            <select id="equipo_id_plantilla" name="plantilla_id" class="form-select mb-2"> 
                                <option value="">Todas las plantillas (equipos)</option>
                                <?php foreach ($plantillas_como_equipos_lista as $plantilla_equipo): ?>
                                    <option value="<?= htmlspecialchars($plantilla_equipo['id']) ?>">
                                        <?= htmlspecialchars($plantilla_equipo['nombre_plantilla']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="estado_plantilla">Estado de la Plantilla:</label>
                            <select id="estado_plantilla" name="estado_plantilla" class="form-select mb-2">
                                <option value="">Todos los estados</option>
                                <option value="Activa">Activa</option>
                                <option value="Inactiva">Inactiva</option>
                                <option value="En Formacion">En Formación</option>
                            </select>
                            <label for="fecha_creacion_desde">Fecha de Creación Desde:</label>
                            <input type="date" id="fecha_creacion_desde" name="fecha_creacion_desde" class="form-control mb-2">
                            <label for="fecha_creacion_hasta">Fecha de Creación Hasta:</label>
                            <input type="date" id="fecha_creacion_hasta" name="fecha_creacion_hasta" class="form-control">
                        </div>

                        <div class="form-group mb-3" id="filtros_jugadores" style="display:none;">
                            <h6>Filtros para Reporte de Jugadores:</h6>
                            <label for="plantilla_id_jugador">Plantilla (Equipo):</label>
                            <select id="plantilla_id_jugador" name="plantilla_id_jugador" class="form-select mb-2">
                                <option value="">Todas las plantillas</option>
                                <?php foreach ($plantillas_como_equipos_lista as $plantilla_equipo): ?>
                                    <option value="<?= htmlspecialchars($plantilla_equipo['id']) ?>">
                                        <?= htmlspecialchars($plantilla_equipo['nombre_plantilla']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="posicion_jugador">Posición:</label>
                            <select id="posicion_jugador" name="posicion_jugador" class="form-select mb-2">
                                <option value="">Todas las posiciones</option>
                                <option value="Delantero">Delantero</option>
                                <option value="Centrocampista">Centrocampista</option>
                                <option value="Defensa">Defensa</option>
                                <option value="Portero">Portero</option>
                                <option value="N/A">N/A</option>
                                </select>
                            <label for="dorsal_jugador">Dorsal:</label>
                            <input type="number" id="dorsal_jugador" name="dorsal_jugador" class="form-control mb-2" min="1" max="99" placeholder="Ej. 10">
                            <label for="estado_jugador">Estado del Jugador:</label>
                            <select id="estado_jugador" name="estado_jugador" class="form-select mb-2">
                                <option value="">Todos los estados</option>
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                                <option value="Lesionado">Lesionado</option>
                                <option value="Suspendido">Suspendido</option>
                            </select>
                            </div>
                        
                        <button type="submit" class="btn btn-primary" id="btn_generar_reporte"><i class="bi bi-file-earmark-pdf"></i> Generar Reporte</button>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tipoReporteSelect = document.getElementById('tipo_reporte');
        const reporteForm = document.getElementById('reporteForm');

        // Divs de filtros
        const filtrosMiembrosDiv = document.getElementById('filtros_miembros');
        const filtrosPagosDiv = document.getElementById('filtros_pagos');
        const filtrosEventosDiv = document.getElementById('filtros_eventos');
        const filtrosPlantillasDiv = document.getElementById('filtros_plantillas'); 
        const filtrosJugadoresDiv = document.getElementById('filtros_jugadores'); 

        function clearFilterValues(filterDiv) {
            if (filterDiv) { 
                filterDiv.querySelectorAll('input, select').forEach(element => {
                    if (element.tagName === 'SELECT') {
                        element.value = ''; 
                    } else if (element.type === 'date' || element.type === 'number' || element.type === 'text') {
                        element.value = ''; 
                    }
                });
            }
        }

        function toggleFiltrosAndFormAction() {
            const selectedReportType = tipoReporteSelect.value;

            clearFilterValues(filtrosMiembrosDiv);
            filtrosMiembrosDiv.style.display = 'none';

            clearFilterValues(filtrosPagosDiv);
            filtrosPagosDiv.style.display = 'none';
            
            clearFilterValues(filtrosEventosDiv);
            filtrosEventosDiv.style.display = 'none';

            clearFilterValues(filtrosPlantillasDiv); 
            filtrosPlantillasDiv.style.display = 'none';

            clearFilterValues(filtrosJugadoresDiv); 
            filtrosJugadoresDiv.style.display = 'none';

            reporteForm.action = ''; 
            
            switch (selectedReportType) {
                case 'miembros':
                    reporteForm.action = 'generar_reporte_miembros.php';
                    filtrosMiembrosDiv.style.display = 'block';
                    break;
                case 'pagos':
                    reporteForm.action = 'generar_reporte_pagos.php';
                    filtrosPagosDiv.style.display = 'block';
                    break;
                case 'eventos':
                    reporteForm.action = 'generar_reporte_eventos.php';
                    filtrosEventosDiv.style.display = 'block';
                    break;
                case 'plantillas': 
                    reporteForm.action = 'generar_reporte_plantillas.php';
                    filtrosPlantillasDiv.style.display = 'block';
                    break;
                case 'jugadores':
                    reporteForm.action = 'generar_reporte_jugadores.php';
                    filtrosJugadoresDiv.style.display = 'block'; 
                    break;
                default:
                    reporteForm.action = ''; 
                    break;
            }

            if (selectedReportType === '') {
                document.getElementById('btn_generar_reporte').disabled = true;
            } else {
                document.getElementById('btn_generar_reporte').disabled = false;
            }
        }

        tipoReporteSelect.addEventListener('change', toggleFiltrosAndFormAction);
        
        toggleFiltrosAndFormAction();
    });
</script>