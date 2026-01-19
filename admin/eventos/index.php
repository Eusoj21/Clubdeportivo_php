<?php
session_start();

include __DIR__ . '../../../config/conexion.php'; 
require_once(__DIR__ . '/eventos.php'); 

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php");
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$activePage = 'eventos';
$pageTitle = 'Gestión de Eventos'; 
$eventos = obtenerTodosLosEventos($conn); 


$message_text = $_SESSION['status_message'] ?? '';
$message_type = $_SESSION['status_type'] ?? '';


unset($_SESSION['status_message']);
unset($_SESSION['status_type']);
unset($_SESSION['form_data']); 

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <h1>Gestión de Eventos y Torneos</h1>

            <?php if ($message_text): ?>
                <div class="alert alert-<?= htmlspecialchars($message_type) ?> alert-dismissible fade show" role="alert">
                    <?= $message_text ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="action-buttons mb-4">
                <a href="crear.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Crear Nuevo Evento</a>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Lista de Eventos Registrados</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Tipo</th>
                                    <th>Fecha Inicio</th>
                                    <th>Fecha Fin</th>
                                    <th>Hora</th>
                                    <th>Categoría</th>
                                    <th>Lugar</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($eventos)): ?>
                                    <?php foreach ($eventos as $evento): 
                                            $estado_class = '';
                                            switch ($evento['estado']) {
                                                case 'Programado':
                                                    $estado_class = 'bg-info text-dark'; 
                                                    break;
                                                case 'En Curso':
                                                    $estado_class = 'bg-warning text-dark'; 
                                                    break;
                                                case 'Finalizado':
                                                    $estado_class = 'bg-success text-white'; 
                                                    break;
                                                case 'Cancelado':
                                                    $estado_class = 'bg-danger text-white'; 
                                                    break;
                                                default:
                                                    $estado_class = 'bg-secondary text-white'; 
                                                    break;
                                            }
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($evento['id']) ?></td>
                                            <td><?= htmlspecialchars($evento['nombre']) ?></td>
                                            <td><?= htmlspecialchars($evento['tipo_evento']) ?></td>
                                            <td><?= htmlspecialchars($evento['fecha_inicio']) ?></td>
                                            <td><?= htmlspecialchars($evento['fecha_fin'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars(substr($evento['hora_inicio'], 0, 5) ?? 'N/A') ?> - <?= htmlspecialchars(substr($evento['hora_fin'], 0, 5) ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($evento['categoria'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($evento['lugar']) ?></td> 
                                            <td><span class="badge <?= htmlspecialchars($estado_class) ?>"><?= htmlspecialchars($evento['estado']) ?></span></td>
                                            <td class="actions">
                                                <a href="editar.php?id=<?= htmlspecialchars($evento['id']) ?>" class="btn btn-sm btn-info"><i class="bi bi-pencil-square"></i> Editar</a>
                                                <a href="eventos.php?accion=eliminar&id=<?= htmlspecialchars($evento['id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Estás seguro de eliminar este evento?')"><i class="bi bi-trash"></i> Eliminar</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center">No hay eventos registrados.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<?php
if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}
include __DIR__ . '/../includes/footer.php';
?>