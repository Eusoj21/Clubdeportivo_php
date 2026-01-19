<?php
session_start();

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php"); 
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Añadir Estadísticas del Jugador";
$activePage = "equipo"; 

$miembro_id = null;
$jugador_nombre = 'Jugador Desconocido';
$status_message = ''; 
$status_type = '';    

$validationErrors = [];
$formData = [];

if (isset($_SESSION['validation_errors'])) {
    $validationErrors = $_SESSION['validation_errors'];
    unset($_SESSION['validation_errors']); 
}
if (isset($_SESSION['form_data'])) {
    $formData = $_SESSION['form_data'];
    unset($_SESSION['form_data']); 
}

if (isset($_SESSION['status_message']) && isset($_SESSION['status_type'])) {
    $status_message = $_SESSION['status_message'];
    $status_type = $_SESSION['status_type'];
    unset($_SESSION['status_message']);
    unset($_SESSION['status_type']);
}


if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $miembro_id = $_GET['id'];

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
            $status_message = "Jugador no encontrado o no es un jugador válido.";
            $status_type = 'danger';
            $miembro_id = null; 
        }
        $stmtJugador->close();
    } else {
        error_log("Error al preparar la consulta del jugador en crear_estadistica: " . $conn->error);
        $status_message = "Error interno al cargar la información del jugador.";
        $status_type = 'danger';
    }
} else {
    $status_message = "ID de jugador no proporcionado o no válido.";
    $status_type = 'danger';
}

include __DIR__ . '/../includes/header.php'; 
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-plus-circle me-2"></i>Añadir Estadísticas para: <?= $jugador_nombre ?></h2>
                <a href="ver_estadisticas_jugador.php?id=<?= htmlspecialchars($miembro_id) ?>" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a Estadísticas del Jugador
                </a>
            </div>

            <?php if ($status_message): ?>
                <div class="alert alert-<?= $status_type ?> mb-4" role="alert">
                    <?= $status_message ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($validationErrors)): ?>
                <div class="alert alert-danger mb-4" role="alert">
                    <ul>
                        <?php foreach ($validationErrors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($miembro_id): ?>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form action="procesar_estadistica_jugador.php" method="POST">
                            <input type="hidden" name="miembro_id" value="<?= htmlspecialchars($miembro_id) ?>">
                            <input type="hidden" name="accion" value="crear">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="temporada" class="form-label">Temporada <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="temporada" name="temporada" 
                                           value="<?= htmlspecialchars($formData['temporada'] ?? date('Y') . '-' . (date('Y') + 1)) ?>" 
                                           placeholder="Ej: 2023-2024" required>
                                    <div class="form-text">Formato recomendado: AAAA-AAAA (ej: 2023-2024)</div>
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
                                <button type="submit" class="btn btn-success"><i class="bi bi-save me-2"></i>Guardar Estadísticas</button>
                                <a href="ver_estadisticas_jugador.php?id=<?= htmlspecialchars($miembro_id) ?>" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center" role="alert">
                    No se puede añadir estadísticas sin un ID de jugador válido.
                </div>
            <?php endif; ?>

        </section>
    </main>
</div>

<?php 

if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close(); 
}
include __DIR__ . '/../includes/footer.php'; 
?>