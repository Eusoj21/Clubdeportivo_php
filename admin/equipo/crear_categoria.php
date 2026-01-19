<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php");
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Crear Nueva Categoría de Equipo";
$activePage = "equipo";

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

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-folder-plus me-2"></i><?= htmlspecialchars($pageTitle) ?></h2>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a Categorías
                </a>
            </div>

            <?php if (!empty($validationErrors)): ?>
                <div class="alert alert-danger mb-4" role="alert">
                    <h5 class="alert-heading">Errores de Validación:</h5>
                    <ul>
                        <?php foreach ($validationErrors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Formulario para Nueva Categoría</h5>
                </div>
                <div class="card-body">
                    <form action="procesar_categoria.php" method="POST">
                        <input type="hidden" name="accion" value="crear">

                        <div class="mb-3">
                            <label for="nombre_plantilla" class="form-label">Nombre de la Categoría <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nombre_plantilla" name="nombre_plantilla" 
                                value="<?= htmlspecialchars($formData['nombre_plantilla'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoria_edad" class="form-label">Categoría de Edad <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="categoria_edad" name="categoria_edad" 
                                value="<?= htmlspecialchars($formData['categoria_edad'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción (Opcional)</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3"><?= htmlspecialchars($formData['descripcion'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="horario_entrenamiento_habitual" class="form-label">Horario de Entrenamiento (Opcional)</label>
                            <input type="text" class="form-control" id="horario_entrenamiento_habitual" name="horario_entrenamiento_habitual" 
                                value="<?= htmlspecialchars($formData['horario_entrenamiento_habitual'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="campo_entrenamiento_asignado" class="form-label">Campo de Entrenamiento Asignado (Opcional)</label>
                            <input type="text" class="form-control" id="campo_entrenamiento_asignado" name="campo_entrenamiento_asignado" 
                                value="<?= htmlspecialchars($formData['campo_entrenamiento_asignado'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="estado_plantilla" class="form-label">Estado de la Plantilla <span class="text-danger">*</span></label>
                            <select class="form-select" id="estado_plantilla" name="estado_plantilla" required>
                                <option value="">Selecciona un estado</option>
                                <option value="Activa" <?= (isset($formData['estado_plantilla']) && $formData['estado_plantilla'] == 'Activa') ? 'selected' : '' ?>>Activa</option>
                                <option value="Inactiva" <?= (isset($formData['estado_plantilla']) && $formData['estado_plantilla'] == 'Inactiva') ? 'selected' : '' ?>>Inactiva</option>
                                <option value="En Formación" <?= (isset($formData['estado_plantilla']) && $formData['estado_plantilla'] == 'En Formación') ? 'selected' : '' ?>>En Formación</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-plus-circle me-2"></i>Crear Categoría
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close(); 
}



include __DIR__ . '/../includes/footer.php';
?>