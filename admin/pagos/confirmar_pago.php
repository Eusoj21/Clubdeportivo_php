<?php
session_start();

include __DIR__ . '/../../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$username_log = $_SESSION['username'] ?? 'Desconocido';

if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['id'])) {
    $pago_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$pago_id) {
        $_SESSION['status_message'] = "ID de pago no válido.";
        $_SESSION['status_type'] = "danger";
        header("Location: index.php?status=error&message=" . urlencode($_SESSION['status_message'])); // Pasar mensaje por URL
        exit();
    }

    $conn->begin_transaction();

    try {
        $sqlSelect = "SELECT estado FROM pagos WHERE id = ?";
        $stmtSelect = $conn->prepare($sqlSelect);
        if (!$stmtSelect) {
            throw new Exception("Error al preparar la consulta de selección: " . $conn->error);
        }
        $stmtSelect->bind_param("i", $pago_id);
        $stmtSelect->execute();
        $stmtSelect->bind_result($estado_actual);
        $stmtSelect->fetch();
        $stmtSelect->close();

        if ($estado_actual === null) {
            throw new Exception("El pago con ID " . $pago_id . " no existe.");
        }

        if ($estado_actual === 'Completado' || $estado_actual === 'Anulado') {
            $_SESSION['status_message'] = "El pago (ID: " . $pago_id . ") ya estaba marcado como " . htmlspecialchars($estado_actual) . ".";
            $_SESSION['status_type'] = "info";
            $conn->rollback(); 
            header("Location: index.php?status=info_already_complete&message=" . urlencode($_SESSION['status_message'])); // Nueva redirección más específica
            exit();
        }

        $sqlUpdate = "UPDATE pagos SET estado = 'Completado' WHERE id = ?";
        $stmtUpdate = $conn->prepare($sqlUpdate);

        if (!$stmtUpdate) {
            throw new Exception("Error al preparar la consulta de actualización: " . $conn->error);
        }
        $stmtUpdate->bind_param("i", $pago_id);
        
        if (!$stmtUpdate->execute()) {
            throw new Exception("Error al actualizar el pago: " . $stmtUpdate->error);
        }
        $stmtUpdate->close();

        
        $accion_log = "Confirmó el pago (ID: " . $pago_id . "), cambiando su estado de '" . htmlspecialchars($estado_actual) . "' a 'Completado'.";
        $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
        $stmtLog = $conn->prepare($sqlLog);

        if (!$stmtLog) {
            throw new Exception("Error al preparar la consulta de actividad: " . $conn->error);
        }
        $stmtLog->bind_param("ss", $username_log, $accion_log);
        if (!$stmtLog->execute()) {
            
            error_log("ERROR: Falló el registro de actividad para el pago ID " . $pago_id . ": " . $stmtLog->error);
        }
        $stmtLog->close();

        $conn->commit();
        $_SESSION['status_message'] = "¡Pago (ID: " . $pago_id . ") confirmado exitosamente!";
        $_SESSION['status_type'] = "success";
        
        header("Location: index.php?status=success_confirm&ask_invoice_download=" . $pago_id);
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error al confirmar pago ID " . $pago_id . ": " . $e->getMessage());
        $_SESSION['status_message'] = "Error al confirmar el pago: " . htmlspecialchars($e->getMessage());
        $_SESSION['status_type'] = "danger";
        header("Location: index.php?status=error&message=" . urlencode($_SESSION['status_message']));
        exit();
    } finally {
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
            $conn->close();
        }
    }
} else {
    $_SESSION['status_message'] = "Solicitud inválida para confirmar pago.";
    $_SESSION['status_type'] = "danger";
    header("Location: index.php?status=error&message=" . urlencode($_SESSION['status_message']));
    exit();
}
?>