<?php
session_start();

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php"); 
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Detalles de Categoría de Equipo";
$activePage = "equipo"; 

$categoria = null;
$jugadores = [];
$entrenadores = []; 
$personal_apoyo = []; 
$entrenadorPrincipal = null; 
$message = '';
$messageType = '';

if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $categoria_id = $_GET['id'];

    $sqlCategoria = "SELECT 
                        p.*, 
                        m.nombre_completo AS entrenador_nombre_completo,
                        m.email AS entrenador_email_principal,
                        m.telefono AS entrenador_telefono_principal
                    FROM plantillas p
                    LEFT JOIN miembros m ON p.entrenador_principal_id = m.id
                    WHERE p.id = ?";
    $stmtCategoria = $conn->prepare($sqlCategoria);
    if ($stmtCategoria) {
        $stmtCategoria->bind_param("i", $categoria_id);
        $stmtCategoria->execute();
        $resultCategoria = $stmtCategoria->get_result();
        if ($resultCategoria->num_rows > 0) {
            $categoria = $resultCategoria->fetch_assoc();
            if ($categoria['entrenador_principal_id'] && $categoria['entrenador_nombre_completo']) {
                $entrenadorPrincipal = [
                    'id' => $categoria['entrenador_principal_id'],
                    'nombre_completo' => htmlspecialchars($categoria['entrenador_nombre_completo']),
                    'email' => htmlspecialchars($categoria['entrenador_email_principal']),
                    'telefono' => htmlspecialchars($categoria['entrenador_telefono_principal'])
                ];
            }
        } else {
            $message = "Categoría no encontrada.";
            $messageType = 'danger';
            header("Location: index.php?status=error&message=" . urlencode($message));
            exit();
        }
        $stmtCategoria->close();
    } else {
        $message = "Error al preparar la consulta de categoría: " . $conn->error;
        $messageType = 'danger';
        error_log($message);
        header("Location: index.php?status=error&message=" . urlencode("Error interno al cargar la categoría."));
        exit();
    }

    if ($categoria) {
        $sqlMiembros = "SELECT 
                            id, 
                            nombre_completo, 
                            email, 
                            telefono, 
                            dorsal, 
                            posicion, 
                            tipo_miembro 
                        FROM miembros 
                        WHERE plantilla_id = ? 
                        ORDER BY tipo_miembro, nombre_completo";
        $stmtMiembros = $conn->prepare($sqlMiembros);
        if ($stmtMiembros) {
            $stmtMiembros->bind_param("i", $categoria_id);
            $stmtMiembros->execute();
            $resultMiembros = $stmtMiembros->get_result();
            while ($row = $resultMiembros->fetch_assoc()) {
                if ($row['tipo_miembro'] == 'Jugador') {
                    $jugadores[] = $row;
                } elseif ($row['tipo_miembro'] == 'Entrenador') {
                    if ($entrenadorPrincipal && $row['id'] == $entrenadorPrincipal['id']) {
                        // Ya manejado como entrenador principal
                    } else {
                        $entrenadores[] = $row;
                    }
                } else { 
                    $personal_apoyo[] = $row;
                }
            }
            $stmtMiembros->close();
        } else {
            error_log("Error al preparar la consulta de miembros: " . $conn->error);
        }
    }

} else {
    $message = "ID de categoría no válido.";
    $messageType = 'danger';
    header("Location: index.php?status=error&message=" . urlencode($message));
    exit();
}

include __DIR__ . '/../includes/header.php'; 
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Detalles de la Categoría: <?= htmlspecialchars($categoria['nombre_plantilla'] ?? 'N/A') ?></h2>
                <a href="index.php" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a Categorías
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> mb-4" role="alert">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <?php if ($categoria): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Información General de la Plantilla</h4>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <strong>Nombre de la Plantilla:</strong> <?= htmlspecialchars($categoria['nombre_plantilla']) ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Categoría de Edad:</strong> <?= htmlspecialchars($categoria['categoria_edad'] ?? 'N/A') ?>
                            </div>
                            <div class="col-md-12">
                                <strong>Descripción:</strong> <?= nl2br(htmlspecialchars($categoria['descripcion'] ?? 'Sin descripción')) ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Entrenador Principal:</strong> 
                                <?php if ($entrenadorPrincipal): ?>
                                    <a href="ver_miembro.php?id=<?= htmlspecialchars($entrenadorPrincipal['id']) ?>"> 
                                        <?= $entrenadorPrincipal['nombre_completo'] ?>
                                    </a>
                                <?php else: ?>
                                    Sin asignar
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Horario Entrenamiento:</strong> <?= htmlspecialchars($categoria['horario_entrenamiento_habitual'] ?? 'No definido') ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Campo Asignado:</strong> <?= htmlspecialchars($categoria['campo_entrenamiento_asignado'] ?? 'No definido') ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Estado:</strong> 
                                <?php
                                $estado_raw = $categoria['estado_plantilla'] ?? ''; 
                                $estado_display = empty($estado_raw) ? 'N/A' : htmlspecialchars($estado_raw); 
                                
                                $badge_class = 'secondary'; 
                                
                                if ($estado_display == 'Activa') {
                                    $badge_class = 'success';
                                } elseif ($estado_display == 'Inactiva') {
                                    $badge_class = 'danger';
                                } elseif ($estado_display == 'En Formación') {
                                    $badge_class = 'warning';
                                }
                                ?>
                                <span class="badge bg-<?= $badge_class ?>"><?= $estado_display ?></span>
                            </div>
                            <div class="col-md-6">
                                <strong>Fecha de Creación:</strong> <?= date("d/m/Y H:i", strtotime($categoria['fecha_creacion'])) ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Última Actualización:</strong> <?= date("d/m/Y H:i", strtotime($categoria['fecha_actualizacion'])) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-success text-white">
                                <h4 class="mb-0"><i class="bi bi-person-fill me-2"></i>Jugadores Asignados (<?= count($jugadores) ?>)</h4>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($jugadores)): ?>
                                    <div class="list-group">
                                        <?php foreach ($jugadores as $jugador): ?>
                                            <a href="ver_estadisticas_jugador.php?id=<?= htmlspecialchars($jugador['id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"> 
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($jugador['nombre_completo']) ?></h6>
                                                    <small class="text-muted">
                                                        <?php 
                                                            $details = [];
                                                            if (!empty($jugador['dorsal'])) $details[] = 'Dorsal: ' . htmlspecialchars($jugador['dorsal']);
                                                            if (!empty($jugador['posicion'])) $details[] = 'Posición: ' . htmlspecialchars($jugador['posicion']);
                                                            echo implode(', ', $details);
                                                            if (empty($details)) echo 'Sin detalles de jugador';
                                                        ?>
                                                    </small>
                                                </div>
                                                <i class="bi bi-arrow-right-circle"></i>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info mb-0" role="alert">
                                        No hay jugadores asignados a esta categoría.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-info text-white">
                                <h4 class="mb-0"><i class="bi bi-person-video3 me-2"></i>Entrenadores y Personal de Apoyo (<?= count($entrenadores) + count($personal_apoyo) ?>)</h4>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($entrenadores) || !empty($personal_apoyo)): ?>
                                    <?php if (!empty($entrenadores)): ?>
                                        <h6 class="border-bottom pb-2 mb-3 text-info">Entrenadores</h6>
                                        <div class="list-group mb-3">
                                            <?php foreach ($entrenadores as $entrenador): ?>
                                                <a href="ver_miembro.php?id=<?= htmlspecialchars($entrenador['id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"> 
                                                    <div>
                                                        <h6 class="mb-1"><?= htmlspecialchars($entrenador['nombre_completo']) ?></h6>
                                                        <small class="text-muted"><?= htmlspecialchars($entrenador['email'] ?? 'Sin email') ?></small>
                                                    </div>
                                                    <i class="bi bi-arrow-right-circle"></i>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($personal_apoyo)): ?>
                                        <h6 class="border-bottom pb-2 mb-3 text-secondary">Personal de Apoyo y Directivos</h6>
                                        <div class="list-group">
                                            <?php foreach ($personal_apoyo as $personal): ?>
                                                <a href="ver_miembro.php?id=<?= htmlspecialchars($personal['id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"> 
                                                    <div>
                                                        <h6 class="mb-1"><?= htmlspecialchars($personal['nombre_completo']) ?> (<?= htmlspecialchars($personal['tipo_miembro']) ?>)</h6>
                                                        <small class="text-muted"><?= htmlspecialchars($personal['email'] ?? 'Sin email') ?></small>
                                                    </div>
                                                    <i class="bi bi-arrow-right-circle"></i>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                <?php else: ?>
                                    <div class="alert alert-info mb-0" role="alert">
                                        No hay otros miembros (entrenadores, directivos, personal de apoyo) asignados a esta categoría.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            <?php endif; ?>

        </section>
    </main>
</div>

<?php 
$conn->close(); 
include __DIR__ . '/../includes/footer.php'; 
?>