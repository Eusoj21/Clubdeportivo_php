<?php
session_start();

include __DIR__ . '/../../config/conexion.php'; 

require_once(__DIR__ . '/eventos.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php"); 
    exit();
}

if (isset($_GET['id'])) {
    $evento_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($evento_id === false) {
        $_SESSION['status_message'] = "ID de evento inválido.";
        $_SESSION['status_type'] = "danger";
    } else {
        if (eliminarEvento($conn, $evento_id)) {
            $_SESSION['status_message'] = "Evento eliminado exitosamente.";
            $_SESSION['status_type'] = "success";
        } else {
            $_SESSION['status_message'] = "Error al eliminar el evento. Podría no existir o hubo un problema en la base de datos.";
            $_SESSION['status_type'] = "danger";
        }
    }

    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }

    header("Location: index.php"); 
    exit;

} else {
    $_SESSION['status_message'] = "No se proporcionó ID de evento para eliminar.";
    $_SESSION['status_type'] = "danger";
    
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }

    header("Location: index.php"); 
    exit;
}
?>