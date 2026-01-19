<?php
function obtenerTodosLosMiembros($conn) {
    $sql = "SELECT
                id,
                nombre_completo,
                email,
                telefono,
                documento_identidad,
                fecha_nacimiento,
                tipo_miembro,
                plantilla_id,
                dorsal,
                posicion,
                estado_miembro,
                fecha_ingreso
            FROM miembros
            ORDER BY nombre_completo ASC";
    $result = $conn->query($sql);
    $miembros = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $miembros[] = $row;
        }
    }
    return $miembros;
}


function obtenerMiembrosConFiltros($conn, $tipo_miembro = null, $estado_miembro = null, $fecha_ingreso_desde = null, $fecha_ingreso_hasta = null) {
    $sql = "SELECT
                id,
                nombre_completo,
                email,
                telefono,
                documento_identidad,
                fecha_nacimiento,
                tipo_miembro,
                plantilla_id,
                dorsal,
                posicion,
                estado_miembro,
                fecha_ingreso
            FROM miembros
            WHERE 1=1"; 

    $params = [];
    $types = "";

    if ($tipo_miembro) {
        $sql .= " AND tipo_miembro = ?";
        $params[] = $tipo_miembro;
        $types .= "s";
    }

    if ($estado_miembro) {
        $sql .= " AND estado_miembro = ?";
        $params[] = $estado_miembro;
        $types .= "s";
    }

    if ($fecha_ingreso_desde) {
        $sql .= " AND fecha_ingreso >= ?";
        $params[] = $fecha_ingreso_desde;
        $types .= "s";
    }

    if ($fecha_ingreso_hasta) {
        $fecha_hasta_inclusive = date('Y-m-d 23:59:59', strtotime($fecha_ingreso_hasta));
        $sql .= " AND fecha_ingreso <= ?";
        $params[] = $fecha_hasta_inclusive;
        $types .= "s";
    }

    $sql .= " ORDER BY nombre_completo ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("Error al preparar la consulta de miembros: " . $conn->error);
        return [];
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $miembros = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $miembros[] = $row;
        }
    }
    $stmt->close();
    return $miembros;
}

function obtenerTodosLosPagos($conn) {
    $sql = "SELECT
                p.id,
                p.miembro_id,
                m.nombre_completo AS nombre_miembro,
                p.concepto,
                p.monto,
                p.fecha_pago,
                p.metodo_pago,
                p.referencia,
                p.estado,
                p.notas_adicionales,
                p.registrado_por
            FROM pagos p
            JOIN miembros m ON p.miembro_id = m.id
            ORDER BY p.fecha_pago DESC, p.id DESC";
    $result = $conn->query($sql);
    $pagos = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $pagos[] = $row;
        }
    }
    return $pagos;
}

function obtenerPagosConFiltros($conn, $miembro_id = null, $concepto = null, $estado_pago = null, $metodo_pago = null, $fecha_pago_desde = null, $fecha_pago_hasta = null) {
    $sql = "SELECT
                p.id,
                p.miembro_id,
                m.nombre_completo AS nombre_miembro,
                p.concepto,
                p.monto,
                p.fecha_pago,
                p.metodo_pago,
                p.referencia,
                p.estado,
                p.notas_adicionales,
                p.registrado_por
            FROM pagos p
            JOIN miembros m ON p.miembro_id = m.id
            WHERE 1=1"; 
    $params = [];
    $types = "";

    if ($miembro_id) {
        $sql .= " AND p.miembro_id = ?";
        $params[] = $miembro_id;
        $types .= "i"; 
    }

    if ($concepto) {
        $sql .= " AND p.concepto LIKE ?";
        $params[] = '%' . $concepto . '%';
        $types .= "s";
    }

    if ($estado_pago) {
        $sql .= " AND p.estado = ?";
        $params[] = $estado_pago;
        $types .= "s";
    }

    if ($metodo_pago) {
        $sql .= " AND p.metodo_pago = ?";
        $params[] = $metodo_pago;
        $types .= "s";
    }

    if ($fecha_pago_desde) {
        $sql .= " AND p.fecha_pago >= ?";
        $params[] = $fecha_pago_desde;
        $types .= "s";
    }

    if ($fecha_pago_hasta) {
        $fecha_hasta_inclusive = date('Y-m-d 23:59:59', strtotime($fecha_pago_hasta));
        $sql .= " AND p.fecha_pago <= ?";
        $params[] = $fecha_hasta_inclusive;
        $types .= "s";
    }

    $sql .= " ORDER BY p.fecha_pago DESC, p.id DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("Error al preparar la consulta de pagos: " . $conn->error);
        return [];
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $pagos = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $pagos[] = $row;
        }
    }
    $stmt->close();
    return $pagos;
}

function obtenerPagoPorId($conn, $pago_id) {
    $sql = "SELECT
                p.id,
                p.miembro_id,
                m.nombre_completo AS nombre_miembro,
                m.documento_identidad AS documento_miembro,
                m.email AS email_miembro,
                m.telefono AS telefono_miembro,
                p.concepto,
                p.monto,
                p.fecha_pago,
                p.metodo_pago,
                p.referencia,
                p.estado,
                p.notas_adicionales,
                p.registrado_por,
                p.fecha_registro
            FROM pagos p
            JOIN miembros m ON p.miembro_id = m.id
            WHERE p.id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Error al preparar la consulta de pago por ID: " . $conn->error);
        return null;
    }
    $stmt->bind_param("i", $pago_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pago = $result->fetch_assoc();
    $stmt->close();
    return $pago;
}

function obtenerTodosLosEventos($conn) {
    $sql = "SELECT
                id,
                nombre,
                descripcion,
                fecha_inicio,
                fecha_fin,
                hora_inicio,
                hora_fin,
                lugar,
                tipo_evento,
                categoria,
                estado,
                responsable_id,
                fecha_creacion
            FROM eventos
            ORDER BY fecha_inicio DESC, hora_inicio DESC";
    $result = $conn->query($sql);
    $eventos = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $eventos[] = $row;
        }
    }
    return $eventos;
}

function obtenerEventosConFiltros($conn, $estado_evento = null, $fecha_desde = null, $fecha_hasta = null) {
    $sql = "SELECT id, nombre, descripcion, fecha_inicio, fecha_fin, lugar, estado FROM eventos WHERE 1=1";
    $params = [];
    $types = "";

    if ($estado_evento) {
        $sql .= " AND estado = ?";
        $params[] = $estado_evento;
        $types .= "s";
    }

    if ($fecha_desde && $fecha_hasta) {
        $fecha_hasta_inclusive = date('Y-m-d 23:59:59', strtotime($fecha_hasta));
        $sql .= " AND (fecha_inicio <= ? AND fecha_fin >= ?)";
        $params[] = $fecha_hasta_inclusive;
        $params[] = $fecha_desde;
        $types .= "ss";

    } elseif ($fecha_desde) {
        $sql .= " AND fecha_fin >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    } elseif ($fecha_hasta) {
        $fecha_hasta_inclusive = date('Y-m-d 23:59:59', strtotime($fecha_hasta));
        $sql .= " AND fecha_inicio <= ?";
        $params[] = $fecha_hasta_inclusive;
        $types .= "s";
    }

    $sql .= " ORDER BY fecha_inicio DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("Error al preparar la consulta de eventos: " . $conn->error);
        return [];
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $eventos = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $eventos[] = $row;
        }
    }
    $stmt->close();
    return $eventos;
}

function obtenerPlantillasComoEquiposSimple($conn) {
    $sql = "SELECT id, nombre_plantilla FROM plantillas ORDER BY nombre_plantilla ASC";
    $result = $conn->query($sql);
    $plantillas = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $plantillas[] = $row;
        }
    }
    return $plantillas;
}

function obtenerPlantillasConFiltros($conn, $plantilla_id_filtro = null, $estado_plantilla = null, $fecha_creacion_desde = null, $fecha_creacion_hasta = null) {
    $sql = "SELECT
                p.id,
                p.nombre_plantilla,
                p.categoria_edad,
                p.entrenador_principal_id,
                m.nombre_completo AS nombre_entrenador_principal,
                p.horario_entrenamiento_habitual,
                p.campo_entrenamiento_asignado,
                p.estado_plantilla,
                p.fecha_creacion
            FROM plantillas p
            LEFT JOIN miembros m ON p.entrenador_principal_id = m.id
            WHERE 1=1"; 

    $params = [];
    $types = "";

    if ($plantilla_id_filtro) {
        $sql .= " AND p.id = ?";
        $params[] = $plantilla_id_filtro;
        $types .= "i";
    }

    if ($estado_plantilla) {
        $sql .= " AND p.estado_plantilla = ?"; 
        $params[] = $estado_plantilla;
        $types .= "s";
    }

    if ($fecha_creacion_desde) {
        $sql .= " AND p.fecha_creacion >= ?";
        $params[] = $fecha_creacion_desde;
        $types .= "s";
    }

    if ($fecha_creacion_hasta) {
        $fecha_hasta_inclusive = date('Y-m-d 23:59:59', strtotime($fecha_creacion_hasta));
        $sql .= " AND p.fecha_creacion <= ?";
        $params[] = $fecha_hasta_inclusive;
        $types .= "s";
    }

    $sql .= " ORDER BY p.nombre_plantilla ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("Error al preparar la consulta de plantillas: " . $conn->error);
        return [];
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $plantillas = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $plantillas[] = $row;
        }
    }
    $stmt->close();
    return $plantillas;
}


function obtenerMiembrosPorPlantilla($conn, $plantilla_id) {
    $sql = "SELECT
                id,
                nombre_completo,
                tipo_miembro,
                dorsal,
                posicion,
                estado_miembro
            FROM miembros
            WHERE plantilla_id = ?
            ORDER BY tipo_miembro ASC, nombre_completo ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("Error al preparar la consulta de miembros por plantilla: " . $conn->error);
        return [];
    }

    $stmt->bind_param("i", $plantilla_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $miembros_plantilla = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $miembros_plantilla[] = $row;
        }
    }
    $stmt->close();
    return $miembros_plantilla;
}



function obtenerTodosLosJugadores($conn) {
    $sql = "SELECT
                m.id,
                m.nombre_completo,
                m.dorsal,
                m.posicion,
                p.nombre_plantilla AS nombre_equipo, 
                COALESCE(sj.partidos_jugados, 0) AS partidos_jugados,
                COALESCE(sj.goles, 0) AS goles,
                COALESCE(sj.asistencias, 0) AS asistencias
            FROM miembros m
            LEFT JOIN plantillas p ON m.plantilla_id = p.id 
            LEFT JOIN estadisticas_jugadores sj ON m.id = sj.miembro_id 
            WHERE m.tipo_miembro = 'Jugador' OR m.tipo_miembro = 'jugador'
            ORDER BY m.nombre_completo ASC";
    $result = $conn->query($sql);
    $jugadores = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $jugadores[] = $row;
        }
    }
    return $jugadores;
}

function obtenerJugadoresConFiltros($conn, $plantilla_id = null, $posicion = null, $dorsal = null, $estado_miembro = null) {
    $sql = "SELECT
                m.id,
                m.nombre_completo,
                m.dorsal,
                m.posicion,
                m.estado_miembro,
                p.nombre_plantilla AS nombre_equipo,
                COALESCE(sj.partidos_jugados, 0) AS partidos_jugados,
                COALESCE(sj.minutos_jugados, 0) AS minutos_jugados,
                COALESCE(sj.goles_anotados, 0) AS goles, 
                COALESCE(sj.asistencias, 0) AS asistencias,
                COALESCE(sj.tarjetas_amarillas, 0) AS tarjetas_amarillas,
                COALESCE(sj.tarjetas_rojas, 0) AS tarjetas_rojas,
                COALESCE(sj.recuperaciones, 0) AS recuperaciones,
                COALESCE(sj.lesiones_sufridas, 0) AS lesiones_sufridas
            FROM miembros m
            LEFT JOIN plantillas p ON m.plantilla_id = p.id
            LEFT JOIN estadisticas_jugador sj ON m.id = sj.miembro_id
            WHERE m.tipo_miembro = 'Jugador'"; 

    $params = [];
    $types = "";

    if ($plantilla_id) {
        $sql .= " AND m.plantilla_id = ?";
        $params[] = $plantilla_id;
        $types .= "i";
    }

    if ($posicion) {
        $sql .= " AND m.posicion = ?";
        $params[] = $posicion;
        $types .= "s";
    }

    if ($dorsal !== null && $dorsal !== '') { 
        $sql .= " AND m.dorsal = ?";
        $params[] = $dorsal;
        $types .= "i";
    }

    if ($estado_miembro) {
        $sql .= " AND m.estado_miembro = ?";
        $params[] = $estado_miembro;
        $types .= "s";
    }

    $sql .= " ORDER BY p.nombre_plantilla ASC, m.posicion ASC, m.dorsal ASC, m.nombre_completo ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("Error al preparar la consulta de jugadores con filtros: " . $conn->error);
        return [];
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $jugadores = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $jugadores[] = $row;
        }
    }
    $stmt->close();
    return $jugadores;
}


?>