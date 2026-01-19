<?php
session_start();
include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php"); 
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Gestión de Equipo por Categoría";
$activePage = "equipo"; 

$message = '';
$messageType = '';

if (isset($_GET['status'])) {
    if ($_GET['status'] == 'success_add') {
        $message = '¡Categoría de Plantilla agregada exitosamente!';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'success_edit') {
        $message = '¡Categoría de Plantilla actualizada exitosamente!';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'success_delete') {
        $message = '¡Categoría de Plantilla eliminada exitosamente! Ten en cuenta que los miembros asignados a esta categoría pueden haber quedado sin plantilla asociada.';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'error' || $_GET['status'] == 'error_validation') {
        $message = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'Ocurrió un error inesperado al procesar la categoría.';
        $messageType = 'danger';
        if (isset($_SESSION['validation_errors'])) {
            $message .= '<ul>';
            foreach ($_SESSION['validation_errors'] as $error) {
                $message .= '<li>' . htmlspecialchars($error) . '</li>';
            }
            $message .= '</ul>';
            unset($_SESSION['validation_errors']); 
        }
    }
    unset($_SESSION['form_data']);
}


$categoriasPlantilla = [];
$sqlCategorias = "SELECT id, nombre_plantilla FROM plantillas ORDER BY nombre_plantilla ASC";
$resultCategorias = $conn->query($sqlCategorias);

if ($resultCategorias) { 
    if ($resultCategorias->num_rows > 0) {
        while ($row = $resultCategorias->fetch_assoc()) {
            $categoriasPlantilla[] = $row;
        }
    }
} else {
    error_log("Error al obtener categorías de plantilla desde la tabla 'plantillas': " . $conn->error);
    $message = "Error al cargar las categorías de plantilla: " . htmlspecialchars($conn->error);
    $messageType = 'danger';
}

include __DIR__ . '/../includes/header.php'; 
?>

<div class="dashboard-container">
    <?php 
    include __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <main class="main-content">
        <?php 
        include __DIR__ . '/../includes/top_header.php'; 
        ?>

        <section class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Gestión de Equipo por Categoría</h2>
                <a href="../../index.php" class="btn btn-outline-primary"> 
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver al Panel Principal
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> mb-4" role="alert">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <div class="action-buttons mb-4">
                <a href="crear_categoria.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-2"></i>Agregar Nueva Categoría
                </a>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Categorías de Equipo Disponibles</h5>

                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                        <?php if (!empty($categoriasPlantilla)): ?>
                            <?php foreach ($categoriasPlantilla as $categoria): ?>
                                <div class="col">
                                    <div class="card card-categoria h-100" onclick="window.location.href='ver_categoria.php?id=<?php echo htmlspecialchars($categoria['id']); ?>'" style="cursor: pointer;">
                                        <div class="card-body text-center d-flex flex-column justify-content-between">
                                            <div>
                                                <i class="bi bi-person-badge-fill categoria-icon"></i> 
                                                <h5 class="card-title mt-3 mb-2 fw-bold"><?php echo htmlspecialchars($categoria['nombre_plantilla']); ?></h5>
                                                <p class="card-text text-muted small">Haz clic para ver los jugadores y entrenadores de esta categoría.</p>
                                            </div>
                                        </div>
                                        <div class="pb-3 d-flex justify-content-center" onclick="event.stopPropagation();"> 
                                            <a href="editar_categoria.php?id=<?php echo htmlspecialchars($categoria['id']); ?>" class="btn btn-sm btn-info me-2">
                                                <i class="bi bi-pencil-square me-1"></i>Editar
                                            </a>
                                            <form action="procesar_categoria.php" method="POST" style="display:inline;" onsubmit="event.stopPropagation(); return confirm('¿Estás seguro de que quieres eliminar la categoría &quot;<?php echo htmlspecialchars($categoria['nombre_plantilla']); ?>&quot;? Ten en cuenta que los miembros asignados a esta categoría pueden haber quedado sin plantilla asociada.');">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= htmlspecialchars($categoria['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash-fill me-1"></i>Eliminar
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <p class="empty-state">No hay categorías de equipo registradas. ¡Agrega una para empezar!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<?php 
$conn->close(); 
include __DIR__ . '/../includes/footer.php'; 
?>