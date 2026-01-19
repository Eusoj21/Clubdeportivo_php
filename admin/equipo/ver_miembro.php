<?php
session_start();

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php"); 
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol']; 
$pageTitle = "Detalles del Miembro";
$activePage = "miembros"; 

$miembro = null;
$plantillaAsignada = null;
$message = '';
$messageType = '';

if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $miembro_id = $_GET['id'];
    $sqlMiembro = "SELECT 
                        m.id, 
                        m.nombre_completo, 
                        m.email, 
                        m.telefono, 
                        m.dorsal, 
                        m.posicion, 
                        m.fecha_nacimiento, 
                        m.documento_identidad, 
                        m.estado_miembro, 
                        m.tipo_miembro, 
                        m.plantilla_id,
                        m.fecha_ingreso,
                        p.nombre_plantilla, 
                        p.categoria_edad 
                    FROM miembros m
                    LEFT JOIN plantillas p ON m.plantilla_id = p.id
                    WHERE m.id = ?";
    $stmtMiembro = $conn->prepare($sqlMiembro);

    if ($stmtMiembro) {
        $stmtMiembro->bind_param("i", $miembro_id);
        $stmtMiembro->execute();
        $resultMiembro = $stmtMiembro->get_result();

        if ($resultMiembro->num_rows > 0) {
            $miembro = $resultMiembro->fetch_assoc();

            if ($miembro['plantilla_id']) {
                $plantillaAsignada = [
                    'id' => $miembro['plantilla_id'],
                    'nombre' => htmlspecialchars($miembro['nombre_plantilla']),
                    'categoria_edad' => htmlspecialchars($miembro['categoria_edad'])
                ];
            }
        } else {
            $message = "Miembro no encontrado.";
            $messageType = 'danger';
            header("Location: index.php?status=error&message=" . urlencode($message)); 
            exit();
        }
        $stmtMiembro->close();
    } else {
        $message = "Error al preparar la consulta de miembro: " . $conn->error;
        $messageType = 'danger';
        error_log($message); 
        header("Location: index.php?status=error&message=" . urlencode("Error interno al cargar el miembro."));
        exit();
    }

} else {
    $message = "ID de miembro no válido.";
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
                <h2>Detalles del Miembro: <?= htmlspecialchars($miembro['nombre_completo'] ?? 'N/A') ?></h2>
                <a href="index.php" class="btn btn-outline-primary"> 
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a Equipo (o Categorías)
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> mb-4" role="alert">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <?php if ($miembro): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="bi bi-person-fill me-2"></i>Información Personal</h4>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Nombre Completo:</strong> <?= htmlspecialchars($miembro['nombre_completo']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($miembro['email'] ?? 'N/A') ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Teléfono:</strong> <?= htmlspecialchars($miembro['telefono'] ?? 'N/A') ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Fecha de Nacimiento:</strong> <?= htmlspecialchars($miembro['fecha_nacimiento'] ? date("d/m/Y", strtotime($miembro['fecha_nacimiento'])) : 'N/A') ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Documento de Identidad:</strong> <?= htmlspecialchars($miembro['documento_identidad'] ?? 'N/A') ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Tipo de Miembro (Club):</strong> 
                                    <?php
                                    $tipo_display = htmlspecialchars($miembro['tipo_miembro'] ?? 'N/A');
                                    $tipo_badge_class = 'dark';
                                    if ($tipo_display == 'Jugador') $tipo_badge_class = 'primary';
                                    elseif ($tipo_display == 'Entrenador') $tipo_badge_class = 'info';
                                    elseif ($tipo_display == 'Directivo') $tipo_badge_class = 'danger';
                                    elseif ($tipo_display == 'Personal de Apoyo') $tipo_badge_class = 'secondary';
                                    elseif ($tipo_display == 'Socio') $tipo_badge_class = 'warning'; 
                                    ?>
                                    <span class="badge bg-<?= $tipo_badge_class ?>"><?= $tipo_display ?></span>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Fecha de Ingreso:</strong> <?= htmlspecialchars($miembro['fecha_ingreso'] ? date("d/m/Y", strtotime($miembro['fecha_ingreso'])) : 'N/A') ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Estado del Miembro:</strong> 
                                    <?php
                                    $estado_miembro_display = htmlspecialchars($miembro['estado_miembro'] ?? 'N/A');
                                    $estado_miembro_badge_class = 'secondary';
                                    if ($estado_miembro_display == 'Activo') $estado_miembro_badge_class = 'success';
                                    elseif ($estado_miembro_display == 'Inactivo') $estado_miembro_badge_class = 'danger';
                                    elseif ($estado_miembro_display == 'Lesionado' || $estado_miembro_display == 'Baja Temporal') $estado_miembro_badge_class = 'warning';
                                    ?>
                                    <span class="badge bg-<?= $estado_miembro_badge_class ?>"><?= $estado_miembro_display ?></span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($miembro['tipo_miembro'] == 'Jugador'): ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-success text-white">
                            <h4 class="mb-0"><i class="bi bi-person-bounding-box me-2"></i>Información del Jugador</h4>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Dorsal:</strong> <?= htmlspecialchars($miembro['dorsal'] ?? 'N/A') ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Posición:</strong> <?= htmlspecialchars($miembro['posicion'] ?? 'N/A') ?></p>
                                </div>
                                <div class="col-md-12">
                                    <p class="mb-1"><strong>Historial Deportivo:</strong></p>
                                    <div class="p-3 bg-light border rounded">
                                        <?= nl2br(htmlspecialchars($miembro['historial_deportivo'] ?? 'Sin historial registrado.')) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php 
                ?>

                <?php if ($plantillaAsignada): ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-secondary text-white">
                            <h4 class="mb-0"><i class="bi bi-trophy me-2"></i>Asignación a Plantilla/Categoría</h4>
                        </div>
                        <div class="card-body">
                            <p class="mb-1"><strong>Plantilla Asignada:</strong> 
                                <a href="ver_categoria.php?id=<?= htmlspecialchars($plantillaAsignada['id']) ?>">
                                    <?= $plantillaAsignada['nombre'] ?> (<?= $plantillaAsignada['categoria_edad'] ?>)
                                </a>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>

        </section>
    </main>
</div>

<?php 
$conn->close(); 
include __DIR__ . '/../includes/footer.php'; 
?>