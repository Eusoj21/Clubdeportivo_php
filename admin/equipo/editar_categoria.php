<?php

session_start();

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php"); 
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Editar Categoría de Equipo";
$activePage = "equipo"; 

$categoria_id = null;
$categoria = null;
$entrenadores_disponibles = [];
$message = '';
$messageType = '';

if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $categoria_id = $_GET['id'];

    $sqlCategoria = "SELECT * FROM plantillas WHERE id = ?";
    $stmtCategoria = $conn->prepare($sqlCategoria);
    if ($stmtCategoria) {
        $stmtCategoria->bind_param("i", $categoria_id);
        $stmtCategoria->execute();
        $resultCategoria = $stmtCategoria->get_result();
        if ($resultCategoria->num_rows > 0) {
            $categoria = $resultCategoria->fetch_assoc();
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

    
    $current_entrenador_id = $categoria['entrenador_principal_id'] ?? null;

    $sqlEntrenadores = "
        SELECT id, nombre_completo 
        FROM miembros 
        WHERE tipo_miembro = 'entrenador' 
        AND (
            id NOT IN (SELECT entrenador_principal_id FROM plantillas WHERE estado_plantilla = 'Activa' AND entrenador_principal_id IS NOT NULL AND id != ?) 
            OR id = ?
        )
        ORDER BY nombre_completo ASC
    ";
    $stmtEntrenadores = $conn->prepare($sqlEntrenadores);
    if ($stmtEntrenadores) {
        $stmtEntrenadores->bind_param("ii", $categoria_id, $current_entrenador_id);
        $stmtEntrenadores->execute();
        $resultEntrenadores = $stmtEntrenadores->get_result();
        while ($row = $resultEntrenadores->fetch_assoc()) {
            $entrenadores_disponibles[] = $row;
        }
        $stmtEntrenadores->close();
    } else {
        error_log("Error al cargar entrenadores disponibles: " . $conn->error);
    }

} else {
    $message = "ID de categoría no proporcionado o no válido.";
    $messageType = 'danger';
    header("Location: index.php?status=error&message=" . urlencode($message));
    exit();
}

if (isset($_SESSION['validation_errors'])) {
    $message = '<ul>';
    foreach ($_SESSION['validation_errors'] as $error) {
        $message .= '<li>' . htmlspecialchars($error) . '</li>';
    }
    $message .= '</ul>';
    $messageType = 'danger';
    unset($_SESSION['validation_errors']); 
}


$formData = $_SESSION['form_data'] ?? $categoria;
unset($_SESSION['form_data']); 

include __DIR__ . '/../includes/header.php'; 
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Editar Categoría: <?= htmlspecialchars($categoria['nombre_plantilla'] ?? 'N/A') ?></h2>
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
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form action="procesar_categoria.php" method="POST">
                            <input type="hidden" name="accion" value="editar">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($categoria['id']) ?>">

                            <div class="mb-3">
                                <label for="nombre_plantilla" class="form-label">Nombre de la Plantilla <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nombre_plantilla" name="nombre_plantilla" 
                                    value="<?= htmlspecialchars($formData['nombre_plantilla'] ?? '') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="categoria_edad" class="form-label">Categoría de Edad</label>
                                <input type="text" class="form-control" id="categoria_edad" name="categoria_edad" 
                                    value="<?= htmlspecialchars($formData['categoria_edad'] ?? '') ?>">
                                <div class="form-text">Ej: Juvenil, Infantil, Primer Equipo</div>
                            </div>

                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="3"><?= htmlspecialchars($formData['descripcion'] ?? '') ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="entrenador_principal_id" class="form-label">Entrenador Principal Asignado</label>
                                <select class="form-select" id="entrenador_principal_id" name="entrenador_principal_id">
                                    <option value="">-- Seleccionar Entrenador --</option>
                                    <?php foreach ($entrenadores_disponibles as $entrenador): ?>
                                        <option value="<?= htmlspecialchars($entrenador['id']) ?>"
                                            <?= ($formData['entrenador_principal_id'] ?? '') == $entrenador['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($entrenador['nombre_completo']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Si el entrenador no aparece, ya está asignado a otra plantilla activa.</div>
                            </div>

                            <div class="mb-3">
                                <label for="horario_entrenamiento_habitual" class="form-label">Horario Habitual de Entrenamiento</label>
                                <input type="text" class="form-control" id="horario_entrenamiento_habitual" name="horario_entrenamiento_habitual" 
                                    value="<?= htmlspecialchars($formData['horario_entrenamiento_habitual'] ?? '') ?>">
                            </div>

                            <div class="mb-3">
                                <label for="campo_entrenamiento_asignado" class="form-label">Campo de Entrenamiento Asignado</label>
                                <input type="text" class="form-control" id="campo_entrenamiento_asignado" name="campo_entrenamiento_asignado" 
                                    value="<?= htmlspecialchars($formData['campo_entrenamiento_asignado'] ?? '') ?>">
                            </div>

                            <div class="mb-3">
                                <label for="estado_plantilla" class="form-label">Estado de la Plantilla <span class="text-danger">*</span></label>
                                <select class="form-select" id="estado_plantilla" name="estado_plantilla" required>
                                    <option value="Activa" <?= ($formData['estado_plantilla'] ?? '') == 'Activa' ? 'selected' : '' ?>>Activa</option>
                                    <option value="Inactiva" <?= ($formData['estado_plantilla'] ?? '') == 'Inactiva' ? 'selected' : '' ?>>Inactiva</option>
                                    <option value="En Formación" <?= ($formData['estado_plantilla'] ?? '') == 'En Formación' ? 'selected' : '' ?>>En Formación</option>
                                </select>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="submit" class="btn btn-success"><i class="bi bi-save me-2"></i>Guardar Cambios</button>
                                <a href="index.php" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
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