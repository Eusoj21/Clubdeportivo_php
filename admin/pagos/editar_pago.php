<?php
session_start();

include __DIR__ . '/../../config/conexion.php';

if (!isset($conn) || $conn->connect_error) {
    error_log("Error: La conexión a la base de datos no se pudo establecer en editar_pago.php. " . ($conn->connect_error ?? ''));
    $_SESSION['status_message'] = "Error interno del servidor: No se pudo conectar a la base de datos.";
    $_SESSION['status_type'] = "danger";
    header("Location: ../index.php"); 
    exit();
}

if (!isset($_SESSION['user_id'])) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    header("Location: ../../login.php");
    exit();
}

$username_log = $_SESSION['username'] ?? 'Desconocido';

$pageTitle = "Editar Pago";
$activePage = "pagos";

$message = $_SESSION['status_message'] ?? '';
$messageType = $_SESSION['status_type'] ?? '';
unset($_SESSION['status_message']); 
unset($_SESSION['status_type']); 

$pago_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$pago_id) {
    $_SESSION['status_message'] = "ID de pago no especificado o inválido.";
    $_SESSION['status_type'] = "danger";
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
    header("Location: index.php"); 
    exit();
}

$pago = null;
if (isset($_SESSION['form_data'])) {
    $pago = $_SESSION['form_data'];
    unset($_SESSION['form_data']); 
    $pago['id'] = $pago_id; 
} else {
    $stmt_get_pago = $conn->prepare("SELECT id, miembro_id, concepto, monto, fecha_pago, metodo_pago, referencia, estado, notas_adicionales FROM pagos WHERE id = ?");
    if ($stmt_get_pago) {
        $stmt_get_pago->bind_param("i", $pago_id);
        $stmt_get_pago->execute();
        $result_get_pago = $stmt_get_pago->get_result();
        if ($result_get_pago->num_rows === 1) {
            $pago = $result_get_pago->fetch_assoc();
        } else {
            $_SESSION['status_message'] = "Pago no encontrado.";
            $_SESSION['status_type'] = "danger";
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
            header("Location: index.php"); 
            exit();
        }
        $stmt_get_pago->close();
    } else {
        error_log("Error en la preparación de la consulta para obtener pago: " . $conn->error);
        $_SESSION['status_message'] = "Error interno del sistema al cargar el pago para edición.";
        $_SESSION['status_type'] = "danger";
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
        header("Location: index.php"); 
        exit();
    }
}


$miembros = [];
$sqlMiembros = "SELECT id, nombre_completo FROM miembros ORDER BY nombre_completo ASC";
$resultMiembros = $conn->query($sqlMiembros);
if ($resultMiembros) {
    while ($rowMiembro = $resultMiembros->fetch_assoc()) {
        $miembros[] = $rowMiembro;
    }
} else {
    error_log("Error al cargar miembros: " . $conn->error);
    $message = "Error al cargar la lista de miembros. Por favor, inténtelo de nuevo.";
    $messageType = 'danger';
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $miembro_id = filter_input(INPUT_POST, 'miembro_id', FILTER_VALIDATE_INT);
    $concepto = trim($_POST['concepto'] ?? '');
    $monto = filter_input(INPUT_POST, 'monto', FILTER_VALIDATE_FLOAT);
    $fecha_pago = trim($_POST['fecha_pago'] ?? '');
    $metodo_pago = trim($_POST['metodo_pago'] ?? '');
    $referencia = trim($_POST['referencia'] ?? '');
    $estado = trim($_POST['estado'] ?? '');
    $notas_adicionales = trim($_POST['notas_adicionales'] ?? ''); 

    $errors = [];

    if (!$miembro_id || $miembro_id <= 0) {
        $errors[] = "Por favor, seleccione un miembro válido.";
    } else {
        $sqlCheckMiembro = "SELECT id FROM miembros WHERE id = ?";
        $stmtCheckMiembro = $conn->prepare($sqlCheckMiembro);
        if ($stmtCheckMiembro) {
            $stmtCheckMiembro->bind_param("i", $miembro_id);
            $stmtCheckMiembro->execute();
            $stmtCheckMiembro->store_result();
            if ($stmtCheckMiembro->num_rows === 0) {
                $errors[] = "El miembro seleccionado no existe.";
            }
            $stmtCheckMiembro->close();
        } else {
            error_log("Error al preparar la consulta de verificación de miembro (edición): " . $conn->error);
            $errors[] = "Error interno del servidor al verificar el miembro.";
        }
    }

    if (empty($concepto)) {
        $errors[] = "El concepto del pago es obligatorio.";
    }
    $conceptosPermitidos = ['Cuota Mensual', 'Inscripción Torneo', 'Uniformes/Equipamiento', 'Actividad Especial', 'Sanción/Multa', 'Otro'];
    if (!in_array($concepto, $conceptosPermitidos)) {
        $errors[] = "El concepto de pago no es válido.";
    }

    if ($monto === false || $monto <= 0) {
        $errors[] = "El monto debe ser un número positivo válido.";
    }

    if (empty($fecha_pago)) {
        $errors[] = "La fecha de pago es obligatoria.";
    } elseif (!DateTime::createFromFormat('Y-m-d', $fecha_pago)) {
        $errors[] = "La fecha de pago no tiene un formato válido (YYYY-MM-DD).";
    } elseif (new DateTime($fecha_pago) > new DateTime()) {
        $errors[] = "La fecha de pago no puede ser en el futuro.";
    }

    if (empty($metodo_pago)) {
        $errors[] = "El método de pago es obligatorio.";
    }
    $metodosPermitidos = ['Efectivo', 'Transferencia Bancaria', 'Tarjeta de Crédito/Débito', 'Otro'];
    if (!in_array($metodo_pago, $metodosPermitidos)) {
        $errors[] = "El método de pago no es válido.";
    }

    if (!empty($referencia) && strlen($referencia) > 100) {
        $errors[] = "La referencia/comprobante no puede exceder los 100 caracteres.";
    }

    if (empty($estado)) {
        $errors[] = "El estado del pago es obligatorio.";
    }
    $estadosPermitidos = ['Completado', 'Pendiente', 'Atrasado', 'Anulado'];
    if (!in_array($estado, $estadosPermitidos)) {
        $errors[] = "El estado del pago no es válido.";
    }

    if (!empty($notas_adicionales) && strlen($notas_adicionales) > 500) {
        $errors[] = "Las notas adicionales no pueden exceder los 500 caracteres.";
    }


    if (!empty($errors)) {
        $_SESSION['status_message'] = implode('<br>', $errors);
        $_SESSION['status_type'] = 'danger';
        
        $_SESSION['form_data'] = $_POST;
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
        header("Location: editar_pago.php?id=" . $pago_id); 
        exit();
    } else {
        
        $editado_por = $_SESSION['username']; 

        $sqlUpdate = "UPDATE pagos SET miembro_id = ?, concepto = ?, monto = ?, fecha_pago = ?, metodo_pago = ?, referencia = ?, estado = ?, notas_adicionales = ?, registrado_por = ? WHERE id = ?";
        
        $stmt = $conn->prepare($sqlUpdate);

        if ($stmt === false) {
            error_log("Error en la preparación de la consulta de actualización de pago: " . $conn->error);
            $_SESSION['status_message'] = "Error interno del sistema al preparar la actualización del pago.";
            $_SESSION['status_type'] = "danger";
            $_SESSION['form_data'] = $_POST; 
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
            header("Location: editar_pago.php?id=" . $pago_id);
            exit();
        }

        $stmt->bind_param("isdssssssi", $miembro_id, $concepto, $monto, $fecha_pago, $metodo_pago, $referencia, $estado, $notas_adicionales, $editado_por, $pago_id);

        if ($stmt->execute()) {
            $nombre_miembro_log = 'Desconocido';
            foreach ($miembros as $m) {
                if ($m['id'] == $miembro_id) {
                    $nombre_miembro_log = $m['nombre_completo'];
                    break;
                }
            }
            $accion_log = "Actualizó el pago (ID: " . $pago_id . ") para el miembro: " . htmlspecialchars($nombre_miembro_log) . " por concepto de: " . htmlspecialchars($concepto) . " con monto: $" . number_format($monto, 2);
            
            $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
            $stmtLog = $conn->prepare($sqlLog);
            if ($stmtLog) {
                $stmtLog->bind_param("ss", $username_log, $accion_log);
                $stmtLog->execute();
                $stmtLog->close();
            } else {
                error_log("Error en la preparación de la consulta de actividad de edición de pago: " . $conn->error);
            }

            $_SESSION['status_message'] = "Pago (ID: " . $pago_id . ") actualizado exitosamente.";
            $_SESSION['status_type'] = "success";
            
            $stmt->close();
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
            header("Location: index.php?status=success_edit"); 
            exit();
        } else {
            error_log("Error al ejecutar la actualización del pago: " . $stmt->error);
            $_SESSION['status_message'] = "Error al actualizar el pago: " . htmlspecialchars($stmt->error);
            $_SESSION['status_type'] = "danger";
            $_SESSION['form_data'] = $_POST; 
            $stmt->close();
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
            header("Location: editar_pago.php?id=" . $pago_id);
            exit();
        }
    }
}

if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Editar Pago #<?= htmlspecialchars($pago['id'] ?? '') ?></h2>
                <a href="index.php" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a Pagos
                </a>
            </div>

            <?php if ($message):  ?>
                <div class="alert alert-<?= $messageType ?> mb-4 alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title mb-3">Editar Detalles del Pago</h5>
                    <form method="post" novalidate>
                        <input type="hidden" name="id" value="<?= htmlspecialchars($pago['id'] ?? '') ?>">

                        <div class="mb-3">
                            <label for="miembro_id" class="form-label">Miembro:</label>
                            <select class="form-select" id="miembro_id" name="miembro_id" required>
                                <option value="">Seleccione un miembro</option>
                                <?php foreach ($miembros as $miembro): ?>
                                    <option value="<?= htmlspecialchars($miembro['id']) ?>"
                                        <?= (isset($pago['miembro_id']) && $pago['miembro_id'] == $miembro['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($miembro['nombre_completo']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="concepto" class="form-label">Concepto del Pago:</label>
                            <select class="form-select" id="concepto" name="concepto" required>
                                <option value="">Seleccione un concepto</option>
                                <option value="Cuota Mensual" <?= (isset($pago['concepto']) && $pago['concepto'] == 'Cuota Mensual') ? 'selected' : '' ?>>Cuota Mensual</option>
                                <option value="Inscripción Torneo" <?= (isset($pago['concepto']) && $pago['concepto'] == 'Inscripción Torneo') ? 'selected' : '' ?>>Inscripción Torneo</option>
                                <option value="Uniformes/Equipamiento" <?= (isset($pago['concepto']) && $pago['concepto'] == 'Uniformes/Equipamiento') ? 'selected' : '' ?>>Uniformes/Equipamiento</option>
                                <option value="Actividad Especial" <?= (isset($pago['concepto']) && $pago['concepto'] == 'Actividad Especial') ? 'selected' : '' ?>>Actividad Especial</option>
                                <option value="Sanción/Multa" <?= (isset($pago['concepto']) && $pago['concepto'] == 'Sanción/Multa') ? 'selected' : '' ?>>Sanción/Multa</option>
                                <option value="Otro" <?= (isset($pago['concepto']) && $pago['concepto'] == 'Otro') ? 'selected' : '' ?>>Otro</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="monto" class="form-label">Monto ($):</label>
                            <input type="number" class="form-control" id="monto" name="monto" step="0.01" min="0.01" required value="<?= htmlspecialchars($pago['monto'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="fecha_pago" class="form-label">Fecha de Pago:</label>
                            <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" required value="<?= htmlspecialchars($pago['fecha_pago'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="metodo_pago" class="form-label">Método de Pago:</label>
                            <select class="form-select" id="metodo_pago" name="metodo_pago" required>
                                <option value="">Seleccione un método</option>
                                <option value="Efectivo" <?= (isset($pago['metodo_pago']) && $pago['metodo_pago'] == 'Efectivo') ? 'selected' : '' ?>>Efectivo</option>
                                <option value="Transferencia Bancaria" <?= (isset($pago['metodo_pago']) && $pago['metodo_pago'] == 'Transferencia Bancaria') ? 'selected' : '' ?>>Transferencia Bancaria</option>
                                <option value="Tarjeta de Crédito/Débito" <?= (isset($pago['metodo_pago']) && $pago['metodo_pago'] == 'Tarjeta de Crédito/Débito') ? 'selected' : '' ?>>Tarjeta de Crédito/Débito</option>
                                <option value="Otro" <?= (isset($pago['metodo_pago']) && $pago['metodo_pago'] == 'Otro') ? 'selected' : '' ?>>Otro</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="referencia" class="form-label">Referencia/Comprobante (Opcional):</label>
                            <input type="text" class="form-control" id="referencia" name="referencia" value="<?= htmlspecialchars($pago['referencia'] ?? '') ?>" placeholder="Ej: No. Transacción, Código Recibo">
                        </div>

                        <div class="mb-3">
                            <label for="estado" class="form-label">Estado del Pago:</label>
                            <select class="form-select" id="estado" name="estado" required>
                                <option value="">Seleccione un estado</option>
                                <option value="Completado" <?= (isset($pago['estado']) && $pago['estado'] == 'Completado') ? 'selected' : '' ?>>Completado</option>
                                <option value="Pendiente" <?= (isset($pago['estado']) && $pago['estado'] == 'Pendiente') ? 'selected' : '' ?>>Pendiente</option>
                                <option value="Atrasado" <?= (isset($pago['estado']) && $pago['estado'] == 'Atrasado') ? 'selected' : '' ?>>Atrasado</option>
                                <option value="Anulado" <?= (isset($pago['estado']) && $pago['estado'] == 'Anulado') ? 'selected' : '' ?>>Anulado</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="notas_adicionales" class="form-label">Notas Adicionales (Opcional):</label>
                            <textarea class="form-control" id="notas_adicionales" name="notas_adicionales" rows="3"><?= htmlspecialchars($pago['notas_adicionales'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-arrow-up-circle me-2"></i>Actualizar Pago
                        </button>
                    </form>
                </div>
            </div>

        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>