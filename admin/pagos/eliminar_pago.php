<?php
session_start();

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] !== 'Administrador') {
    header("Location: ../../login.php");
    exit();
}

$username = $_SESSION['username'];

$pago_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$pago_id) {
    header("Location: index.php?status=error&message=" . urlencode("ID de pago no especificado o inválido para eliminar."));
    exit();
}

$conn->begin_transaction();

try {
    $stmt_get_pago = $conn->prepare("SELECT miembro_id, concepto, monto FROM pagos WHERE id = ?");
    if (!$stmt_get_pago) {
        throw new Exception("Error al preparar la consulta de obtención de pago: " . $conn->error);
    }
    $stmt_get_pago->bind_param("i", $pago_id);
    $stmt_get_pago->execute();
    $result_get_pago = $stmt_get_pago->get_result();
    $pago_info = $result_get_pago->fetch_assoc();
    $stmt_get_pago->close();

    if (!$pago_info) {
        throw new Exception("El pago con ID " . htmlspecialchars($pago_id) . " no fue encontrado.");
    }

    $nombre_miembro_log = 'Miembro Desconocido';
    $stmt_get_miembro = $conn->prepare("SELECT nombre_completo FROM miembros WHERE id = ?");
    if ($stmt_get_miembro) {
        $stmt_get_miembro->bind_param("i", $pago_info['miembro_id']);
        $stmt_get_miembro->execute();
        $result_get_miembro = $stmt_get_miembro->get_result();
        if ($miembro_data = $result_get_miembro->fetch_assoc()) {
            $nombre_miembro_log = $miembro_data['nombre_completo'];
        }
        $stmt_get_miembro->close();
    }

    
    $stmt_update_cuotas = $conn->prepare("UPDATE cuotas_membresia SET transaccion_id = NULL, fecha_pago_real = NULL, estado_cuota = 'Pendiente' WHERE transaccion_id = ?");
    if ($stmt_update_cuotas) {
        $stmt_update_cuotas->bind_param("i", $pago_id);
        $stmt_update_cuotas->execute();
        $stmt_update_cuotas->close();
    } else {
        error_log("Error al preparar la actualización de cuotas: " . $conn->error);
    }


    $stmt_delete_pago = $conn->prepare("DELETE FROM pagos WHERE id = ?");
    if (!$stmt_delete_pago) {
        throw new Exception("Error al preparar la consulta de eliminación de pago: " . $conn->error);
    }
    $stmt_delete_pago->bind_param("i", $pago_id);

    if ($stmt_delete_pago->execute()) {
        $accion = "Eliminó el pago (ID: " . $pago_id . ") para el miembro: " . htmlspecialchars($nombre_miembro_log) . ", concepto: " . htmlspecialchars($pago_info['concepto']) . ", monto: $" . number_format($pago_info['monto'], 2) . ".";
        
        $stmt_actividad = $conn->prepare("INSERT INTO actividad (usuario, accion) VALUES (?, ?)");
        if ($stmt_actividad) {
            $stmt_actividad->bind_param("ss", $username, $accion);
            $stmt_actividad->execute();
            $stmt_actividad->close();
        } else {
            error_log("Error en la preparación de la consulta de actividad de eliminación de pago: " . $conn->error);
        }

        $conn->commit(); 
        $stmt_delete_pago->close();
        $conn->close();
        
        header("Location: index.php?status=success_delete");
        exit();
    } else {
        throw new Exception("Error al eliminar el pago: " . $stmt_delete_pago->error);
    }

} catch (Exception $e) {
    $conn->rollback(); 
    error_log("Error al eliminar pago: " . $e->getMessage());
    $conn->close();
    header("Location: index.php?status=error&message=" . urlencode("Error al eliminar el pago: " . $e->getMessage()));
    exit();
}