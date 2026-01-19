<?php
session_start();

include '../../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php");
    exit();
}

// --- FUNCIONES DE VALIDACIÓN ---

function validateRequired($field, $fieldName, &$errors) {
    if (empty(trim($field))) {
        $errors[] = "El campo '{$fieldName}' es obligatorio.";
    }
}

function validateEmail($email, &$errors) {
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "El formato del email no es válido.";
    }
}

function validateNumeric($field, $fieldName, &$errors) {
    if ($field !== NULL && $field !== '' && !is_numeric($field)) {
        $errors[] = "El campo '{$fieldName}' debe ser numérico.";
    }
}

function validatePlantillaId($conn, $plantillaId, &$errors) {
    if (empty($plantillaId)) {
        return; 
    }

    if (!is_numeric($plantillaId)) {
        $errors[] = "El ID de la plantilla debe ser un valor numérico válido.";
        return;
    }

    $stmt = $conn->prepare("SELECT COUNT(*) FROM plantillas WHERE id = ?");
    if ($stmt === false) {
        error_log("Error en la preparación de la consulta de validación de plantilla: " . $conn->error);
        $errors[] = "Error interno del sistema al verificar la plantilla.";
        return;
    }
    $stmt->bind_param("i", $plantillaId);
    $stmt->execute();
    $count = 0;
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();

    if ($count == 0) {
        $errors[] = "La plantilla seleccionada no existe.";
    }
}

function checkUniqueness($conn, $table, $column, $value, $currentId = null, &$errors, $errorMessage, $additionalColumn = null, $additionalValue = null) {
    if (empty($value) && $column !== 'dorsal') return; 

    $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
    $params = [$value];
    $types = "s"; 

    if ($additionalColumn !== null && $additionalValue !== null) {
        $sql .= " AND {$additionalColumn} = ?";
        $params[] = $additionalValue;
        $types .= "s"; 
    } else if ($additionalColumn !== null && $additionalValue === null) {
        $sql .= " AND {$additionalColumn} IS NULL";
    }


    if ($currentId !== null) {
        $sql .= " AND id != ?";
        $params[] = $currentId;
        $types .= "i"; 
    }

    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Error en la preparación de unicidad ({$column}, {$additionalColumn}): " . $conn->error);
        $errors[] = "Error interno del sistema al verificar unicidad.";
        return;
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $count = 0;
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();

    if ($count > 0) {
        $errors[] = $errorMessage;
    }
}

// --- FUNCIÓN AUXILIAR PARA REDIRECCIONES Y MENSAJES ---

function handleRedirect($location, $status_key, $messages = [], $formData = []) {
    if (!empty($messages)) {
        $_SESSION['validation_errors'] = $messages;
        $_SESSION['form_data'] = $formData;
    }
    $final_location = $location . '?status=' . $status_key;
    header("Location: " . $final_location);
    exit();
}

// --- LÓGICA PRINCIPAL ---

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST['accion'] ?? '';
    $errors = []; 

    $nombre = htmlspecialchars($_POST['nombre_completo'] ?? '');
    $email = htmlspecialchars($_POST['email'] ?? '');
    $telefono = htmlspecialchars($_POST['telefono'] ?? '');
    $documento_identidad = htmlspecialchars($_POST['documento_identidad'] ?? '');
    $fecha_nacimiento = htmlspecialchars($_POST['fecha_nacimiento'] ?? '');
    $tipo_miembro = htmlspecialchars($_POST['tipo_miembro'] ?? '');
    
    $plantilla_id = !empty($_POST['plantilla_id']) ? htmlspecialchars($_POST['plantilla_id']) : NULL;
    
    $dorsal = !empty($_POST['dorsal']) ? htmlspecialchars($_POST['dorsal']) : NULL;
    
    $posicion = !empty($_POST['posicion']) ? htmlspecialchars($_POST['posicion']) : NULL;
    
    $estado_miembro = htmlspecialchars($_POST['estado_miembro'] ?? '');
    $fecha_ingreso = htmlspecialchars($_POST['fecha_ingreso'] ?? '');

    switch ($accion) {
        case 'agregar':
            // Validaciones
            validateRequired($nombre, 'Nombre completo', $errors);
            validateRequired($email, 'Email', $errors);
            validateRequired($telefono, 'Teléfono', $errors);
            validateRequired($tipo_miembro, 'Tipo de Miembro', $errors); 
            validateRequired($estado_miembro, 'Estado del Miembro', $errors);
            validateRequired($fecha_ingreso, 'Fecha de Ingreso', $errors);
            validateEmail($email, $errors);
            validateNumeric($telefono, 'Teléfono', $errors);

            if ($dorsal !== NULL) {
                validateNumeric($dorsal, 'Dorsal', $errors);
                if ($plantilla_id !== NULL) {
                    checkUniqueness(
                        $conn, 
                        'miembros', 
                        'dorsal', 
                        $dorsal, 
                        null, 
                        $errors, 
                        "El dorsal '{$dorsal}' ya está en uso en esta plantilla.", 
                        'plantilla_id', 
                        $plantilla_id
                    );
                } else {
                    $errors[] = "Para asignar un dorsal, el miembro debe estar asociado a una plantilla.";
                }
            } else if ($plantilla_id !== NULL && $tipo_miembro == 'Jugador') {
                $errors[] = "Para un jugador asignado a una plantilla, el dorsal es obligatorio.";
            }
            
            validatePlantillaId($conn, $plantilla_id, $errors);

            checkUniqueness($conn, 'miembros', 'email', $email, null, $errors, "Ya existe un miembro con este email.");
            if (!empty($documento_identidad)) {
                checkUniqueness($conn, 'miembros', 'documento_identidad', $documento_identidad, null, $errors, "Ya existe un miembro con este Documento de Identidad.");
            }

            if (!empty($errors)) {
                handleRedirect('crear.php', 'error_validation', $errors, $_POST);
            }

            $stmt = $conn->prepare("INSERT INTO miembros (nombre_completo, email, telefono, documento_identidad, fecha_nacimiento, tipo_miembro, plantilla_id, dorsal, posicion, estado_miembro, fecha_ingreso) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt === false) {
                error_log("Error ADD prepare: " . $conn->error);
                handleRedirect('crear.php', 'error_validation', ["Error interno del sistema al preparar la inserción."], $_POST);
            }
            
            
            $stmt->bind_param("ssssssissss", 
                $nombre, 
                $email, 
                $telefono, 
                $documento_identidad, 
                $fecha_nacimiento, 
                $tipo_miembro, 
                $plantilla_id, 
                $dorsal,       
                $posicion, 
                $estado_miembro, 
                $fecha_ingreso
            );
            
            if ($stmt->execute()) {
                $usuario = $_SESSION['username'];
                $accion_log = "Agregó un nuevo miembro: " . $nombre;
                $stmt_actividad = $conn->prepare("INSERT INTO actividad (usuario, accion) VALUES (?, ?)");
                if ($stmt_actividad) {
                    $stmt_actividad->bind_param("ss", $usuario, $accion_log);
                    $stmt_actividad->execute();
                    $stmt_actividad->close();
                } else {
                    error_log("Error actividad ADD: " . $conn->error);
                }
                handleRedirect('index.php', 'success_add');
            } else {
                error_log("Error al ejecutar ADD: " . $stmt->error);
                $errorMessageDetail = $stmt->error;
                if (strpos($errorMessageDetail, 'Duplicate entry') !== false) {
                    if (strpos($errorMessageDetail, "'email'") !== false) $errorMessageDetail = "El email ya está registrado.";
                    elseif (strpos($errorMessageDetail, "'documento_identidad'") !== false) $errorMessageDetail = "El documento de identidad ya está registrado.";
                }
                handleRedirect('crear.php', 'error_validation', ["Error al agregar el miembro. Detalles: " . $errorMessageDetail], $_POST);
            }
            $stmt->close();
            break;

        case 'editar':
            $id = htmlspecialchars($_POST['id'] ?? '');
            
            validateRequired($id, 'ID de Miembro', $errors);
            validateRequired($nombre, 'Nombre completo', $errors);
            validateRequired($email, 'Email', $errors);
            validateRequired($telefono, 'Teléfono', $errors);
            validateRequired($tipo_miembro, 'Tipo de Miembro', $errors); 
            validateRequired($estado_miembro, 'Estado del Miembro', $errors);
            validateRequired($fecha_ingreso, 'Fecha de Ingreso', $errors);
            validateEmail($email, $errors);
            validateNumeric($telefono, 'Teléfono', $errors);
            if ($dorsal !== NULL) {
                validateNumeric($dorsal, 'Dorsal', $errors);
                if ($plantilla_id !== NULL) {
                    checkUniqueness(
                        $conn, 
                        'miembros', 
                        'dorsal', 
                        $dorsal, 
                        $id, 
                        $errors, 
                        "El dorsal '{$dorsal}' ya está en uso en esta plantilla por otro miembro.", 
                        'plantilla_id', 
                        $plantilla_id
                    );
                } else {
                    // Si se pone dorsal pero NO se asigna plantilla
                    $errors[] = "Para asignar un dorsal, el miembro debe estar asociado a una plantilla.";
                }
            } else if ($plantilla_id !== NULL && $tipo_miembro == 'Jugador') {
                // Si está en plantilla y es jugador, se espera un dorsal
                $errors[] = "Para un jugador asignado a una plantilla, el dorsal es obligatorio.";
            }

            validatePlantillaId($conn, $plantilla_id, $errors);
            
            checkUniqueness($conn, 'miembros', 'email', $email, $id, $errors, "Ya existe otro miembro con este email.");
            if (!empty($documento_identidad)) {
                checkUniqueness($conn, 'miembros', 'documento_identidad', $documento_identidad, $id, $errors, "Ya existe otro miembro con este Documento de Identidad.");
            }

            if (!empty($errors)) {
                handleRedirect('editar.php?id=' . $id, 'error_validation', $errors, $_POST);
            }

            $stmt = $conn->prepare("UPDATE miembros SET nombre_completo=?, email=?, telefono=?, documento_identidad=?, fecha_nacimiento=?, tipo_miembro=?, plantilla_id=?, dorsal=?, posicion=?, estado_miembro=?, fecha_ingreso=? WHERE id=?");
            if ($stmt === false) {
                error_log("Error EDIT prepare: " . $conn->error);
                handleRedirect('editar.php?id=' . $id, 'error_validation', ["Error interno del sistema al preparar la actualización."], $_POST);
            }
            
            $stmt->bind_param("ssssssissssi", 
                $nombre, 
                $email, 
                $telefono, 
                $documento_identidad, 
                $fecha_nacimiento, 
                $tipo_miembro, 
                $plantilla_id, 
                $dorsal, 
                $posicion, 
                $estado_miembro, 
                $fecha_ingreso, 
                $id 
            );
            
            if ($stmt->execute()) {
                $usuario = $_SESSION['username'];
                $accion_log = "Actualizó miembro ID: " . $id . " - " . $nombre;
                $stmt_actividad = $conn->prepare("INSERT INTO actividad (usuario, accion) VALUES (?, ?)");
                if ($stmt_actividad) {
                    $stmt_actividad->bind_param("ss", $usuario, $accion_log);
                    $stmt_actividad->execute();
                    $stmt_actividad->close();
                } else {
                    error_log("Error actividad EDIT: " . $conn->error);
                }
                handleRedirect('index.php', 'success_edit');
            } else {
                error_log("Error al ejecutar EDIT: " . $stmt->error);
                $errorMessageDetail = $stmt->error;
                if (strpos($errorMessageDetail, 'Duplicate entry') !== false) {
                    if (strpos($errorMessageDetail, "'email'") !== false) $errorMessageDetail = "El email ya está registrado por otro miembro.";
                    elseif (strpos($errorMessageDetail, "'documento_identidad'") !== false) $errorMessageDetail = "El documento de identidad ya está registrado por otro miembro.";
                }
                handleRedirect('editar.php?id=' . $id, 'error_validation', ["Error al actualizar el miembro. Detalles: " . $errorMessageDetail], $_POST);
            }
            $stmt->close();
            break;

        default:
            handleRedirect('index.php', 'error', ["Acción POST no reconocida."]);
            break;
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "GET") { // Lógica para ELIMINAR
    if (isset($_GET['accion']) && $_GET['accion'] == 'eliminar' && isset($_GET['id'])) {
        $id = htmlspecialchars($_GET['id']);
        if (!is_numeric($id)) {
            handleRedirect('index.php', 'error', ["ID de miembro inválido para eliminación."]);
        }

        $stmt = $conn->prepare("DELETE FROM miembros WHERE id = ?");
        if ($stmt === false) {
            error_log("Error DELETE prepare: " . $conn->error);
            handleRedirect('index.php', 'error', ["Error interno del sistema al preparar la eliminación."]);
        }
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $usuario = $_SESSION['username'];
            $accion_log = "Eliminó miembro ID: " . $id;
            $stmt_actividad = $conn->prepare("INSERT INTO actividad (usuario, accion) VALUES (?, ?)");
            if ($stmt_actividad) {
                $stmt_actividad->bind_param("ss", $usuario, $accion_log);
                $stmt_actividad->execute();
                $stmt_actividad->close();
            } else {
                error_log("Error actividad DELETE: " . $conn->error);
            }
            handleRedirect('index.php', 'success_delete');
        } else {
            error_log("Error al ejecutar DELETE: " . $stmt->error);
            handleRedirect('index.php', 'error', ["Error al eliminar el miembro. Detalles: " . $stmt->error]);
        }
        $stmt->close();
    } else {
        handleRedirect('index.php', 'error', ["Solicitud GET inválida o acción no especificada."]);
    }
} else {
    handleRedirect('index.php', 'error', ["Método de solicitud no permitido."]);
}

$conn->close();