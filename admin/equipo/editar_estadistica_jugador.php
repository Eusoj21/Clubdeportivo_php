<?php
session_start();

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php"); 
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Editar Estadísticas del Jugador";
$activePage = "equipo"; 
$estadistica_id = null;
$miembro_id = null;
$jugador_nombre = 'Jugador Desconocido';
$estadisticas_data = []; 
$message = '';
$messageType = '';

if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT) && 
    isset($_GET['miembro_id']) && filter_var($_GET['miembro_id'], FILTER_VALIDATE_INT)) {
    
    $estadistica_id = $_GET['id'];
    $miembro_id = $_GET['miembro_id'];

    $sqlLoadStats = "SELECT * FROM estadisticas_jugador WHERE id = ? AND miembro_id = ?";
    $stmtLoadStats = $conn->prepare($sqlLoadStats);
    if ($stmtLoadStats) {
        $stmtLoadStats->bind_param("ii", $estadistica_id, $miembro_id);
        $stmtLoadStats->execute();
        $resultLoadStats = $stmtLoadStats->get_result();
        if ($resultLoadStats->num_rows > 0) {
            $estadisticas_data = $resultLoadStats->fetch_assoc();
        } else {
            $message = "Estadística no encontrada o no pertenece al jugador especificado.";
            $messageType = 'danger';
            $estadistica_id = null; 
        }
        $stmtLoadStats->close();
    } else {
        error_log("Error al preparar la consulta de carga de estadísticas: " . $conn->error);
        $message = "Error interno al cargar la información de la estadística.";
        $messageType = 'danger';
    }

    
    if ($miembro_id) { 
        $sqlJugador = "SELECT nombre_completo FROM miembros WHERE id = ? AND tipo_miembro = 'jugador'";
        $stmtJugador = $conn->prepare($sqlJugador);
        if ($stmtJugador) {
            $stmtJugador->bind_param("i", $miembro_id);
            $stmtJugador->execute();
            $resultJugador = $stmtJugador->get_result();
            if ($resultJugador->num_rows > 0) {
                $jugador_data = $resultJugador->fetch_assoc();
                $jugador_nombre = htmlspecialchars($jugador_data['nombre_completo']);
            } else {
                $message .= " Jugador asociado no encontrado o no es un jugador válido."; 
                $messageType = 'danger';
            }
            $stmtJugador->close();
        } else {
            error_log("Error al preparar la consulta del jugador en editar_estadistica: " . $conn->error);
            $message .= " Error interno al cargar la información del jugador.";
            $messageType = 'danger';
        }
    }

} else {
    $message = "ID de estadística o jugador no proporcionado o no válido.";
    $messageType = 'danger';
}

$formData = $estadisticas_data; 
if (isset($_SESSION['validation_errors'])) {
    $message = '<ul>';
    foreach ($_SESSION['validation_errors'] as $error) {
        $message .= '<li>' . htmlspecialchars($error) . '</li>';
    }
    $message .= '</ul>';
    $messageType = 'danger';
    unset($_SESSION['validation_errors']); 
    
    if (isset($_SESSION['form_data'])) {
        $formData = array_merge($formData, $_SESSION['form_data']); 
        unset($_SESSION['form_data']);
    }
}

include __DIR__ . '/../includes/header.php'; 
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-pencil-square me-2"></i>Editar Estadísticas de: <?= $jugador_nombre ?></h2>
                <a href="ver_estadisticas_jugador.php?id=<?= htmlspecialchars($miembro_id) ?>" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a Estadísticas del Jugador
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> mb-4" role="alert">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <?php if ($estadistica_id && !empty($estadisticas_data)): ?>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form action="procesar_estadistica_jugador.php" method="POST">
                            <input type="hidden" name="miembro_id" value="<?= htmlspecialchars($miembro_id) ?>">
                            <input type="hidden" name="estadistica_id" value="<?= htmlspecialchars($estadistica_id) ?>">
                            <input type="hidden" name="accion" value="editar">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="temporada" class="form-label">Temporada</label>
                                    <input type="text" class="form-control" id="temporada" name="temporada" 
                                           value="<?= htmlspecialchars($formData['temporada'] ?? '') ?>" readonly>
                                    <div class="form-text">La temporada no es editable.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="partidos_jugados" class="form-label">Partidos Jugados <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="partidos_jugados" name="partidos_jugados" 
                                           value="<?= htmlspecialchars($formData['partidos_jugados'] ?? 0) ?>" min="0" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="minutos_jugados" class="form-label">Minutos Jugados</label>
                                    <input type="number" class="form-control" id="minutos_jugados" name="minutos_jugados" 
                                           value="<?= htmlspecialchars($formData['minutos_jugados'] ?? 0) ?>" min="0">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="goles_anotados" class="form-label">Goles Anotados</label>
                                    <input type="number" class="form-control" id="goles_anotados" name="goles_anotados" 
                                           value="<?= htmlspecialchars($formData['goles_anotados'] ?? 0) ?>" min="0">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="asistencias" class="form-label">Asistencias</label>
                                    <input type="number" class="form-control" id="asistencias" name="asistencias" 
                                           value="<?= htmlspecialchars($formData['asistencias'] ?? 0) ?>" min="0">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="pases_intentados" class="form-label">Pases Intentados</label>
                                    <input type="number" class="form-control" id="pases_intentados" name="pases_intentados" 
                                           value="<?= htmlspecialchars($formData['pases_intentados'] ?? 0) ?>" min="0">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="pases_completados" class="form-label">Pases Completados</label>
                                    <input type="number" class="form-control" id="pases_completados" name="pases_completados" 
                                           value="<?= htmlspecialchars($formData['pases_completados'] ?? 0) ?>" min="0">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="recuperaciones" class="form-label">Recuperaciones</label>
                                    <input type="number" class="form-control" id="recuperaciones" name="recuperaciones" 
                                           value="<?= htmlspecialchars($formData['recuperaciones'] ?? 0) ?>" min="0">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="tarjetas_amarillas" class="form-label">Tarjetas Amarillas</label>
                                    <input type="number" class="form-control" id="tarjetas_amarillas" name="tarjetas_amarillas" 
                                           value="<?= htmlspecialchars($formData['tarjetas_amarillas'] ?? 0) ?>" min="0">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="tarjetas_rojas" class="form-label">Tarjetas Rojas</label>
                                    <input type="number" class="form-control" id="tarjetas_rojas" name="tarjetas_rojas" 
                                           value="<?= htmlspecialchars($formData['tarjetas_rojas'] ?? 0) ?>" min="0">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="lesiones_sufridas" class="form-label">Lesiones Sufridas</label>
                                    <input type="number" class="form-control" id="lesiones_sufridas" name="lesiones_sufridas" 
                                           value="<?= htmlspecialchars($formData['lesiones_sufridas'] ?? 0) ?>" min="0">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="notas_rendimiento" class="form-label">Notas de Rendimiento</label>
                                <textarea class="form-control" id="notas_rendimiento" name="notas_rendimiento" rows="4"><?= htmlspecialchars($formData['notas_rendimiento'] ?? '') ?></textarea>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="submit" class="btn btn-warning"><i class="bi bi-arrow-clockwise me-2"></i>Actualizar Estadísticas</button>
                                <a href="ver_estadisticas_jugador.php?id=<?= htmlspecialchars($miembro_id) ?>" class="btn btn-secondary">Cancelar</a>
                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal"><i class="bi bi-trash me-2"></i>Eliminar</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title" id="confirmDeleteModalLabel">Confirmar Eliminación</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                ¿Estás seguro de que deseas eliminar las estadísticas de la temporada **<?= htmlspecialchars($estadisticas_data['temporada'] ?? '') ?>** para **<?= $jugador_nombre ?>**? Esta acción es irreversible.
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <form action="procesar_estadistica_jugador.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="miembro_id" value="<?= htmlspecialchars($miembro_id) ?>">
                                    <input type="hidden" name="estadistica_id" value="<?= htmlspecialchars($estadistica_id) ?>">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <button type="submit" class="btn btn-danger">Eliminar Estadísticas</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <div class="alert alert-info text-center" role="alert">
                    No se puede editar estadísticas sin un ID de estadística o jugador válido.
                </div>
            <?php endif; ?>

        </section>
    </main>
</div>

<?php 
$conn->close(); 
include __DIR__ . '/../includes/footer.php'; 
?>