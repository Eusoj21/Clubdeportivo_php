<?php
session_start();
include __DIR__ . '/../../config/conexion.php'; 
require_once(__DIR__ . '/eventos.php'); 

if (!isset($_SESSION['user_id'])) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
    header("Location: ../../login.php");
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$activePage = 'eventos';
$pageTitle = 'Editar Evento'; 

$status_message = $_SESSION['status_message'] ?? '';
$status_type = $_SESSION['status_type'] ?? '';
$formData = $_SESSION['form_data'] ?? [];

unset($_SESSION['status_message']);
unset($_SESSION['status_type']);
unset($_SESSION['form_data']); 

$id_evento_url = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$evento = null;

if ($id_evento_url === null || $id_evento_url === false) {
    $_SESSION['status_message'] = "ID de evento no especificado o inválido para editar.";
    $_SESSION['status_type'] = "danger";
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
    header("Location: index.php");
    exit();
}

if (empty($formData)) {
    $evento = obtenerEventoPorId($conn, $id_evento_url); 
    if (!$evento) {
        $_SESSION['status_message'] = "El evento con ID '{$id_evento_url}' no fue encontrado.";
        $_SESSION['status_type'] = "danger";
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
        header("Location: index.php");
        exit();
    }
    $formData = $evento; 
}


$plantillas_categorias = []; 
if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $sql_categorias = "SELECT DISTINCT nombre_plantilla FROM plantillas ORDER BY nombre_plantilla ASC"; 

    $stmt_categorias = $conn->prepare($sql_categorias);
    if ($stmt_categorias) {
        $stmt_categorias->execute();
        $resultado_categorias = $stmt_categorias->get_result();
        while ($row = $resultado_categorias->fetch_assoc()) {
            $plantillas_categorias[] = htmlspecialchars($row['nombre_plantilla']); 
        }
        $stmt_categorias->close();
    } else {
        error_log("Error al preparar la consulta de categorías de plantillas en editar.php: " . $conn->error);
        $status_message = "Error al cargar las categorías de plantillas. Por favor, intente de nuevo.";
        $status_type = "danger";
    }
} else {
    error_log("Error de conexión a la base de datos al intentar cargar categorías de plantillas en editar.php.");
    $status_message = "Error de conexión a la base de datos al cargar categorías. Verifique la conexión.";
    $status_type = "danger";
}

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">
            <h2>Editar Evento: <?= htmlspecialchars($formData['nombre'] ?? 'N/A') ?></h2>

            <?php if (!empty($status_message)): ?>
                <div class="alert alert-<?= htmlspecialchars($status_type) ?> alert-dismissible fade show" role="alert">
                    <?= $status_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="eventos.php" method="POST" class="form-modern">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" value="<?= htmlspecialchars($formData['id'] ?? $id_evento_url) ?>">

                <div class="form-group">
                    <label for="nombre">Nombre del Evento:</label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($formData['nombre'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion" rows="4"><?= htmlspecialchars($formData['descripcion'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="fecha_inicio">Fecha de Inicio:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?= htmlspecialchars($formData['fecha_inicio'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="fecha_fin">Fecha de Fin (Opcional):</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" value="<?= htmlspecialchars($formData['fecha_fin'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="hora_inicio">Hora de Inicio (Opcional):</label>
                    <input type="time" id="hora_inicio" name="hora_inicio" value="<?= htmlspecialchars($formData['hora_inicio'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="hora_fin">Hora de Fin (Opcional):</label>
                    <input type="time" id="hora_fin" name="hora_fin" value="<?= htmlspecialchars($formData['hora_fin'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="tipo_evento">Tipo de Evento:</label>
                    <select id="tipo_evento" name="tipo_evento" required>
                        <option value="">Selecciona un tipo</option>
                        <option value="Partido" <?= (isset($formData['tipo_evento']) && $formData['tipo_evento'] == 'Partido') ? 'selected' : '' ?>>Partido</option>
                        <option value="Entrenamiento" <?= (isset($formData['tipo_evento']) && $formData['tipo_evento'] == 'Entrenamiento') ? 'selected' : '' ?>>Entrenamiento</option>
                        <option value="Reunión" <?= (isset($formData['tipo_evento']) && $formData['tipo_evento'] == 'Reunión') ? 'selected' : '' ?>>Reunión</option>
                        <option value="Torneo" <?= (isset($formData['tipo_evento']) && $formData['tipo_evento'] == 'Torneo') ? 'selected' : '' ?>>Torneo</option>
                        <option value="Actividad Social" <?= (isset($formData['tipo_evento']) && $formData['tipo_evento'] == 'Actividad Social') ? 'selected' : '' ?>>Actividad Social</option>
                        <option value="Otro" <?= (isset($formData['tipo_evento']) && $formData['tipo_evento'] == 'Otro') ? 'selected' : '' ?>>Otro</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="categoria">Categoría (Opcional):</label>
                    <select id="categoria" name="categoria">
                        <option value="">N/A o Selecciona una categoría</option>
                        <?php foreach ($plantillas_categorias as $categoria_valor): ?>
                            <option value="<?= $categoria_valor ?>" <?= (isset($formData['categoria']) && $formData['categoria'] == $categoria_valor) ? 'selected' : '' ?>>
                                <?= $categoria_valor ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="estado">Estado del Evento:</label>
                    <select id="estado" name="estado" required>
                        <option value="">Selecciona un estado</option>
                        <option value="Programado" <?= (isset($formData['estado']) && $formData['estado'] == 'Programado') ? 'selected' : '' ?>>Programado</option>
                        <option value="En Curso" <?= (isset($formData['estado']) && $formData['estado'] == 'En Curso') ? 'selected' : '' ?>>En Curso</option>
                        <option value="Finalizado" <?= (isset($formData['estado']) && $formData['estado'] == 'Finalizado') ? 'selected' : '' ?>>Finalizado</option>
                        <option value="Cancelado" <?= (isset($formData['estado']) && $formData['estado'] == 'Cancelado') ? 'selected' : '' ?>>Cancelado</option>
                        <option value="Pospuesto" <?= (isset($formData['estado']) && $formData['estado'] == 'Pospuesto') ? 'selected' : '' ?>>Pospuesto</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="lugar">Lugar del Evento:</label>
                    <select id="lugar" name="lugar" required>
                        <option value="">Selecciona un lugar</option>
                        <option value="Cancha Principal del Club" <?= (isset($formData['lugar']) && $formData['lugar'] == 'Cancha Principal del Club') ? 'selected' : '' ?>>Cancha Principal del Club</option>
                        <option value="Estadio Nacional Jorge 'Mágico' González" <?= (isset($formData['lugar']) && $formData['lugar'] == "Estadio Nacional Jorge 'Mágico' González") ? 'selected' : '' ?>>Estadio Nacional Jorge 'Mágico' González</option>
                        <option value="Gimnasio Nacional Adolfo Pineda" <?= (isset($formData['lugar']) && $formData['lugar'] == 'Gimnasio Nacional Adolfo Pineda') ? 'selected' : '' ?>>Gimnasio Nacional Adolfo Pineda</option>
                        <option value="Otro Lugar Externo (Especificar en descripción)" <?= (isset($formData['lugar']) && $formData['lugar'] == 'Otro Lugar Externo (Especificar en descripción)') ? 'selected' : '' ?>>Otro Lugar Externo (Especificar en descripción)</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Actualizar Evento</button>
                <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left-circle"></i> Volver a la Lista</a>
            </form>
        </section>
    </main>
</div>

<?php
if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}
include __DIR__ . '/../includes/footer.php';
?>