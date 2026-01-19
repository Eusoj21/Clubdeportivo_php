<?php
session_start();

include __DIR__ . '/../../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php");
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Agregar Nuevo Miembro";
$activePage = "miembros";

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

$plantillas = [];
$stmt_plantillas = $conn->prepare("SELECT id, nombre_plantilla FROM plantillas ORDER BY nombre_plantilla");
if ($stmt_plantillas) {
    $stmt_plantillas->execute();
    $result_plantillas = $stmt_plantillas->get_result();
    while ($row = $result_plantillas->fetch_assoc()) {
        $plantillas[] = $row;
    }
    $stmt_plantillas->close();
} else {
    error_log("Error al cargar plantillas en crear.php: " . $conn->error);
    $validationErrors[] = "Error interno al cargar las plantillas disponibles.";
}

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Agregar Nuevo Miembro</h2>
                <a href="index.php" class="btn btn-outline-secondary">Volver a la Lista de Miembros</a>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <?php if (!empty($validationErrors)) : ?>
                        <div class="alert alert-danger" role="alert">
                            <ul>
                                <?php foreach ($validationErrors as $error) : ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="procesar.php" method="POST" novalidate>
                        <input type="hidden" name="accion" value="agregar">

                        <div class="mb-3">
                            <label for="nombre_completo" class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" value="<?= htmlspecialchars($formData['nombre_completo'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($formData['email'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="text" class="form-control" id="telefono" name="telefono" value="<?= htmlspecialchars($formData['telefono'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="documento_identidad" class="form-label">Documento de Identidad (DNI/NIE/Cédula)</label>
                            <input type="text" class="form-control" id="documento_identidad" name="documento_identidad" value="<?= htmlspecialchars($formData['documento_identidad'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento</label>
                            <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" value="<?= htmlspecialchars($formData['fecha_nacimiento'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="tipo_miembro" class="form-label">Tipo de Miembro</label>
                            <select class="form-select" id="tipo_miembro" name="tipo_miembro" required>
                                <option value="">Seleccione un tipo de miembro</option>
                                <option value="Jugador" <?= (isset($formData['tipo_miembro']) && $formData['tipo_miembro'] == 'Jugador') ? 'selected' : '' ?>>Jugador</option>
                                <option value="Entrenador" <?= (isset($formData['tipo_miembro']) && $formData['tipo_miembro'] == 'Entrenador') ? 'selected' : '' ?>>Entrenador</option>
                                <option value="Directivo" <?= (isset($formData['tipo_miembro']) && $formData['tipo_miembro'] == 'Directivo') ? 'selected' : '' ?>>Directivo</option>
                                <option value="Socio/Aficionado" <?= (isset($formData['tipo_miembro']) && $formData['tipo_miembro'] == 'Socio/Aficionado') ? 'selected' : '' ?>>Socio/Aficionado</option>
                                <option value="Personal de Apoyo" <?= (isset($formData['tipo_miembro']) && $formData['tipo_miembro'] == 'Personal de Apoyo') ? 'selected' : '' ?>>Personal de Apoyo</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="plantilla_id" class="form-label">Plantilla Asignada</label>
                            <select class="form-select" id="plantilla_id" name="plantilla_id">
                                <option value="">Sin Plantilla (Opcional)</option>
                                <?php foreach ($plantillas as $plantilla) : ?>
                                    <option value="<?= htmlspecialchars($plantilla['id']) ?>" <?= (isset($formData['plantilla_id']) && $formData['plantilla_id'] == $plantilla['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($plantilla['nombre_plantilla']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Asigna este miembro a una plantilla específica.</small>
                        </div>


                        <div class="mb-3">
                            <label for="dorsal" class="form-label">Dorsal (solo para jugadores)</label>
                            <input type="number" class="form-control" id="dorsal" name="dorsal" value="<?= htmlspecialchars($formData['dorsal'] ?? '') ?>" placeholder="Opcional">
                        </div>
                        <div class="mb-3">
                            <label for="posicion" class="form-label">Posición de Juego (solo para jugadores)</label>
                            <select class="form-select" id="posicion" name="posicion">
                                <option value="">Seleccione una posición (Opcional)</option>
                                <option value="Portero" <?= (isset($formData['posicion']) && $formData['posicion'] == 'Portero') ? 'selected' : '' ?>>Portero</option>
                                <option value="Defensa" <?= (isset($formData['posicion']) && $formData['posicion'] == 'Defensa') ? 'selected' : '' ?>>Defensa</option>
                                <option value="Centrocampista" <?= (isset($formData['posicion']) && $formData['posicion'] == 'Centrocampista') ? 'selected' : '' ?>>Centrocampista</option>
                                <option value="Delantero" <?= (isset($formData['posicion']) && $formData['posicion'] == 'Delantero') ? 'selected' : '' ?>>Delantero</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="estado_miembro" class="form-label">Estado del Miembro</label>
                            <select class="form-select" id="estado_miembro" name="estado_miembro" required>
                                <option value="Activo" <?= (isset($formData['estado_miembro']) && $formData['estado_miembro'] == 'Activo') ? 'selected' : '' ?>>Activo</option>
                                <option value="Inactivo" <?= (isset($formData['estado_miembro']) && $formData['estado_miembro'] == 'Inactivo') ? 'selected' : '' ?>>Inactivo</option>
                                <option value="Lesionado" <?= (isset($formData['estado_miembro']) && $formData['estado_miembro'] == 'Lesionado') ? 'selected' : '' ?>>Lesionado</option>
                                <option value="Baja Temporal" <?= (isset($formData['estado_miembro']) && $formData['estado_miembro'] == 'Baja Temporal') ? 'selected' : '' ?>>Baja Temporal</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="fecha_ingreso" class="form-label">Fecha de ingreso</label>
                            <input type="date" class="form-control" id="fecha_ingreso" name="fecha_ingreso" value="<?= htmlspecialchars($formData['fecha_ingreso'] ?? '') ?>" required>
                        </div>

                        <button type="submit" class="btn btn-success w-100"><i class="bi bi-save"></i> Guardar Miembro</button>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>