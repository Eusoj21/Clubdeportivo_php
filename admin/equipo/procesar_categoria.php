<?php
session_start();

include __DIR__ . '/../../config/conexion.php';

if (!isset($conn) || $conn->connect_error) {
    error_log("Error: La conexión a la base de datos no se pudo establecer en procesar_categoria.php. " . ($conn->connect_error ?? ''));
    $_SESSION['status_message'] = "Error interno del servidor: No se pudo conectar a la base de datos.";
    $_SESSION['status_type'] = "danger";
    header("Location: ../index.php"); 
    exit();
}

if (!isset($_SESSION['user_id'])) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST['accion'] ?? '';
    $id = $_POST['id'] ?? null; 

    $validationErrors = [];
    $formData = $_POST; 

    $usuario_log = $_SESSION['username'] ?? 'Desconocido'; 
    $categoria_nombre_log = 'Desconocida'; 

    if (($accion == 'editar' || $accion == 'eliminar')) {
        if (!filter_var($id, FILTER_VALIDATE_INT) || $id <= 0) {
            $_SESSION['validation_errors'] = ["ID de categoría no válido o faltante."];
            header("Location: index.php?status=error_validation");
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                $conn->close();
            }
            exit();
        } else {
            $sqlGetCategoryName = "SELECT nombre_plantilla FROM plantillas WHERE id = ?";
            $stmtGetCategoryName = $conn->prepare($sqlGetCategoryName);
            if ($stmtGetCategoryName) {
                $stmtGetCategoryName->bind_param("i", $id);
                $stmtGetCategoryName->execute();
                $stmtGetCategoryName->bind_result($nombre_db);
                $stmtGetCategoryName->fetch();
                $categoria_nombre_log = $nombre_db;
                $stmtGetCategoryName->close(); 
            } else {
                error_log("Error al preparar la obtención del nombre de la categoría para log: " . $conn->error);
            }
        }
    }


    if ($accion == 'editar') {
        $nombre_plantilla = trim($_POST['nombre_plantilla'] ?? '');
        $categoria_edad = trim($_POST['categoria_edad'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $entrenador_principal_id = $_POST['entrenador_principal_id'] ?? null; 
        $horario_entrenamiento_habitual = trim($_POST['horario_entrenamiento_habitual'] ?? '');
        $campo_entrenamiento_asignado = trim($_POST['campo_entrenamiento_asignado'] ?? '');
        $estado_plantilla = $_POST['estado_plantilla'] ?? '';

        if (empty($nombre_plantilla)) {
            $validationErrors[] = "El nombre de la plantilla es obligatorio.";
        }
        if (empty($categoria_edad)) {
            $validationErrors[] = "La categoría de edad es obligatoria.";
        }
        if (empty($estado_plantilla)) {
            $validationErrors[] = "El estado de la plantilla es obligatorio.";
        }

        if (strlen($nombre_plantilla) > 100) { 
            $validationErrors[] = "El nombre de la plantilla no puede exceder los 100 caracteres.";
        }
        if (strlen($categoria_edad) > 50) { 
            $validationErrors[] = "La categoría de edad no puede exceder los 50 caracteres.";
        }
        if (strlen($descripcion) > 500) { 
            $validationErrors[] = "La descripción no puede exceder los 500 caracteres.";
        }
        if (strlen($horario_entrenamiento_habitual) > 255) { 
            $validationErrors[] = "El horario de entrenamiento no puede exceder los 255 caracteres.";
        }
        if (strlen($campo_entrenamiento_asignado) > 100) { 
            $validationErrors[] = "El campo de entrenamiento asignado no puede exceder los 100 caracteres.";
        }

        if (!in_array($estado_plantilla, ['Activa', 'Inactiva', 'En Formación'])) {
            $validationErrors[] = "El estado de la plantilla no es válido. Debe ser Activa, Inactiva o En Formación.";
        }

        
        if ($entrenador_principal_id === '') { 
            $entrenador_principal_id = null; 
        } else if (!is_null($entrenador_principal_id)) {
            if (!filter_var($entrenador_principal_id, FILTER_VALIDATE_INT)) {
                $validationErrors[] = "ID de entrenador principal no válido. Debe ser un número entero.";
            } else {
                $sqlCheckEntrenador = "SELECT id FROM miembros WHERE id = ? AND tipo_miembro = 'Entrenador'";
                $stmtCheck = $conn->prepare($sqlCheckEntrenador);
                if ($stmtCheck) {
                    $stmtCheck->bind_param("i", $entrenador_principal_id);
                    $stmtCheck->execute();
                    $stmtCheck->store_result();
                    if ($stmtCheck->num_rows === 0) {
                        $validationErrors[] = "El ID de entrenador principal seleccionado no existe o no es un entrenador válido.";
                    }
                    $stmtCheck->close();
                } else {
                    error_log("Error al preparar la consulta de verificación de entrenador: " . $conn->error);
                    $validationErrors[] = "Error interno del servidor al verificar el entrenador.";
                }
            }
        }

        if (!empty($nombre_plantilla)) {
            $sqlCheckNombre = "SELECT id FROM plantillas WHERE nombre_plantilla = ? AND id != ?";
            $stmtCheckNombre = $conn->prepare($sqlCheckNombre);
            if ($stmtCheckNombre) {
                $stmtCheckNombre->bind_param("si", $nombre_plantilla, $id);
                $stmtCheckNombre->execute();
                $stmtCheckNombre->store_result();
                if ($stmtCheckNombre->num_rows > 0) {
                    $validationErrors[] = "Ya existe otra plantilla con el nombre '" . htmlspecialchars($nombre_plantilla) . "'. Por favor, elige un nombre diferente.";
                }
                $stmtCheckNombre->close();
            } else {
                error_log("Error al preparar la consulta de unicidad de nombre de plantilla (editar): " . $conn->error);
                $validationErrors[] = "Error interno del servidor al verificar el nombre de la plantilla.";
            }
        }

        if (!is_null($entrenador_principal_id) && $estado_plantilla === 'Activa') {
            $sqlCheckEntrenadorAsignado = "SELECT id, nombre_plantilla FROM plantillas WHERE entrenador_principal_id = ? AND estado_plantilla = 'Activa' AND id != ?";
            $stmtCheckEntrenadorAsignado = $conn->prepare($sqlCheckEntrenadorAsignado);
            if ($stmtCheckEntrenadorAsignado) {
                $stmtCheckEntrenadorAsignado->bind_param("ii", $entrenador_principal_id, $id);
                $stmtCheckEntrenadorAsignado->execute();
                $stmtCheckEntrenadorAsignado->store_result();
                if ($stmtCheckEntrenadorAsignado->num_rows > 0) {
                    $stmtCheckEntrenadorAsignado->bind_result($conflictingPlantillaId, $conflictingPlantillaNombre);
                    $stmtCheckEntrenadorAsignado->fetch();
                    $validationErrors[] = "El entrenador seleccionado ya es el entrenador principal de la plantilla activa '" . htmlspecialchars($conflictingPlantillaNombre) . "'. Un entrenador solo puede ser principal de una plantilla activa.";
                }
                $stmtCheckEntrenadorAsignado->close();
            } else {
                error_log("Error al preparar la consulta de verificación de entrenador asignado (editar): " . $conn->error);
                $validationErrors[] = "Error interno del servidor al verificar la asignación del entrenador.";
            }
        }
        
        if (!empty($validationErrors)) {
            $_SESSION['validation_errors'] = $validationErrors;
            $_SESSION['form_data'] = $formData; 
            header("Location: editar_categoria.php?id=" . htmlspecialchars($id) . "&status=error_validation");
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                $conn->close();
            }
            exit();
        }

        $sqlUpdate = "UPDATE plantillas SET 
                                nombre_plantilla = ?, 
                                categoria_edad = ?, 
                                descripcion = ?, 
                                entrenador_principal_id = ?, 
                                horario_entrenamiento_habitual = ?, 
                                campo_entrenamiento_asignado = ?, 
                                estado_plantilla = ?
                              WHERE id = ?";
        
        $stmt = $conn->prepare($sqlUpdate);
        if ($stmt) {
            
            $stmt->bind_param("sssssssi", 
                                     $nombre_plantilla, 
                                     $categoria_edad, 
                                     $descripcion, 
                                     $entrenador_principal_id, 
                                     $horario_entrenamiento_habitual, 
                                     $campo_entrenamiento_asignado, 
                                     $estado_plantilla, 
                                     $id);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['status_message'] = "Categoría '" . htmlspecialchars($nombre_plantilla) . "' actualizada exitosamente.";
                    $_SESSION['status_type'] = "success";

                    $descripcion_actividad = "El usuario '" . htmlspecialchars($usuario_log) . "' actualizó la categoría '" . htmlspecialchars($nombre_plantilla) . "' (ID: " . htmlspecialchars($id) . ").";
                    $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
                    $stmtLog = $conn->prepare($sqlLog);
                    if ($stmtLog) {
                        $stmtLog->bind_param("ss", $usuario_log, $descripcion_actividad);
                        $stmtLog->execute();
                        $stmtLog->close();
                    } else {
                        error_log("Error al preparar el registro de actividad (editar categoría): " . $conn->error);
                    }

                } else {
                    $_SESSION['status_message'] = "No se realizaron cambios en la categoría o la categoría no fue encontrada.";
                    $_SESSION['status_type'] = "info";
                }
                $stmt->close(); 
                header("Location: index.php?status=success_edit");
                if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                    $conn->close();
                }
                exit();
            } else {
                error_log("Error al ejecutar la actualización de categoría: " . $stmt->error);
                $_SESSION['status_message'] = "Error al actualizar la categoría en la base de datos.";
                $_SESSION['status_type'] = "danger";
                $stmt->close(); // Cerrar el stmt en caso de error de ejecución
                header("Location: editar_categoria.php?id=" . htmlspecialchars($id) . "&status=error");
                if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                    $conn->close();
                }
                exit();
            }
        } else {
            error_log("Error al preparar la consulta de actualización: " . $conn->error);
            $_SESSION['status_message'] = "Error interno del servidor al preparar la actualización.";
            $_SESSION['status_type'] = "danger";
            header("Location: editar_categoria.php?id=" . htmlspecialchars($id) . "&status=error");
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                $conn->close();
            }
            exit();
        }

    } 

    
    else if ($accion == 'eliminar') {
        $sqlCheckMembers = "SELECT COUNT(*) FROM miembros WHERE plantilla_id = ?";
        $stmtCheckMembers = $conn->prepare($sqlCheckMembers);
        if ($stmtCheckMembers) {
            $stmtCheckMembers->bind_param("i", $id);
            $stmtCheckMembers->execute();
            $stmtCheckMembers->bind_result($memberCount);
            $stmtCheckMembers->fetch();
            $stmtCheckMembers->close();

            if ($memberCount > 0) {
                $_SESSION['status_message'] = "No se puede eliminar la categoría '" . htmlspecialchars($categoria_nombre_log) . "' porque tiene " . $memberCount . " miembros asignados. Desasigna a los miembros primero.";
                $_SESSION['status_type'] = "danger";
                header("Location: index.php?status=error_delete_members_exist");
                if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                    $conn->close();
                }
                exit();
            }
        } else {
            error_log("Error al preparar la verificación de miembros asignados: " . $conn->error);
            $_SESSION['status_message'] = "Error interno del servidor al verificar miembros asignados.";
            $_SESSION['status_type'] = "danger";
            header("Location: index.php?status=error");
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                $conn->close();
            }
            exit();
        }

        $sqlDelete = "DELETE FROM plantillas WHERE id = ?";
        $stmt = $conn->prepare($sqlDelete);
        if ($stmt) {
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['status_message'] = "Categoría '" . htmlspecialchars($categoria_nombre_log) . "' eliminada exitosamente.";
                    $_SESSION['status_type'] = "success";

                    // --- AÑADIR REGISTRO DE ACTIVIDAD PARA ELIMINAR CATEGORÍA ---
                    $descripcion_actividad = "El usuario '" . htmlspecialchars($usuario_log) . "' eliminó la categoría '" . htmlspecialchars($categoria_nombre_log) . "' (ID: " . htmlspecialchars($id) . ").";
                    $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
                    $stmtLog = $conn->prepare($sqlLog);
                    if ($stmtLog) {
                        $stmtLog->bind_param("ss", $usuario_log, $descripcion_actividad);
                        $stmtLog->execute();
                        $stmtLog->close();
                    } else {
                        error_log("Error al preparar el registro de actividad (eliminar categoría): " . $conn->error);
                    }

                } else {
                    $_SESSION['status_message'] = "La categoría que intentas eliminar no existe o ya fue eliminada.";
                    $_SESSION['status_type'] = "warning";
                }
                $stmt->close(); 
                header("Location: index.php?status=success_delete");
                if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                    $conn->close();
                }
                exit();
            } else {
                error_log("Error al eliminar categoría: " . $stmt->error);
                $_SESSION['status_message'] = "Error al eliminar la categoría de la base de datos.";
                $_SESSION['status_type'] = "danger";
                $stmt->close(); 
                header("Location: index.php?status=error");
                if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                    $conn->close();
                }
                exit();
            }
        } else {
            error_log("Error al preparar eliminación de categoría: " . $conn->error);
            $_SESSION['status_message'] = "Error interno del servidor al preparar la eliminación.";
            $_SESSION['status_type'] = "danger";
            header("Location: index.php?status=error");
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                $conn->close();
            }
            exit();
        }
    } 

    // --- Lógica para crear ---
    else if ($accion == 'crear') {
        $nombre_plantilla = trim($_POST['nombre_plantilla'] ?? '');
        $categoria_edad = trim($_POST['categoria_edad'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $entrenador_principal_id = $_POST['entrenador_principal_id'] ?? null;
        $horario_entrenamiento_habitual = trim($_POST['horario_entrenamiento_habitual'] ?? '');
        $campo_entrenamiento_asignado = trim($_POST['campo_entrenamiento_asignado'] ?? '');
        $estado_plantilla = $_POST['estado_plantilla'] ?? 'Activa'; // Valor por defecto

        if (empty($nombre_plantilla)) {
            $validationErrors[] = "El nombre de la plantilla es obligatorio.";
        }
        if (empty($categoria_edad)) {
            $validationErrors[] = "La categoría de edad es obligatoria.";
        }
        if (empty($estado_plantilla)) {
            $validationErrors[] = "El estado de la plantilla es obligatorio.";
        }

        if (strlen($nombre_plantilla) > 100) { 
            $validationErrors[] = "El nombre de la plantilla no puede exceder los 100 caracteres.";
        }
        if (strlen($categoria_edad) > 50) { 
            $validationErrors[] = "La categoría de edad no puede exceder los 50 caracteres.";
        }
        if (strlen($descripcion) > 500) { 
            $validationErrors[] = "La descripción no puede exceder los 500 caracteres.";
        }
        if (strlen($horario_entrenamiento_habitual) > 255) { 
            $validationErrors[] = "El horario de entrenamiento no puede exceder los 255 caracteres.";
        }
        if (strlen($campo_entrenamiento_asignado) > 100) { 
            $validationErrors[] = "El campo de entrenamiento asignado no puede exceder los 100 caracteres.";
        }

        if (!in_array($estado_plantilla, ['Activa', 'Inactiva', 'En Formación'])) {
            $validationErrors[] = "El estado de la plantilla no es válido. Debe ser Activa, Inactiva o En Formación.";
        }

       
        if ($entrenador_principal_id === '') { 
            $entrenador_principal_id = null; 
        } else if (!is_null($entrenador_principal_id)) {
            if (!filter_var($entrenador_principal_id, FILTER_VALIDATE_INT)) {
                $validationErrors[] = "ID de entrenador principal no válido. Debe ser un número entero.";
            } else {
                
                $sqlCheckEntrenador = "SELECT id FROM miembros WHERE id = ? AND tipo_miembro = 'Entrenador'";
                $stmtCheck = $conn->prepare($sqlCheckEntrenador);
                if ($stmtCheck) {
                    $stmtCheck->bind_param("i", $entrenador_principal_id);
                    $stmtCheck->execute();
                    $stmtCheck->store_result();
                    if ($stmtCheck->num_rows === 0) {
                        $validationErrors[] = "El ID de entrenador principal seleccionado no existe o no es un entrenador válido.";
                    }
                    $stmtCheck->close();
                } else {
                    error_log("Error al preparar la consulta de verificación de entrenador (crear): " . $conn->error);
                    $validationErrors[] = "Error interno del servidor al verificar el entrenador.";
                }
            }
        }

        if (!empty($nombre_plantilla)) {
            $sqlCheckNombre = "SELECT id FROM plantillas WHERE nombre_plantilla = ?";
            $stmtCheckNombre = $conn->prepare($sqlCheckNombre);
            if ($stmtCheckNombre) {
                $stmtCheckNombre->bind_param("s", $nombre_plantilla);
                $stmtCheckNombre->execute();
                $stmtCheckNombre->store_result();
                if ($stmtCheckNombre->num_rows > 0) {
                    $validationErrors[] = "Ya existe una plantilla con el nombre '" . htmlspecialchars($nombre_plantilla) . "'. Por favor, elige un nombre diferente.";
                }
                $stmtCheckNombre->close();
            } else {
                error_log("Error al preparar la consulta de unicidad de nombre de plantilla (crear): " . $conn->error);
                $validationErrors[] = "Error interno del servidor al verificar el nombre de la plantilla.";
            }
        }

        if (!is_null($entrenador_principal_id) && $estado_plantilla === 'Activa') {
            $sqlCheckEntrenadorAsignado = "SELECT id, nombre_plantilla FROM plantillas WHERE entrenador_principal_id = ? AND estado_plantilla = 'Activa'";
            $stmtCheckEntrenadorAsignado = $conn->prepare($sqlCheckEntrenadorAsignado);
            if ($stmtCheckEntrenadorAsignado) {
                $stmtCheckEntrenadorAsignado->bind_param("i", $entrenador_principal_id);
                $stmtCheckEntrenadorAsignado->execute();
                $stmtCheckEntrenadorAsignado->store_result();
                if ($stmtCheckEntrenadorAsignado->num_rows > 0) {
                    $stmtCheckEntrenadorAsignado->bind_result($conflictingPlantillaId, $conflictingPlantillaNombre);
                    $stmtCheckEntrenadorAsignado->fetch();
                    $validationErrors[] = "El entrenador seleccionado ya es el entrenador principal de la plantilla activa '" . htmlspecialchars($conflictingPlantillaNombre) . "'. Un entrenador solo puede ser principal de una plantilla activa.";
                }
                $stmtCheckEntrenadorAsignado->close();
            } else {
                error_log("Error al preparar la consulta de verificación de entrenador asignado (crear): " . $conn->error);
                $validationErrors[] = "Error interno del servidor al verificar la asignación del entrenador.";
            }
        }
        
        if (!empty($validationErrors)) {
            $_SESSION['validation_errors'] = $validationErrors;
            $_SESSION['form_data'] = $formData;
            header("Location: crear_categoria.php?status=error_validation");
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                $conn->close();
            }
            exit();
        }

        // Procesar la CREACIÓN
        $sqlInsert = "INSERT INTO plantillas (nombre_plantilla, categoria_edad, descripcion, entrenador_principal_id, horario_entrenamiento_habitual, campo_entrenamiento_asignado, estado_plantilla)
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sqlInsert);
        if ($stmt) {
            $stmt->bind_param("sssssis", 
                                     $nombre_plantilla, 
                                     $categoria_edad, 
                                     $descripcion, 
                                     $entrenador_principal_id, 
                                     $horario_entrenamiento_habitual, 
                                     $campo_entrenamiento_asignado, 
                                     $estado_plantilla);
            
            if ($stmt->execute()) {
                $_SESSION['status_message'] = "Categoría '" . htmlspecialchars($nombre_plantilla) . "' creada exitosamente.";
                $_SESSION['status_type'] = "success";

                // --- AÑADIR REGISTRO DE ACTIVIDAD PARA CREAR CATEGORÍA ---
                $descripcion_actividad = "El usuario '" . htmlspecialchars($usuario_log) . "' creó la categoría '" . htmlspecialchars($nombre_plantilla) . "'.";
                $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
                $stmtLog = $conn->prepare($sqlLog);
                if ($stmtLog) {
                    $stmtLog->bind_param("ss", $usuario_log, $descripcion_actividad);
                    $stmtLog->execute();
                    $stmtLog->close();
                } else {
                    error_log("Error al preparar el registro de actividad (crear categoría): " . $conn->error);
                }

                $stmt->close(); 
                header("Location: index.php?status=success_add");
                if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                    $conn->close();
                }
                exit();
            } else {
                error_log("Error al ejecutar la inserción de categoría: " . $stmt->error);
                $_SESSION['status_message'] = "Error al añadir la categoría a la base de datos.";
                $_SESSION['status_type'] = "danger";
                $stmt->close(); 
                header("Location: crear_categoria.php?status=error");
                if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                    $conn->close();
                }
                exit();
            }
        } else {
            error_log("Error al preparar la consulta de inserción: " . $conn->error);
            $_SESSION['status_message'] = "Error interno del servidor al preparar la inserción.";
            $_SESSION['status_type'] = "danger";
            header("Location: crear_categoria.php?status=error");
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
                $conn->close();
            }
            exit();
        }
    } 

    else {
        $_SESSION['status_message'] = "Acción no reconocida.";
        $_SESSION['status_type'] = "danger";
        header("Location: index.php?status=error");
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
            $conn->close();
        }
        exit();
    }
} else {
    $_SESSION['status_message'] = "Acceso no autorizado.";
    $_SESSION['status_type'] = "danger";
    header("Location: index.php");
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->close();
    }
    exit();
}


if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}
?>