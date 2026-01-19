<?php
session_start();

include __DIR__ . '/../../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php");
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$pageTitle = "Gestión de Miembros";
$activePage = "miembros";

$message = '';
$messageType = '';

if (isset($_GET['status'])) {
    if ($_GET['status'] == 'success_add') {
        $message = '¡Miembro agregado correctamente!';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'success_edit') {
        $message = '¡Miembro actualizado correctamente!';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'success_delete') {
        $message = '¡Miembro eliminado correctamente!';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'error') {
        $message = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'Ocurrió un error inesperado.';
        $messageType = 'error';
    }
}

$filtro_tipo_miembro = $_GET['filtro_tipo_miembro'] ?? '';
$filtro_plantilla_id = $_GET['filtro_plantilla_id'] ?? ''; 
$filtro_estado_miembro = $_GET['filtro_estado_miembro'] ?? '';
$buscar = $_GET['buscar'] ?? '';

$plantillas_para_filtro = [];
$stmt_plantillas_filtro = $conn->query("SELECT id, nombre_plantilla FROM plantillas ORDER BY nombre_plantilla");
if ($stmt_plantillas_filtro) {
    while ($row_plantilla = $stmt_plantillas_filtro->fetch_assoc()) {
        $plantillas_para_filtro[$row_plantilla['id']] = htmlspecialchars($row_plantilla['nombre_plantilla']);
    }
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
                <h2>Miembros del Club</h2>
                <a href="../../index.php" class="btn btn-outline-primary">Volver al panel</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> mb-4" role="alert">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <div class="action-buttons mb-4">
                <a href="crear.php" class="btn btn-success"><i class="bi bi-person-plus-fill"></i> Agregar Nuevo Miembro</a>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Lista de Miembros Registrados</h5>

                    <form method="GET" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="buscar" class="form-label visually-hidden">Buscar</label>
                                <input type="text" class="form-control" name="buscar" id="buscar" placeholder="Buscar por nombre, email o documento" value="<?= htmlspecialchars($buscar) ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="filtro_tipo_miembro" class="form-label visually-hidden">Tipo de Miembro</label>
                                <select class="form-select" name="filtro_tipo_miembro" id="filtro_tipo_miembro">
                                    <option value="">Todos los Tipos</option>
                                    <option value="Jugador" <?= ($filtro_tipo_miembro == 'Jugador') ? 'selected' : '' ?>>Jugador</option>
                                    <option value="Entrenador" <?= ($filtro_tipo_miembro == 'Entrenador') ? 'selected' : '' ?>>Entrenador</option>
                                    <option value="Directivo" <?= ($filtro_tipo_miembro == 'Directivo') ? 'selected' : '' ?>>Directivo</option>
                                    <option value="Socio/Aficionado" <?= ($filtro_tipo_miembro == 'Socio/Aficionado') ? 'selected' : '' ?>>Socio/Aficionado</option>
                                    <option value="Personal de Apoyo" <?= ($filtro_tipo_miembro == 'Personal de Apoyo') ? 'selected' : '' ?>>Personal de Apoyo</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filtro_plantilla_id" class="form-label visually-hidden">Plantilla</label>
                                <select class="form-select" name="filtro_plantilla_id" id="filtro_plantilla_id">
                                    <option value="">Todas las Plantillas</option>
                                    <?php foreach ($plantillas_para_filtro as $id => $nombre): ?>
                                        <option value="<?= $id ?>" <?= ((string)$filtro_plantilla_id === (string)$id) ? 'selected' : '' ?>>
                                            <?= $nombre ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="NULL" <?= ($filtro_plantilla_id === 'NULL') ? 'selected' : '' ?>>Sin Asignar</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="filtro_estado_miembro" class="form-label visually-hidden">Estado</label>
                                <select class="form-select" name="filtro_estado_miembro" id="filtro_estado_miembro">
                                    <option value="">Todos los Estados</option>
                                    <option value="Activo" <?= ($filtro_estado_miembro == 'Activo') ? 'selected' : '' ?>>Activo</option>
                                    <option value="Inactivo" <?= ($filtro_estado_miembro == 'Inactivo') ? 'selected' : '' ?>>Inactivo</option>
                                    <option value="Lesionado" <?= ($filtro_estado_miembro == 'Lesionado') ? 'selected' : '' ?>>Lesionado</option>
                                    <option value="Baja Temporal" <?= ($filtro_estado_miembro == 'Baja Temporal') ? 'selected' : '' ?>>Baja Temporal</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel-fill"></i> Aplicar Filtros</button>
                                <a href="index.php" class="btn btn-outline-secondary mt-2 w-100">Limpiar Filtros</a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Teléfono</th>
                                    <th>Documento</th>
                                    <th>Fecha Nac.</th>
                                    <th>Tipo Miembro</th>
                                    <th>Plantilla Asignada</th> <th>Dorsal</th>
                                    <th>Posición</th>
                                    <th>Estado</th>
                                    <th>Ingreso</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $condiciones = []; 
                                $params = []; 
                                $param_types = ''; 

                                $sql = "SELECT m.id, m.nombre_completo, m.email, m.telefono, m.documento_identidad, 
                                               m.fecha_nacimiento, m.tipo_miembro, m.dorsal, m.posicion, 
                                               m.estado_miembro, m.fecha_ingreso, p.nombre_plantilla 
                                        FROM miembros m
                                        LEFT JOIN plantillas p ON m.plantilla_id = p.id";

                                if (!empty($buscar)) {
                                    $condiciones[] = "(m.nombre_completo LIKE ? OR m.email LIKE ? OR m.documento_identidad LIKE ?)";
                                    $params[] = '%' . $buscar . '%';
                                    $params[] = '%' . $buscar . '%';
                                    $params[] = '%' . $buscar . '%';
                                    $param_types .= 'sss';
                                }

                                if (!empty($filtro_tipo_miembro)) {
                                    $condiciones[] = "m.tipo_miembro = ?";
                                    $params[] = $filtro_tipo_miembro;
                                    $param_types .= 's';
                                }

                                if ($filtro_plantilla_id !== '') {
                                    if ($filtro_plantilla_id === 'NULL') {
                                        $condiciones[] = "m.plantilla_id IS NULL";
                                    } else {
                                        $condiciones[] = "m.plantilla_id = ?";
                                        $params[] = $filtro_plantilla_id;
                                        $param_types .= 'i';
                                    }
                                }

                                if (!empty($filtro_estado_miembro)) {
                                    $condiciones[] = "m.estado_miembro = ?";
                                    $params[] = $filtro_estado_miembro;
                                    $param_types .= 's';
                                }

                                if (count($condiciones) > 0) {
                                    $sql .= " WHERE " . implode(' AND ', $condiciones);
                                }
                                $sql .= " ORDER BY m.fecha_ingreso DESC";

                                $stmt = $conn->prepare($sql);

                                if ($stmt === false) {
                                    error_log("Error en la preparación de la consulta SQL para filtros: " . $conn->error);
                                    echo '<tr><td colspan="12" class="text-center text-danger">Error interno al preparar la consulta.</td></tr>';
                                } else {
                                    if (count($params) > 0) {
                                        $bind_params = array_merge([$param_types], $params);
                                        call_user_func_array([$stmt, 'bind_param'], refValues($bind_params));
                                    }

                                    $stmt->execute();
                                    $result = $stmt->get_result();

                                    if ($result && $result->num_rows > 0):
                                        while($row = $result->fetch_assoc()):
                                ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['nombre_completo']) ?></td>
                                            <td><?= htmlspecialchars($row['email']) ?></td>
                                            <td><?= htmlspecialchars($row['telefono']) ?></td>
                                            <td><?= htmlspecialchars($row['documento_identidad'] ?: 'N/A') ?></td>
                                            <td><?= $row['fecha_nacimiento'] ? date('d/m/Y', strtotime($row['fecha_nacimiento'])) : 'N/A' ?></td>
                                            <td>
                                                <?php
                                                $badgeClass = match($row['tipo_miembro']) {
                                                    'Jugador' => 'badge bg-info text-dark',
                                                    'Entrenador' => 'badge bg-success',
                                                    'Directivo' => 'badge bg-primary',
                                                    'Socio/Aficionado' => 'badge bg-secondary',
                                                    'Personal de Apoyo' => 'badge bg-warning text-dark',
                                                    default => 'badge bg-light text-dark'
                                                };
                                                ?>
                                                <span class="<?= $badgeClass ?>"><?= htmlspecialchars($row['tipo_miembro']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($row['nombre_plantilla'] ?: 'Sin Asignar') ?></td>
                                            <td><?= htmlspecialchars($row['dorsal'] ?: 'N/A') ?></td>
                                            <td><?= htmlspecialchars($row['posicion'] ?: 'N/A') ?></td>
                                            <td>
                                                <?php
                                                $statusBadgeClass = match($row['estado_miembro']) {
                                                    'Activo' => 'badge bg-success',
                                                    'Inactivo' => 'badge bg-danger',
                                                    'Lesionado' => 'badge bg-warning text-dark',
                                                    'Baja Temporal' => 'badge bg-secondary',
                                                    default => 'badge bg-light text-dark'
                                                };
                                                ?>
                                                <span class="<?= $statusBadgeClass ?>"><?= htmlspecialchars($row['estado_miembro']) ?></span>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($row['fecha_ingreso'])) ?></td>
                                            <td class="d-flex gap-2">
                                                <a href="editar.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                                                <a href="procesar.php?id=<?= $row['id'] ?>&accion=eliminar" class="btn btn-danger btn-sm" onclick="return confirm('¿Estás seguro de eliminar este miembro?');">Eliminar</a>
                                            </td>
                                        </tr>
                                <?php
                                        endwhile;
                                    else:
                                ?>
                                    <tr>
                                        <td colspan="12" class="text-center">No se encontraron miembros con los filtros aplicados.</td>
                                    </tr>
                                <?php endif;
                                    $stmt->close();
                                } 
                                ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>

        </section>
    </main>
</div>

<?php
include __DIR__ . '/../includes/footer.php';

function refValues($arr){
    if (strnatcmp(phpversion(),'5.3') >= 0) 
    {
        $refs = array();
        foreach($arr as $key => $value)
            $refs[$key] = &$arr[$key];
        return $refs;
    }
    return $arr;
}
?>