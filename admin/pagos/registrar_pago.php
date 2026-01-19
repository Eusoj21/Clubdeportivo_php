<?php
session_start();

include __DIR__ . '/../../config/conexion.php';

if (!isset($conn) || $conn->connect_error) {
    error_log("Error: La conexión a la base de datos no se pudo establecer en registrar_pago.php. " . ($conn->connect_error ?? ''));
    $_SESSION['status_message'] = "Error interno del servidor: No se pudo conectar a la base de datos.";
    $_SESSION['status_type'] = "danger";
    header("Location: index.php"); 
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

$formData = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']); 

$message = $_SESSION['status_message'] ?? '';
$messageType = $_SESSION['status_type'] ?? '';
unset($_SESSION['status_message']); 
unset($_SESSION['status_type']); 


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
    $estado = 'Pendiente'; 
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
            error_log("Error al preparar la consulta de verificación de miembro: " . $conn->error);
            $errors[] = "Error interno del servidor al verificar el miembro.";
        }
    }

    // Validar concepto
    if (empty($concepto)) {
        $errors[] = "El concepto del pago es obligatorio.";
    }
    $conceptosPermitidos = ['Cuota Mensual', 'Inscripción Torneo', 'Uniformes/Equipamiento', 'Actividad Especial', 'Sanción/Multa', 'Otro'];
    if (!in_array($concepto, $conceptosPermitidos)) {
        $errors[] = "El concepto de pago no es válido.";
    }

    // Validar monto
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

    if (!empty($notas_adicionales) && strlen($notas_adicionales) > 500) {
        $errors[] = "Las notas adicionales no pueden exceder los 500 caracteres.";
    }


    if (!empty($errors)) {
        $_SESSION['status_message'] = implode('<br>', $errors);
        $_SESSION['status_type'] = 'danger';
        $_SESSION['form_data'] = $_POST; 
        header("Location: registrar_pago.php"); 
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
        exit();
    } else {
        $registrado_por = $_SESSION['username']; 

        $sqlInsert = "INSERT INTO pagos (miembro_id, concepto, monto, fecha_pago, metodo_pago, referencia, estado, notas_adicionales, registrado_por) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sqlInsert);

        if ($stmt === false) {
            error_log("Error en la preparación de la consulta de pago: " . $conn->error);
            $_SESSION['status_message'] = "Error interno del sistema al preparar el registro de pago.";
            $_SESSION['status_type'] = "danger";
            header("Location: registrar_pago.php"); 
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
            exit();
        }

        $stmt->bind_param("isdssssss", $miembro_id, $concepto, $monto, $fecha_pago, $metodo_pago, $referencia, $estado, $notas_adicionales, $registrado_por);

        if ($stmt->execute()) {
            $pago_id = $conn->insert_id; 
            
            $nombre_miembro_log = 'Desconocido';
            foreach ($miembros as $m) {
                if ($m['id'] == $miembro_id) {
                    $nombre_miembro_log = $m['nombre_completo'];
                    break;
                }
            }

            $_SESSION['status_message'] = "Pago registrado exitosamente para " . htmlspecialchars($nombre_miembro_log) . " con estado: " . htmlspecialchars($estado) . ".";
            $_SESSION['status_type'] = "success";
            
            $accion_log = "Registró un nuevo pago (ID: " . $pago_id . ") para el miembro: " . htmlspecialchars($nombre_miembro_log) . " por concepto de: " . htmlspecialchars($concepto) . " con monto: $" . number_format($monto, 2) . " y estado: " . htmlspecialchars($estado);
            
            $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
            $stmtLog = $conn->prepare($sqlLog);
            if ($stmtLog) {
                $stmtLog->bind_param("ss", $username_log, $accion_log);
                $stmtLog->execute();
                $stmtLog->close();
            } else {
                error_log("Error en la preparación de la consulta de actividad de pago: " . $conn->error);
            }

            $stmt->close();
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
            
            header("Location: index.php"); 
            exit();
        } else {
            error_log("Error al ejecutar el registro de pago: " . $stmt->error);
            $_SESSION['status_message'] = "Error al registrar el pago: " . htmlspecialchars($stmt->error);
            $_SESSION['status_type'] = "danger";
            $_SESSION['form_data'] = $_POST; 
            $stmt->close();
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
            header("Location: registrar_pago.php");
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
                <h2>Registrar Nuevo Pago</h2>
                <a href="index.php" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a Pagos
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?> mb-4 alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title mb-3">Detalles del Pago</h5>
                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label for="miembro_id" class="form-label">Miembro:</label>
                            <select class="form-select" id="miembro_id" name="miembro_id" required>
                                <option value="">Seleccione un miembro</option>
                                <?php foreach ($miembros as $miembro): ?>
                                    <option value="<?= htmlspecialchars($miembro['id']) ?>"
                                        <?= (isset($formData['miembro_id']) && $formData['miembro_id'] == $miembro['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($miembro['nombre_completo']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="concepto" class="form-label">Concepto del Pago:</label>
                            <select class="form-select" id="concepto" name="concepto" required>
                                <option value="">Seleccione un concepto</option>
                                <option value="Cuota Mensual" <?= (isset($formData['concepto']) && $formData['concepto'] == 'Cuota Mensual') ? 'selected' : '' ?>>Cuota Mensual</option>
                                <option value="Inscripción Torneo" <?= (isset($formData['concepto']) && $formData['concepto'] == 'Inscripción Torneo') ? 'selected' : '' ?>>Inscripción Torneo</option>
                                <option value="Uniformes/Equipamiento" <?= (isset($formData['concepto']) && $formData['concepto'] == 'Uniformes/Equipamiento') ? 'selected' : '' ?>>Uniformes/Equipamiento</option>
                                <option value="Actividad Especial" <?= (isset($formData['concepto']) && $formData['concepto'] == 'Actividad Especial') ? 'selected' : '' ?>>Actividad Especial</option>
                                <option value="Sanción/Multa" <?= (isset($formData['concepto']) && $formData['concepto'] == 'Sanción/Multa') ? 'selected' : '' ?>>Sanción/Multa</option>
                                <option value="Otro" <?= (isset($formData['concepto']) && $formData['concepto'] == 'Otro') ? 'selected' : '' ?>>Otro</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="monto" class="form-label">Monto ($):</label>
                            <input type="number" class="form-control" id="monto" name="monto" step="0.01" min="0.01" required value="<?= htmlspecialchars($formData['monto'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="fecha_pago" class="form-label">Fecha de Pago:</label>
                            <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" required value="<?= htmlspecialchars($formData['fecha_pago'] ?? date('Y-m-d')) ?>">
                        </div>

                        <div class="mb-3">
                            <label for="metodo_pago" class="form-label">Método de Pago:</label>
                            <select class="form-select" id="metodo_pago" name="metodo_pago" required>
                                <option value="">Seleccione un método</option>
                                <option value="Efectivo" <?= (isset($formData['metodo_pago']) && $formData['metodo_pago'] == 'Efectivo') ? 'selected' : '' ?>>Efectivo</option>
                                <option value="Transferencia Bancaria" <?= (isset($formData['metodo_pago']) && $formData['metodo_pago'] == 'Transferencia Bancaria') ? 'selected' : '' ?>>Transferencia Bancaria</option>
                                <option value="Tarjeta de Crédito/Débito" <?= (isset($formData['metodo_pago']) && $formData['metodo_pago'] == 'Tarjeta de Crédito/Débito') ? 'selected' : '' ?>>Tarjeta de Crédito/Débito</option>
                                <option value="Otro" <?= (isset($formData['metodo_pago']) && $formData['metodo_pago'] == 'Otro') ? 'selected' : '' ?>>Otro</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="referencia" class="form-label">Referencia/Comprobante (Opcional):</label>
                            <input type="text" class="form-control" id="referencia" name="referencia" value="<?= htmlspecialchars($formData['referencia'] ?? '') ?>" placeholder="Ej: No. Transacción, Código Recibo">
                        </div>

                        <input type="hidden" name="estado" value="Pendiente"> 
                        <div class="mb-3">
                            <label for="notas_adicionales" class="form-label">Notas Adicionales (Opcional):</label>
                            <textarea class="form-control" id="notas_adicionales" name="notas_adicionales" rows="3"><?= htmlspecialchars($formData['notas_adicionales'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-save me-2"></i>Registrar Pago
                        </button>
                    </form>
                </div>
            </div>

        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>