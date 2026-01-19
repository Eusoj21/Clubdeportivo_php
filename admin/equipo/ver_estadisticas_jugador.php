<?php
session_start();

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php"); 
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Estadísticas del Jugador";
$activePage = "equipo"; 

$jugador = null;
$estadisticas = [];
$message = '';
$messageType = '';

if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $miembro_id = $_GET['id'];

    $sqlJugador = "SELECT m.*, p.nombre_plantilla 
                   FROM miembros m 
                   LEFT JOIN plantillas p ON m.plantilla_id = p.id
                   WHERE m.id = ? AND m.tipo_miembro = 'jugador'";
    $stmtJugador = $conn->prepare($sqlJugador);
    if ($stmtJugador) {
        $stmtJugador->bind_param("i", $miembro_id);
        $stmtJugador->execute();
        $resultJugador = $stmtJugador->get_result();
        if ($resultJugador->num_rows > 0) {
            $jugador = $resultJugador->fetch_assoc();
        } else {
            $message = "Jugador no encontrado o no es un jugador válido.";
            $messageType = 'danger';
            header("Location: index.php?status=error&message=" . urlencode($message)); 
            exit();
        }
        $stmtJugador->close();
    } else {
        $message = "Error al preparar la consulta del jugador: " . $conn->error;
        $messageType = 'danger';
        error_log($message);
    }

    if ($jugador) {
        $sqlEstadisticas = "SELECT * FROM estadisticas_jugador WHERE miembro_id = ? ORDER BY temporada DESC";
        $stmtEstadisticas = $conn->prepare($sqlEstadisticas);
        if ($stmtEstadisticas) {
            $stmtEstadisticas->bind_param("i", $miembro_id);
            $stmtEstadisticas->execute();
            $resultEstadisticas = $stmtEstadisticas->get_result();
            while ($row = $resultEstadisticas->fetch_assoc()) {
                // Calcular porcentaje de pases completados
                if ($row['pases_intentados'] > 0) {
                    $row['porcentaje_pases'] = round(($row['pases_completados'] / $row['pases_intentados']) * 100, 2);
                } else {
                    $row['porcentaje_pases'] = 0;
                }
                $estadisticas[] = $row;
            }
            $stmtEstadisticas->close();
        } else {
            error_log("Error al preparar la consulta de estadísticas: " . $conn->error);
        }
    }

} else {
    $message = "ID de jugador no válido.";
    $messageType = 'danger';
    header("Location: index.php?status=error&message=" . urlencode($message)); // Redirige a index.php con error
    exit();
}

if (isset($_SESSION['status_message'])) {
    $message = $_SESSION['status_message'];
    $messageType = $_SESSION['status_type'] ?? 'info';
    unset($_SESSION['status_message']);
    unset($_SESSION['status_type']);
}

include __DIR__ . '/../includes/header.php'; 
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-person-fill me-2"></i>Estadísticas de <?= htmlspecialchars($jugador['nombre_completo'] ?? 'Jugador') ?></h2>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a Equipo
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> mb-4" role="alert">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <?php if ($jugador): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white d-flex align-items-center">
                        <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                        <h4 class="mb-0">Información del Jugador</h4>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <p class="mb-0"><strong>Nombre Completo:</strong> <span class="fw-bold"><?= htmlspecialchars($jugador['nombre_completo']) ?></span></p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-0"><strong>Fecha de Nacimiento:</strong> <span class="fw-bold"><?= htmlspecialchars(date("d/m/Y", strtotime($jugador['fecha_nacimiento']))) ?></span></p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-0"><strong>Dorsal:</strong> <span class="badge bg-info text-dark fs-6"><?= htmlspecialchars($jugador['dorsal'] ?? 'N/A') ?></span></p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-0"><strong>Posición:</strong> <span class="fw-bold"><?= htmlspecialchars($jugador['posicion'] ?? 'N/A') ?></span></p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-0"><strong>Categoría (Plantilla):</strong> 
                                    <?php if ($jugador['plantilla_id']): ?>
                                        <a href="/PROYECTOPHP_CLUBDEPORTIVO/admin/equipo/ver_categoria.php?id=<?= htmlspecialchars($jugador['plantilla_id']) ?>" class="link-primary text-decoration-none">
                                            <span class="badge bg-secondary"><?= htmlspecialchars($jugador['nombre_plantilla'] ?? 'N/A') ?></span>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Sin plantilla asignada</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-0"><strong>Email:</strong> <a href="mailto:<?= htmlspecialchars($jugador['email']) ?>"><?= htmlspecialchars($jugador['email']) ?></a></p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-0"><strong>Teléfono:</strong> <a href="tel:<?= htmlspecialchars($jugador['telefono']) ?>"><?= htmlspecialchars($jugador['telefono']) ?></a></p>
                            </div> 
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end mb-4">
                    <a href="crear_estadistica_jugador.php?id=<?= htmlspecialchars($jugador['id']) ?>" class="btn btn-success">
                        <i class="bi bi-plus-circle me-2"></i> Añadir Nueva Estadística
                    </a>
                </div>

                <?php if (!empty($estadisticas)): ?>
                    <?php $lastSeasonStats = $estadisticas[0]; // La primera es la última temporada por ORDER BY DESC ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-success text-white d-flex align-items-center">
                            <i class="bi bi-clipboard-data-fill me-2 fs-5"></i>
                            <h4 class="mb-0">Resumen de Última Temporada (<?= htmlspecialchars($lastSeasonStats['temporada']) ?>)</h4>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-3 mb-3">
                                    <div class="statistic-box p-3 border rounded">
                                        <i class="bi bi-controller fs-3 text-primary"></i>
                                        <h5 class="mt-2 mb-0">Partidos</h5>
                                        <p class="fs-4 fw-bold text-primary"><?= htmlspecialchars($lastSeasonStats['partidos_jugados']) ?></p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="statistic-box p-3 border rounded">
                                        <i class="fa-solid fa-futbol fs-3 text-success"></i> <h5 class="mt-2 mb-0">Goles</h5>
                                        <p class="fs-4 fw-bold text-success"><?= htmlspecialchars($lastSeasonStats['goles_anotados']) ?></p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="statistic-box p-3 border rounded">
                                        <i class="bi bi-share-fill fs-3 text-info"></i>
                                        <h5 class="mt-2 mb-0">Asistencias</h5>
                                        <p class="fs-4 fw-bold text-info"><?= htmlspecialchars($lastSeasonStats['asistencias']) ?></p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="statistic-box p-3 border rounded">
                                        <i class="bi bi-bullseye fs-3 text-warning"></i>
                                        <h5 class="mt-2 mb-0">Pases Completados</h5>
                                        <p class="fs-4 fw-bold text-warning"><?= htmlspecialchars($lastSeasonStats['porcentaje_pases']) ?>%</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-secondary text-white d-flex align-items-center">
                        <i class="bi bi-graph-up-arrow me-2 fs-5"></i>
                        <h4 class="mb-0">Estadísticas Detalladas por Temporada</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($estadisticas)): ?>
                            <div class="accordion" id="accordionStats">
                                <?php $i = 0; foreach ($estadisticas as $stats): ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="heading<?= $i ?>">
                                        <button class="accordion-button <?= $i === 0 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $i ?>" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="collapse<?= $i ?>">
                                            <span class="fw-bold">Temporada: <?= htmlspecialchars($stats['temporada']) ?></span> 
                                            <span class="badge bg-primary ms-3"><i class="bi bi-soccer"></i> Goles: <?= htmlspecialchars($stats['goles_anotados']) ?></span>
                                            <span class="badge bg-info ms-2"><i class="bi bi-share-fill"></i> Asistencias: <?= htmlspecialchars($stats['asistencias']) ?></span>
                                            <span class="badge bg-dark ms-2"><i class="bi bi-controller"></i> Partidos: <?= htmlspecialchars($stats['partidos_jugados']) ?></span>
                                        </button>
                                    </h2>
                                    <div id="collapse<?= $i ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" aria-labelledby="heading<?= $i ?>" data-bs-parent="#accordionStats">
                                        <div class="accordion-body">
                                            <div class="row g-2">
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-controller me-2"></i><strong>Partidos Jugados:</strong> <span class="fw-bold text-primary"><?= htmlspecialchars($stats['partidos_jugados']) ?></span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-clock-fill me-2"></i><strong>Minutos Jugados:</strong> <span class="fw-bold text-info"><?= htmlspecialchars($stats['minutos_jugados']) ?></span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-soccer me-2"></i><strong>Goles Anotados:</strong> <span class="fw-bold text-success"><?= htmlspecialchars($stats['goles_anotados']) ?></span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-share-fill me-2"></i><strong>Asistencias:</strong> <span class="fw-bold text-info"><?= htmlspecialchars($stats['asistencias']) ?></span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-arrow-right-short me-2"></i><strong>Pases Intentados:</strong> <span class="fw-bold"><?= htmlspecialchars($stats['pases_intentados']) ?></span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-check-lg me-2"></i><strong>Pases Completados:</strong> <span class="fw-bold"><?= htmlspecialchars($stats['pases_completados']) ?></span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-percent me-2"></i><strong>% Pases Completados:</strong> <span class="fw-bold text-warning"><?= htmlspecialchars($stats['porcentaje_pases']) ?>%</span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-shield-fill me-2"></i><strong>Recuperaciones:</strong> <span class="fw-bold"><?= htmlspecialchars($stats['recuperaciones']) ?></span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-card-checklist me-2 text-warning"></i><strong>Tarjetas Amarillas:</strong> <span class="fw-bold text-warning"><?= htmlspecialchars($stats['tarjetas_amarillas']) ?></span></p></div>
                                                <div class="col-md-6"><p class="mb-1"><i class="bi bi-x-circle-fill me-2 text-danger"></i><strong>Tarjetas Rojas:</strong> <span class="fw-bold text-danger"><?= htmlspecialchars($stats['tarjetas_rojas']) ?></span></p></div>
                                                <div class="col-md-12"><p class="mb-1"><i class="bi bi-bandaid-fill me-2 text-danger"></i><strong>Lesiones Sufridas:</strong> <span class="fw-bold"><?= htmlspecialchars($stats['lesiones_sufridas']) ?></span></p></div>
                                                <div class="col-md-12"><p class="mb-1"><i class="bi bi-pencil-square me-2"></i><strong>Notas de Rendimiento:</strong> <span class="text-muted"><?= nl2br(htmlspecialchars($stats['notas_rendimiento'] ?? 'Sin notas')) ?></span></p></div>
                                                <div class="col-md-12 text-end text-muted small mt-3">Última Actualización: <i class="bi bi-calendar-check me-1"></i><?= date("d/m/Y H:i", strtotime($stats['fecha_ultima_actualizacion'])) ?></div>
                                            </div>
                                            <div class="d-flex justify-content-end gap-2 mt-3">
                                                <a href="editar_estadistica_jugador.php?id=<?= htmlspecialchars($stats['id']) ?>&miembro_id=<?= htmlspecialchars($miembro_id) ?>" class="btn btn-sm btn-info text-white">
                                                    <i class="bi bi-pencil-square me-1"></i> Editar
                                                </a>
                                                <form action="procesar_estadistica_jugador.php" method="POST" onsubmit="return confirm('¿Estás seguro de que quieres eliminar las estadísticas de la temporada <?= htmlspecialchars($stats['temporada']) ?> para este jugador? Esta acción no se puede deshacer.');">
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="estadistica_id" value="<?= htmlspecialchars($stats['id']) ?>">
                                                    <input type="hidden" name="miembro_id" value="<?= htmlspecialchars($miembro_id) ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="bi bi-trash me-1"></i> Eliminar
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php $i++; endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 empty-state">
                                <i class="bi bi-emoji-frown display-4 text-muted mb-3"></i>
                                <p class="lead">No hay estadísticas registradas para este jugador en ninguna temporada.</p>
                                <p class="text-muted">Puedes añadir nuevas estadísticas para comenzar.</p>
                                </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php endif;  ?>

        </section>
    </main>
</div>

<?php 
$conn->close(); 
include __DIR__ . '/../includes/footer.php'; 
?>