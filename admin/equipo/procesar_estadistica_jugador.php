<?php
session_start();

include __DIR__ . '/../../config/conexion.php';

if (!isset($conn) || $conn->connect_error) {
    error_log("Error: La conexión a la base de datos no se pudo establecer en procesar_estadistica_jugador.php. " . ($conn->connect_error ?? ''));
    $_SESSION['status_message'] = "Error interno del servidor: No se pudo conectar a la base de datos.";
    $_SESSION['status_type'] = "danger";
    header("Location: ../index.php"); 
    exit();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: /PROYECTOPHP_CLUBDEPORTIVO/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST['accion'] ?? '';
    $miembro_id = $_POST['miembro_id'] ?? null;
    $estadistica_id = $_POST['estadistica_id'] ?? null; 

    $validationErrors = [];
    $formData = $_POST; 

    $usuario_log = $_SESSION['username'] ?? 'Desconocido'; 
    $jugador_nombre = 'Desconocido'; 

    if (!filter_var($miembro_id, FILTER_VALIDATE_INT) || $miembro_id <= 0) {
        $validationErrors[] = "ID de jugador no válido o faltante.";
    } else {
        
        $sqlCheckJugador = "SELECT id, nombre_completo FROM miembros WHERE id = ? AND tipo_miembro = 'jugador'"; 
        $stmtCheckJugador = $conn->prepare($sqlCheckJugador);
        if ($stmtCheckJugador) {
            $stmtCheckJugador->bind_param("i", $miembro_id);
            $stmtCheckJugador->execute();
            $stmtCheckJugador->store_result();
            if ($stmtCheckJugador->num_rows === 0) {
                $validationErrors[] = "El jugador especificado no existe o no es un miembro de tipo 'jugador'.";
            } else {
                $stmtCheckJugador->bind_result($jugador_id_db, $jugador_nombre_db);
                $stmtCheckJugador->fetch();
                $jugador_nombre = $jugador_nombre_db; 
            }
            $stmtCheckJugador->close();
        } else {
            error_log("Error al preparar la verificación del jugador (procesar_estadistica_jugador.php): " . $conn->error);
            $validationErrors[] = "Error interno del servidor al verificar el jugador.";
        }
    }

    $estadistica_temporada = 'Desconocida'; // Inicializar para usar en logs
    if (($accion == 'editar' || $accion == 'eliminar')) {
        if (!filter_var($estadistica_id, FILTER_VALIDATE_INT) || $estadistica_id <= 0) {
            $validationErrors[] = "ID de estadística no válido o faltante para la acción de edición/eliminación.";
        } else {
            
            $sqlCheckStatOwnership = "SELECT id, temporada FROM estadisticas_jugador WHERE id = ? AND miembro_id = ?"; 
            $stmtCheckStatOwnership = $conn->prepare($sqlCheckStatOwnership);
            if ($stmtCheckStatOwnership) {
                $stmtCheckStatOwnership->bind_param("ii", $estadistica_id, $miembro_id);
                $stmtCheckStatOwnership->execute();
                $stmtCheckStatOwnership->store_result();
                if ($stmtCheckStatOwnership->num_rows === 0) {
                    $validationErrors[] = "La estadística a editar/eliminar no existe o no pertenece al jugador especificado.";
                } else {
                    $stmtCheckStatOwnership->bind_result($stat_id_db, $stat_temporada_db);
                    $stmtCheckStatOwnership->fetch();
                    $estadistica_temporada = $stat_temporada_db; 
                }
                $stmtCheckStatOwnership->close();
            } else {
                error_log("Error al preparar la verificación de propiedad de estadística (procesar_estadistica_jugador.php): " . $conn->error);
                $validationErrors[] = "Error interno del servidor al verificar la estadística.";
            }
        }
    }

    
    if (!empty($validationErrors)) {
        $_SESSION['validation_errors'] = $validationErrors;
        $_SESSION['form_data'] = $formData; 

        $redirectUrl = '';
        if ($accion == 'crear') {
            
            $redirectUrl = (filter_var($miembro_id, FILTER_VALIDATE_INT) && $miembro_id > 0) ? 
                           "crear_estadistica_jugador.php?id=" . htmlspecialchars($miembro_id) : 
                           "../index.php"; 
        } elseif ($accion == 'editar' && (filter_var($estadistica_id, FILTER_VALIDATE_INT) && $estadistica_id > 0) && (filter_var($miembro_id, FILTER_VALIDATE_INT) && $miembro_id > 0)) {
            $redirectUrl = "editar_estadistica_jugador.php?id=" . htmlspecialchars($estadistica_id) . "&miembro_id=" . htmlspecialchars($miembro_id);
        } elseif ($accion == 'eliminar') {
            
            $redirectUrl = (filter_var($miembro_id, FILTER_VALIDATE_INT) && $miembro_id > 0) ? 
                           "ver_estadisticas_jugador.php?id=" . htmlspecialchars($miembro_id) . "&status=error_validation" :
                           "../index.php"; 
        } else {
            $redirectUrl = "../index.php"; 
        }

        header("Location: " . $redirectUrl);
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
        exit();
    }


    // --- Lógica para CREAR estadísticas ---
    if ($accion == 'crear') {
        $temporada = trim($_POST['temporada'] ?? '');
        
        $partidos_jugados = filter_var($_POST['partidos_jugados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $minutos_jugados = filter_var($_POST['minutos_jugados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $goles_anotados = filter_var($_POST['goles_anotados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $asistencias = filter_var($_POST['asistencias'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $pases_intentados = filter_var($_POST['pases_intentados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $pases_completados = filter_var($_POST['pases_completados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $recuperaciones = filter_var($_POST['recuperaciones'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $tarjetas_amarillas = filter_var($_POST['tarjetas_amarillas'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $tarjetas_rojas = filter_var($_POST['tarjetas_rojas'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $lesiones_sufridas = filter_var($_POST['lesiones_sufridas'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $notas_rendimiento = trim($_POST['notas_rendimiento'] ?? '');

        
        if (empty($temporada)) {
            $validationErrors[] = "La temporada es obligatoria.";
        } elseif (!preg_match('/^\d{4}-\d{4}$/', $temporada)) {
            $validationErrors[] = "El formato de la temporada no es válido (ej: 2023-2024).";
        } elseif (strlen($temporada) > 9) { 
            $validationErrors[] = "La temporada no puede exceder los 9 caracteres.";
        }

       
        if ($partidos_jugados === false || $partidos_jugados < 1) { 
            $validationErrors[] = "Partidos Jugados debe ser un número entero y al menos 1 para registrar una nueva estadística de temporada.";
        }
        if ($minutos_jugados === false || $minutos_jugados < 0) $validationErrors[] = "Minutos Jugados debe ser un número entero no negativo.";
        if ($goles_anotados === false || $goles_anotados < 0) $validationErrors[] = "Goles Anotados debe ser un número entero no negativo.";
        if ($asistencias === false || $asistencias < 0) $validationErrors[] = "Asistencias debe ser un número entero no negativo.";
        if ($pases_intentados === false || $pases_intentados < 0) $validationErrors[] = "Pases Intentados debe ser un número entero no negativo.";
        if ($pases_completados === false || $pases_completados < 0) $validationErrors[] = "Pases Completados debe ser un número entero no negativo.";
        if ($recuperaciones === false || $recuperaciones < 0) $validationErrors[] = "Recuperaciones debe ser un número entero no negativo.";
        if ($tarjetas_amarillas === false || $tarjetas_amarillas < 0) $validationErrors[] = "Tarjetas Amarillas debe ser un número entero no negativo.";
        if ($tarjetas_rojas === false || $tarjetas_rojas < 0) $validationErrors[] = "Tarjetas Rojas debe ser un número entero no negativo.";
        if ($lesiones_sufridas === false || $lesiones_sufridas < 0) $validationErrors[] = "Lesiones Sufridas debe ser un número entero no negativo.";

        
        if ($pases_completados !== false && $pases_intentados !== false && $pases_completados > $pases_intentados) {
            $validationErrors[] = "Los pases completados no pueden ser mayores que los pases intentados.";
        }

        if (strlen($notas_rendimiento) > 1000) { 
            $validationErrors[] = "Las notas de rendimiento no pueden exceder los 1000 caracteres.";
        }

        $sqlCheckSeasonUnicity = "SELECT id FROM estadisticas_jugador WHERE miembro_id = ? AND temporada = ?";
        $stmtCheckSeasonUnicity = $conn->prepare($sqlCheckSeasonUnicity);
        if ($stmtCheckSeasonUnicity) {
            $stmtCheckSeasonUnicity->bind_param("is", $miembro_id, $temporada);
            $stmtCheckSeasonUnicity->execute();
            $stmtCheckSeasonUnicity->store_result();
            if ($stmtCheckSeasonUnicity->num_rows > 0) {
                $validationErrors[] = "Ya existen estadísticas para este jugador en la temporada " . htmlspecialchars($temporada) . ". Si deseas modificarlas, edita las existentes.";
            }
            $stmtCheckSeasonUnicity->close();
        } else {
            error_log("Error al preparar la verificación de unicidad de temporada (crear): " . $conn->error);
            $validationErrors[] = "Error interno del servidor al verificar la unicidad de la temporada.";
        }

        if (!empty($validationErrors)) {
            $_SESSION['validation_errors'] = $validationErrors;
            $_SESSION['form_data'] = $formData; 
            header("Location: crear_estadistica_jugador.php?id=" . htmlspecialchars($miembro_id));
            if (isset($conn) && $conn instanceof mysqli) {
                $conn->close();
            }
            exit();
        }

        // --- Procesar la CREACIÓN de estadísticas ---
        $sqlInsert = "INSERT INTO estadisticas_jugador (
                                 miembro_id, temporada, partidos_jugados, minutos_jugados, goles_anotados,
                                 asistencias, pases_intentados, pases_completados, recuperaciones,
                                 tarjetas_amarillas, tarjetas_rojas, lesiones_sufridas, notas_rendimiento,
                                 fecha_creacion, fecha_ultima_actualizacion
                             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = $conn->prepare($sqlInsert);
        if ($stmt) {
            $partidos_jugados = ($partidos_jugados === false) ? 0 : $partidos_jugados;
            $minutos_jugados = ($minutos_jugados === false) ? 0 : $minutos_jugados;
            $goles_anotados = ($goles_anotados === false) ? 0 : $goles_anotados;
            $asistencias = ($asistencias === false) ? 0 : $asistencias;
            $pases_intentados = ($pases_intentados === false) ? 0 : $pases_intentados;
            $pases_completados = ($pases_completados === false) ? 0 : $pases_completados;
            $recuperaciones = ($recuperaciones === false) ? 0 : $recuperaciones;
            $tarjetas_amarillas = ($tarjetas_amarillas === false) ? 0 : $tarjetas_amarillas;
            $tarjetas_rojas = ($tarjetas_rojas === false) ? 0 : $tarjetas_rojas;
            $lesiones_sufridas = ($lesiones_sufridas === false) ? 0 : $lesiones_sufridas;


            $stmt->bind_param("isiiiiiiiiiss", 
                                 $miembro_id, $temporada, $partidos_jugados, $minutos_jugados, $goles_anotados,
                                 $asistencias, $pases_intentados, $pases_completados, $recuperaciones,
                                 $tarjetas_amarillas, $tarjetas_rojas, $lesiones_sufridas, $notas_rendimiento);
            
            if ($stmt->execute()) {
                $_SESSION['status_message'] = "Estadísticas añadidas exitosamente para la temporada " . htmlspecialchars($temporada) . ".";
                $_SESSION['status_type'] = "success";

                
                $descripcion_actividad = "El usuario '" . htmlspecialchars($usuario_log) . "' creó estadísticas para el jugador '" . htmlspecialchars($jugador_nombre) . "' (ID: " . htmlspecialchars($miembro_id) . ") para la temporada " . htmlspecialchars($temporada) . ".";

                $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
                $stmtLog = $conn->prepare($sqlLog);
                if ($stmtLog) {
                    $stmtLog->bind_param("ss", $usuario_log, $descripcion_actividad);
                    $stmtLog->execute();
                    $stmtLog->close();
                } else {
                    error_log("Error al preparar el registro de actividad (crear estadística): " . $conn->error);
                }

            } else {
                error_log("Error al ejecutar la inserción de estadísticas (procesar_estadistica_jugador.php): " . $stmt->error);
                $_SESSION['status_message'] = "Error al añadir las estadísticas a la base de datos.";
                $_SESSION['status_type'] = "danger";
            }
            $stmt->close();
        } else {
            error_log("Error al preparar la consulta de inserción de estadísticas (procesar_estadistica_jugador.php): " . $conn->error);
            $_SESSION['status_message'] = "Error interno del servidor al preparar la inserción de estadísticas.";
            $_SESSION['status_type'] = "danger";
        }
        header("Location: ver_estadisticas_jugador.php?id=" . htmlspecialchars($miembro_id));
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
        exit();

    } elseif ($accion == 'editar') {
        $temporada = trim($_POST['temporada'] ?? ''); // Se asume que viene hidden desde el form
        $partidos_jugados = filter_var($_POST['partidos_jugados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $minutos_jugados = filter_var($_POST['minutos_jugados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $goles_anotados = filter_var($_POST['goles_anotados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $asistencias = filter_var($_POST['asistencias'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $pases_intentados = filter_var($_POST['pases_intentados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $pases_completados = filter_var($_POST['pases_completados'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $recuperaciones = filter_var($_POST['recuperaciones'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $tarjetas_amarillas = filter_var($_POST['tarjetas_amarillas'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $tarjetas_rojas = filter_var($_POST['tarjetas_rojas'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $lesiones_sufridas = filter_var($_POST['lesiones_sufridas'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $notas_rendimiento = trim($_POST['notas_rendimiento'] ?? '');

        
        if ($partidos_jugados === false || $partidos_jugados < 0) { 
            $validationErrors[] = "Partidos Jugados debe ser un número entero no negativo.";
        }
        if ($minutos_jugados === false || $minutos_jugados < 0) $validationErrors[] = "Minutos Jugados debe ser un número entero no negativo.";
        if ($goles_anotados === false || $goles_anotados < 0) $validationErrors[] = "Goles Anotados debe ser un número entero no negativo.";
        if ($asistencias === false || $asistencias < 0) $validationErrors[] = "Asistencias debe ser un número entero no negativo.";
        if ($pases_intentados === false || $pases_intentados < 0) $validationErrors[] = "Pases Intentados debe ser un número entero no negativo.";
        if ($pases_completados === false || $pases_completados < 0) $validationErrors[] = "Pases Completados debe ser un número entero no negativo.";
        if ($recuperaciones === false || $recuperaciones < 0) $validationErrors[] = "Recuperaciones debe ser un número entero no negativo.";
        if ($tarjetas_amarillas === false || $tarjetas_amarillas < 0) $validationErrors[] = "Tarjetas Amarillas debe ser un número entero no negativo.";
        if ($tarjetas_rojas === false || $tarjetas_rojas < 0) $validationErrors[] = "Tarjetas Rojas debe ser un número entero no negativo.";
        if ($lesiones_sufridas === false || $lesiones_sufridas < 0) $validationErrors[] = "Lesiones Sufridas debe ser un número entero no negativo.";

        if ($pases_completados !== false && $pases_intentados !== false && $pases_completados > $pases_intentados) {
            $validationErrors[] = "Los pases completados no pueden ser mayores que los pases intentados.";
        }

        if (strlen($notas_rendimiento) > 1000) { 
            $validationErrors[] = "Las notas de rendimiento no pueden exceder los 1000 caracteres.";
        }
        
        if (!empty($validationErrors)) {
            $_SESSION['validation_errors'] = $validationErrors;
            $_SESSION['form_data'] = $formData;
            header("Location: editar_estadistica_jugador.php?id=" . htmlspecialchars($estadistica_id) . "&miembro_id=" . htmlspecialchars($miembro_id));
            if (isset($conn) && $conn instanceof mysqli) {
                $conn->close();
            }
            exit();
        }

        $sqlUpdate = "UPDATE estadisticas_jugador SET
                                 partidos_jugados = ?, minutos_jugados = ?, goles_anotados = ?,
                                 asistencias = ?, pases_intentados = ?, pases_completados = ?, recuperaciones = ?,
                                 tarjetas_amarillas = ?, tarjetas_rojas = ?, lesiones_sufridas = ?, notas_rendimiento = ?,
                                 fecha_ultima_actualizacion = CURRENT_TIMESTAMP
                             WHERE id = ? AND miembro_id = ?"; // Se asegura que el ID de estadística y miembro coincidan
        
        $stmt = $conn->prepare($sqlUpdate);
        if ($stmt) {
            $partidos_jugados = ($partidos_jugados === false) ? 0 : $partidos_jugados;
            $minutos_jugados = ($minutos_jugados === false) ? 0 : $minutos_jugados;
            $goles_anotados = ($goles_anotados === false) ? 0 : $goles_anotados;
            $asistencias = ($asistencias === false) ? 0 : $asistencias;
            $pases_intentados = ($pases_intentados === false) ? 0 : $pases_intentados;
            $pases_completados = ($pases_completados === false) ? 0 : $pases_completados;
            $recuperaciones = ($recuperaciones === false) ? 0 : $recuperaciones;
            $tarjetas_amarillas = ($tarjetas_amarillas === false) ? 0 : $tarjetas_amarillas;
            $tarjetas_rojas = ($tarjetas_rojas === false) ? 0 : $tarjetas_rojas;
            $lesiones_sufridas = ($lesiones_sufridas === false) ? 0 : $lesiones_sufridas;

            $stmt->bind_param("iiiiiiiiissii", 
                                 $partidos_jugados, $minutos_jugados, $goles_anotados,
                                 $asistencias, $pases_intentados, $pases_completados, $recuperaciones,
                                 $tarjetas_amarillas, $tarjetas_rojas, $lesiones_sufridas, $notas_rendimiento,
                                 $estadistica_id, $miembro_id);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['status_message'] = "Estadísticas actualizadas exitosamente para la temporada " . htmlspecialchars($temporada) . ".";
                    $_SESSION['status_type'] = "success";

                    
                    $descripcion_actividad = "El usuario '" . htmlspecialchars($usuario_log) . "' actualizó las estadísticas del jugador '" . htmlspecialchars($jugador_nombre) . "' (ID: " . htmlspecialchars($miembro_id) . ") para la temporada " . htmlspecialchars($temporada) . ".";

                    $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
                    $stmtLog = $conn->prepare($sqlLog);
                    if ($stmtLog) {
                        $stmtLog->bind_param("ss", $usuario_log, $descripcion_actividad);
                        $stmtLog->execute();
                        $stmtLog->close();
                    } else {
                        error_log("Error al preparar el registro de actividad (editar estadística): " . $conn->error);
                    }
                    // --- FIN REGISTRO DE ACTIVIDAD ---

                } else {
                    $_SESSION['status_message'] = "No se realizaron cambios en las estadísticas o la estadística no fue encontrada (ya validada).";
                    $_SESSION['status_type'] = "info";
                }
            } else {
                error_log("Error al ejecutar la actualización de estadísticas (procesar_estadistica_jugador.php): " . $stmt->error);
                $_SESSION['status_message'] = "Error al actualizar las estadísticas en la base de datos.";
                $_SESSION['status_type'] = "danger";
            }
            $stmt->close();
        } else {
            error_log("Error al preparar la consulta de actualización de estadísticas (procesar_estadistica_jugador.php): " . $conn->error);
            $_SESSION['status_message'] = "Error interno del servidor al preparar la actualización de estadísticas.";
            $_SESSION['status_type'] = "danger";
        }
        header("Location: ver_estadisticas_jugador.php?id=" . htmlspecialchars($miembro_id));
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
        exit();

    } elseif ($accion == 'eliminar') {
        // --- Procesar la ELIMINACIÓN de estadísticas ---
        $sqlDelete = "DELETE FROM estadisticas_jugador WHERE id = ? AND miembro_id = ?"; // Confirma que pertenece al miembro
        $stmt = $conn->prepare($sqlDelete);
        if ($stmt) {
            $stmt->bind_param("ii", $estadistica_id, $miembro_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['status_message'] = "Estadística eliminada exitosamente.";
                    $_SESSION['status_type'] = "success";
                    $descripcion_actividad = "El usuario '" . htmlspecialchars($usuario_log) . "' eliminó las estadísticas del jugador '" . htmlspecialchars($jugador_nombre) . "' (ID: " . htmlspecialchars($miembro_id) . ") para la temporada " . htmlspecialchars($estadistica_temporada) . ".";

                    $sqlLog = "INSERT INTO actividad (usuario, accion, fecha) VALUES (?, ?, NOW())";
                    $stmtLog = $conn->prepare($sqlLog);
                    if ($stmtLog) {
                        $stmtLog->bind_param("ss", $usuario_log, $descripcion_actividad);
                        $stmtLog->execute();
                        $stmtLog->close();
                    } else {
                        error_log("Error al preparar el registro de actividad (eliminar estadística): " . $conn->error);
                    }

                } else {
                    $_SESSION['status_message'] = "La estadística que intentas eliminar no fue encontrada o ya no existe.";
                    $_SESSION['status_type'] = "warning";
                }
            } else {
                error_log("Error al ejecutar la eliminación de estadística (procesar_estadistica_jugador.php): " . $stmt->error);
                $_SESSION['status_message'] = "Error al eliminar la estadística de la base de datos.";
                $_SESSION['status_type'] = "danger";
            }
            $stmt->close();
        } else {
            error_log("Error al preparar la consulta de eliminación de estadística (procesar_estadistica_jugador.php): " . $conn->error);
            $_SESSION['status_message'] = "Error interno del servidor al preparar la eliminación de estadística.";
            $_SESSION['status_type'] = "danger";
        }
        header("Location: ver_estadisticas_jugador.php?id=" . htmlspecialchars($miembro_id));
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
        exit();
    } else {
        $_SESSION['status_message'] = "Acción no reconocida.";
        $_SESSION['status_type'] = "danger";
        header("Location: ../index.php"); 
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
        exit();
    }

} else {
    $_SESSION['status_message'] = "Acceso no autorizado.";
    $_SESSION['status_type'] = "danger";
    header("Location: ../index.php"); 
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
    exit();
}
if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}
?>