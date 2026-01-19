<?php

include __DIR__ . '/../../config/conexion.php'; 

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); } 
    header("Location: ../../login.php");
    exit();
}

$username_log = $_SESSION['username'] ?? 'Sistema'; 


function obtenerTodosLosEventos($conn) {
    $eventos = [];
    $resultado = $conn->query("SELECT id, nombre, descripcion, fecha_inicio, fecha_fin, hora_inicio, hora_fin, tipo_evento, categoria, estado, lugar FROM eventos ORDER BY fecha_inicio DESC, hora_inicio ASC, nombre ASC");
    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $eventos[] = $fila;
        }
    } else {
        error_log("Error al obtener todos los eventos: " . $conn->error);
        
    }
    return $eventos;
}


function obtenerEventoPorId($conn, $id) {
    $stmt = $conn->prepare("SELECT id, nombre, descripcion, fecha_inicio, fecha_fin, hora_inicio, hora_fin, tipo_evento, categoria, estado, lugar FROM eventos WHERE id = ?");
    if ($stmt === false) {
        error_log("Error al preparar obtenerEventoPorId: " . $conn->error);
        return null;
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $evento = $resultado->fetch_assoc();
    $stmt->close();
    return $evento;
}


function crearEvento($conn, $nombre, $descripcion, $fecha_inicio, $fecha_fin, $hora_inicio, $hora_fin, $tipo_evento, $categoria, $estado, $lugar) {
    $stmt = $conn->prepare("INSERT INTO eventos (nombre, descripcion, fecha_inicio, fecha_fin, hora_inicio, hora_fin, tipo_evento, categoria, estado, lugar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt === false) {
        error_log("Error al preparar crearEvento: " . $conn->error);
        return false;
    }
    $stmt->bind_param("ssssssssss", $nombre, $descripcion, $fecha_inicio, $fecha_fin, $hora_inicio, $hora_fin, $tipo_evento, $categoria, $estado, $lugar);
    $success = $stmt->execute();
    if (!$success) {
        error_log("Error al ejecutar crearEvento: " . $stmt->error);
    }
    $stmt->close();
    return $success;
}


function actualizarEvento($conn, $id, $nombre, $descripcion, $fecha_inicio, $fecha_fin, $hora_inicio, $hora_fin, $tipo_evento, $categoria, $estado, $lugar) {
    $stmt = $conn->prepare("UPDATE eventos SET nombre=?, descripcion=?, fecha_inicio=?, fecha_fin=?, hora_inicio=?, hora_fin=?, tipo_evento=?, categoria=?, estado=?, lugar=? WHERE id=?");
    if ($stmt === false) {
        error_log("Error al preparar actualizarEvento: " . $conn->error);
        return false;
    }
    $stmt->bind_param("ssssssssssi", $nombre, $descripcion, $fecha_inicio, $fecha_fin, $hora_inicio, $hora_fin, $tipo_evento, $categoria, $estado, $lugar, $id);
    $success = $stmt->execute();
    if (!$success) {
        error_log("Error al ejecutar actualizarEvento: " . $stmt->error);
    }
    $stmt->close();
    return $success;
}


function eliminarEvento($conn, $id) {
    $stmt = $conn->prepare("DELETE FROM eventos WHERE id=?");
    if ($stmt === false) {
        error_log("Error al preparar eliminarEvento: " . $conn->error);
        return false;
    }
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    if (!$success) {
        error_log("Error al ejecutar eliminarEvento: " . $stmt->error);
    }
    $stmt->close();
    return $success;
}

// Función para registrar actividad
function logActivity($conn, $username, $accion_log) {
    $stmt_actividad = $conn->prepare("INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())");
    if ($stmt_actividad) {
        $stmt_actividad->bind_param("ss", $username, $accion_log);
        $stmt_actividad->execute();
        $stmt_actividad->close();
    } else {
        error_log("Error en la preparación de la consulta de actividad: " . $conn->error);
    }
}


// --- FUNCIONES DE VALIDACIÓN ---
function validateRequired($field, $fieldName, &$errors) {
    if (empty(trim($field))) {
        $errors[] = "El campo '{$fieldName}' es obligatorio.";
    }
}

function validateDate($date, $fieldName, &$errors) {
    if (!empty($date)) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = "El campo '{$fieldName}' debe tener formato YYYY-MM-DD y ser una fecha válida.";
        }
    }
}

function validateTime($time, $fieldName, &$errors) {
    if (!empty($time)) {
        if (!preg_match("/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/", $time)) {
            $errors[] = "El campo '{$fieldName}' debe tener formato HH:MM (o HH:MM:SS) válido.";
        }
    }
}

function handleRedirect($location, $status_key, $messages = [], $formData = []) {
    if (!empty($messages)) {
        $_SESSION['status_message'] = implode('<br>', $messages);
        $_SESSION['status_type'] = 'danger'; 
        $_SESSION['form_data'] = $formData; 
    } else {
        switch ($status_key) {
            case 'success_add':
                $_SESSION['status_message'] = "Evento agregado exitosamente.";
                $_SESSION['status_type'] = "success";
                break;
            case 'success_edit':
                $_SESSION['status_message'] = "Evento actualizado exitosamente.";
                $_SESSION['status_type'] = "success";
                break;
            case 'success_delete':
                $_SESSION['status_message'] = "Evento eliminado exitosamente.";
                $_SESSION['status_type'] = "success";
                break;
            case 'error_db': 
                $_SESSION['status_message'] = !empty($messages) ? implode('<br>', $messages) : "Ha ocurrido un error inesperado en la base de datos.";
                $_SESSION['status_type'] = "danger";
                $_SESSION['form_data'] = $formData;
                break;
            default: 
                $_SESSION['status_message'] = !empty($messages) ? implode('<br>', $messages) : "Operación completada con información.";
                $_SESSION['status_type'] = "info";
        }
        if (strpos($status_key, 'success') !== false) {
             unset($_SESSION['form_data']); 
        }
    }

    global $conn; 
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }

    header("Location: " . $location);
    exit();
}


// --- LÓGICA PRINCIPAL DE PROCESAMIENTO ---

if ($_SERVER["REQUEST_METHOD"] == "POST" || (isset($_GET['accion']) && $_GET['accion'] == 'eliminar')) {
    
    $accion = $_POST['accion'] ?? ($_GET['accion'] ?? ''); 
    $errors = []; 
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?? null; 
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $fecha_inicio = trim($_POST['fecha_inicio'] ?? '');
    $fecha_fin = trim($_POST['fecha_fin'] ?? '');
    $hora_inicio = trim($_POST['hora_inicio'] ?? '');
    $hora_fin = trim($_POST['hora_fin'] ?? '');
    $tipo_evento = trim($_POST['tipo_evento'] ?? '');
    $categoria = trim($_POST['categoria'] ?? ''); 
    $estado = trim($_POST['estado'] ?? '');
    $lugar = trim($_POST['lugar'] ?? '');

    
    $descripcion = $descripcion === '' ? NULL : $descripcion;
    $fecha_fin = $fecha_fin === '' ? NULL : $fecha_fin;
    $hora_inicio = $hora_inicio === '' ? NULL : $hora_inicio;
    $hora_fin = $hora_fin === '' ? NULL : $hora_fin;
    $categoria = $categoria === '' ? NULL : $categoria; 


    $tiposEventosPermitidos = ['Partido', 'Entrenamiento', 'Reunión', 'Torneo', 'Actividad Social', 'Otro'];
    
    $categoriasEventosPermitidas = [];
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $sql_categorias_permitidas = "SELECT DISTINCT nombre_plantilla FROM plantillas ORDER BY nombre_plantilla ASC"; 
        $stmt_categorias_permitidas = $conn->prepare($sql_categorias_permitidas);
        if ($stmt_categorias_permitidas) {
            $stmt_categorias_permitidas->execute();
            $resultado_categorias_permitidas = $stmt_categorias_permitidas->get_result();
            while ($row_permitida = $resultado_categorias_permitidas->fetch_assoc()) {
                $categoriasEventosPermitidas[] = $row_permitida['nombre_plantilla'];
            }
            $stmt_categorias_permitidas->close();
        } else {
            error_log("Error al preparar la consulta de categorías permitidas en eventos.php: " . $conn->error);
            
        }
    } else {
        error_log("Error de conexión a la base de datos al intentar cargar categorías permitidas en eventos.php.");
    }

    $estadosEventosPermitidos = ['Programado', 'En Curso', 'Finalizado', 'Cancelado', 'Pospuesto']; 

    switch ($accion) {
        case 'agregar':
            //Validación de Campos Obligatorios
            validateRequired($nombre, 'Nombre', $errors);
            validateRequired($fecha_inicio, 'Fecha de Inicio', $errors);
            validateRequired($tipo_evento, 'Tipo de Evento', $errors);
            validateRequired($estado, 'Estado', $errors);
            validateRequired($lugar, 'Lugar', $errors);

            validateDate($fecha_inicio, 'Fecha de Inicio', $errors);
            if ($fecha_fin !== NULL) { 
                validateDate($fecha_fin, 'Fecha de Fin', $errors);
            }
            if ($hora_inicio !== NULL) validateTime($hora_inicio, 'Hora de Inicio', $errors);
            if ($hora_fin !== NULL) validateTime($hora_fin, 'Hora de Fin', $errors);

            if (empty($errors)) { 
                if ($fecha_fin !== NULL && $fecha_inicio > $fecha_fin) { 
                    $errors[] = "La fecha de fin no puede ser anterior a la fecha de inicio.";
                }
                if ($fecha_inicio < date('Y-m-d') && ($estado == 'Programado' || $estado == 'En Curso')) {
                    $errors[] = "Un evento con fecha de inicio pasada no puede estar 'Programado' o 'En Curso'.";
                }
            }

            if (!in_array($tipo_evento, $tiposEventosPermitidos)) {
                $errors[] = "El tipo de evento seleccionado no es válido.";
            }
            
            // VALIDACIÓN DE CATEGORÍA: Ahora usa la lista dinámica
            if ($categoria !== NULL && !in_array($categoria, $categoriasEventosPermitidas)) {
                $errors[] = "La categoría seleccionada no es válida.";
            }
            if (!in_array($estado, $estadosEventosPermitidos)) {
                $errors[] = "El estado seleccionado no es válido.";
            }
            if (strlen($nombre) > 100) { $errors[] = "El nombre no puede exceder los 100 caracteres."; }
            if ($descripcion !== NULL && strlen($descripcion) > 500) { $errors[] = "La descripción no puede exceder los 500 caracteres."; }
            if (strlen($lugar) > 100) { $errors[] = "El lugar no puede exceder los 100 caracteres."; }


            if (!empty($errors)) {
                handleRedirect('crear.php', 'error_validation', $errors, $_POST);
            }

            if (crearEvento($conn, $nombre, $descripcion, $fecha_inicio, $fecha_fin, $hora_inicio, $hora_fin, $tipo_evento, $categoria, $estado, $lugar)) {
                logActivity($conn, $username_log, "Agregó un nuevo evento: " . $nombre);
                handleRedirect('index.php', 'success_add');
            } else {
                handleRedirect('crear.php', 'error_db', ["Error al agregar el evento. Detalles técnicos: " . $conn->error], $_POST);
            }
            break;

        case 'editar':
            if ($id === null || $id === false) { 
                handleRedirect('index.php', 'error', ["ID de evento no especificado o inválido para edición."]);
            }

            validateRequired($nombre, 'Nombre', $errors);
            validateRequired($fecha_inicio, 'Fecha de Inicio', $errors);
            validateRequired($tipo_evento, 'Tipo de Evento', $errors);
            validateRequired($estado, 'Estado', $errors);
            validateRequired($lugar, 'Lugar', $errors);

            validateDate($fecha_inicio, 'Fecha de Inicio', $errors);
            if ($fecha_fin !== NULL) { 
                validateDate($fecha_fin, 'Fecha de Fin', $errors);
            }
            if ($hora_inicio !== NULL) validateTime($hora_inicio, 'Hora de Inicio', $errors);
            if ($hora_fin !== NULL) validateTime($hora_fin, 'Hora de Fin', $errors);

            if (empty($errors)) { 
                if ($fecha_fin !== NULL && $fecha_inicio > $fecha_fin) { 
                    $errors[] = "La fecha de fin no puede ser anterior a la fecha de inicio.";
                }
                if ($fecha_inicio < date('Y-m-d') && ($estado == 'Programado' || $estado == 'En Curso')) {
                    $errors[] = "Un evento con fecha de inicio pasada no puede estar 'Programado' o 'En Curso'.";
                }
            }

            if (!in_array($tipo_evento, $tiposEventosPermitidos)) {
                $errors[] = "El tipo de evento seleccionado no es válido.";
            }
            // VALIDACIÓN DE CATEGORÍA: Ahora usa la lista dinámica
            if ($categoria !== NULL && !in_array($categoria, $categoriasEventosPermitidas)) {
                $errors[] = "La categoría seleccionada no es válida.";
            }
            if (!in_array($estado, $estadosEventosPermitidos)) {
                $errors[] = "El estado seleccionado no es válido.";
            }
            if (strlen($nombre) > 100) { $errors[] = "El nombre no puede exceder los 100 caracteres."; }
            if ($descripcion !== NULL && strlen($descripcion) > 500) { $errors[] = "La descripción no puede exceder los 500 caracteres."; }
            if (strlen($lugar) > 100) { $errors[] = "El lugar no puede exceder los 100 caracteres."; }


            if (!empty($errors)) {
                handleRedirect('editar.php?id=' . $id, 'error_validation', $errors, $_POST);
            }

            if (actualizarEvento($conn, $id, $nombre, $descripcion, $fecha_inicio, $fecha_fin, $hora_inicio, $hora_fin, $tipo_evento, $categoria, $estado, $lugar)) {
                logActivity($conn, $username_log, "Actualizó evento ID: " . $id . " - " . $nombre);
                handleRedirect('index.php', 'success_edit');
            } else {
                handleRedirect('editar.php?id=' . $id, 'error_db', ["Error al actualizar el evento. Detalles técnicos: " . $conn->error], $_POST);
            }
            break;

        case 'eliminar': 
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT); 

            if ($id === null || $id === false) {
                handleRedirect('index.php', 'error', ["ID de evento inválido para eliminación."]);
            }

            if (!obtenerEventoPorId($conn, $id)) {
                handleRedirect('index.php', 'error', ["El evento con ID {$id} no existe o ya ha sido eliminado."]);
            }

            if (eliminarEvento($conn, $id)) {
                logActivity($conn, $username_log, "Eliminó evento ID: " . $id);
                handleRedirect('index.php', 'success_delete');
            } else {
                handleRedirect('index.php', 'error_db', ["Error al eliminar el evento. Detalles técnicos: " . $conn->error]);
            }
            break;

        default:
            if ($_SERVER["REQUEST_METHOD"] == "POST" || !empty($_GET)) {
                handleRedirect('index.php', 'error', ["Acción no reconocida o solicitud inválida para eventos."]);
            }
            break;
    }
}
?>