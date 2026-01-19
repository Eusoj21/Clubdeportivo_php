<?php
include '../../config/conexion.php'; 
session_start();

if (!isset($_SESSION['user_id'])) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php"); 
    exit();
}

$id = $_GET['id'] ?? 0;

if (!filter_var($id, FILTER_VALIDATE_INT) || $id <= 0) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    header("Location: index.php?status=error&message=" . urlencode("ID de miembro inválido para eliminar."));
    exit();
}

$nombre_miembro = "Desconocido";
$stmt_get_name = $conn->prepare("SELECT nombre_completo FROM miembros WHERE id = ?");
if ($stmt_get_name) {
    $stmt_get_name->bind_param("i", $id);
    $stmt_get_name->execute();
    $result_name = $stmt_get_name->get_result();
    if ($row_name = $result_name->fetch_assoc()) {
        $nombre_miembro = $row_name['nombre_completo'];
    }
    $stmt_get_name->close();
} else {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    error_log("Error en la preparación de la consulta para obtener nombre: " . $conn->error);
    header("Location: index.php?status=error&message=" . urlencode("Error interno del sistema al obtener datos del miembro."));
    exit();
}

$stmt_delete = $conn->prepare("DELETE FROM miembros WHERE id=?");

if ($stmt_delete === false) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    error_log("Error en la preparación de la consulta de eliminación: " . $conn->error);
    header("Location: index.php?status=error&message=" . urlencode("Error interno del sistema al preparar la eliminación."));
    exit();
}

$stmt_delete->bind_param("i", $id);

if ($stmt_delete->execute()) {
    $usuario = $_SESSION['username'];
    $accion = "Eliminó al miembro: " . $nombre_miembro . " (ID: " . $id . ")";

    $stmt_actividad = $conn->prepare("INSERT INTO actividad (usuario, accion) VALUES (?, ?)");
    if ($stmt_actividad === false) {
        error_log("Error en la preparación de la consulta de actividad: " . $conn->error);
    } else {
        $stmt_actividad->bind_param("ss", $usuario, $accion);
        $stmt_actividad->execute();
        $stmt_actividad->close();
    }

    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    header("Location: index.php?status=success_delete");
    exit();
} else {
    error_log("Error al ejecutar la eliminación: " . $stmt_delete->error);
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    header("Location: index.php?status=error&message=" . urlencode("Error al eliminar el miembro. Detalles: " . $stmt_delete->error));
    exit();
}