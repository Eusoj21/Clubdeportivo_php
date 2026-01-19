<?php
session_start();
include __DIR__ . '/../../config/conexion.php'; 
require_once(__DIR__ . '/reportes_datas.php'); 

require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['user_id'])) {
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) { $conn->close(); }
    header("Location: ../../login.php"); 
    exit();
}

$plantilla_id_jugador = $_GET['plantilla_id_jugador'] ?? null;
$posicion_jugador = $_GET['posicion_jugador'] ?? null;
$dorsal_jugador = $_GET['dorsal_jugador'] ?? null;
$estado_jugador = $_GET['estado_jugador'] ?? null;

$jugadores = obtenerJugadoresConFiltros($conn, $plantilla_id_jugador, $posicion_jugador, $dorsal_jugador, $estado_jugador);

if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}

// Configuración de Dompdf
$options = new Options();
$options->set('defaultFont', 'Arial');
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true); 
$dompdf = new Dompdf($options);

// Buffer de salida para capturar el HTML
ob_start(); 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Jugadores y Estadísticas</title>
    <style>
        :root {
            --color-accent: #00C2FF;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 15mm; 
            font-size: 9pt; 
            color: #333;
        }
        h1, h2 {
            text-align: center;
            color: #333;
            margin-top: 5px; 
            margin-bottom: 5px; 
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px; 
            font-size: 8pt; 
        }
        th, td {
            border: 1px solid #ccc;
            padding: 4px; 
            text-align: left;
            vertical-align: top; 
        }
        th {
            background-color: var(--color-accent); 
            color: white; 
            font-weight: bold;
            text-align: center;
            white-space: nowrap; 
        }
        .header-section {
            text-align: center;
            margin-bottom: 15px; 
            padding-bottom: 10px;
            border-bottom: 2px solid var(--color-accent); 
            overflow: auto; 
        }
        .header-section img {
            max-width: 70px; 
            height: auto;
            float: left;
            margin-right: 15px;
        }
        .header-section h1 {
            margin: 0;
            font-size: 18pt; 
            padding-top: 5px;
            color: #333;
        }
        .header-section p {
            margin: 0;
            font-size: 9pt; 
            color: #666;
        }
        .filters-info {
            margin-bottom: 10px; 
            padding: 8px; 
            background-color: #f0f8ff; 
            border: 1px solid #e0f2ff; 
            font-size: 8.5pt;
            border-left: 4px solid var(--color-accent); 
        }
        .filters-info strong {
            color: #555;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .no-data-message {
            text-align: center;
            color: #777;
            margin-top: 20px;
            padding: 10px;
            border: 1px dashed #ccc;
            background-color: #f9f9f9;
        }
        .col-id { width: 4%; }
        .col-nombre { width: 15%; }
        .col-equipo { width: 12%; }
        .col-dorsal { width: 5%; }
        .col-posicion { width: 10%; }
        .col-estado { width: 8%; }
        .col-stat-sm { width: 6%; } 
        .col-stat-lg { width: 8%; } 
    </style>
</head>
<body>
    <div class="header-section">
        <?php 
            $logoPath = __DIR__ . '/../../assets/img/logo.png'; 
            if (file_exists($logoPath)) {
                $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                $data = file_get_contents($logoPath);
                $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
                echo '<img src="' . $base64 . '" alt="Logo del Club">';
            }
        ?>
        <h1>Reporte de Jugadores y Estadísticas</h1>
        <p>Fecha de Generación: <?= date('d/m/Y H:i') ?></p>
        <div style="clear: both;"></div>
    </div>

    <h2>Listado de Jugadores</h2>
    <div class="filters-info">
        <strong>Filtros aplicados:</strong><br>
        <?php if (!empty($plantilla_id_jugador)): ?>
            <span>ID de Plantilla: <strong><?= htmlspecialchars($plantilla_id_jugador) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($posicion_jugador)): ?>
            <span>Posición: <strong><?= htmlspecialchars($posicion_jugador) ?></strong></span><br>
        <?php endif; ?>
        <?php if ($dorsal_jugador !== null && $dorsal_jugador !== ''): ?>
            <span>Dorsal: <strong><?= htmlspecialchars($dorsal_jugador) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($estado_jugador)): ?>
            <span>Estado: <strong><?= htmlspecialchars($estado_jugador) ?></strong></span><br>
        <?php endif; ?>
        <?php if (empty($plantilla_id_jugador) && empty($posicion_jugador) && ($dorsal_jugador === null || $dorsal_jugador === '') && empty($estado_jugador)): ?>
            <span>Ninguno (Todos los jugadores)</span><br>
        <?php endif; ?>
    </div>

    <?php if (!empty($jugadores)): ?>
        <table>
            <thead>
                <tr>
                    <th class="col-id">ID</th>
                    <th class="col-nombre">Nombre Completo</th>
                    <th class="col-equipo">Plantilla/Equipo</th>
                    <th class="col-dorsal">Dorsal</th>
                    <th class="col-posicion">Posición</th>
                    <th class="col-estado">Estado</th>
                    <th class="col-stat-sm">Part. Jugados</th>
                    <th class="col-stat-sm">Minutos Jugados</th>
                    <th class="col-stat-sm">Goles</th>
                    <th class="col-stat-sm">Asistencias</th>
                    <th class="col-stat-sm">Tarj. Amarillas</th>
                    <th class="col-stat-sm">Tarj. Rojas</th>
                    <th class="col-stat-sm">Recuperaciones</th>
                    <th class="col-stat-sm">Lesiones Sufridas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jugadores as $jugador): ?>
                <tr>
                    <td class="text-center"><?= htmlspecialchars($jugador['id']) ?></td>
                    <td><?= htmlspecialchars($jugador['nombre_completo']) ?></td>
                    <td><?= htmlspecialchars($jugador['nombre_equipo'] ?? 'Sin Plantilla') ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['dorsal'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($jugador['posicion'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($jugador['estado_miembro']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['partidos_jugados']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['minutos_jugados']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['goles']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['asistencias']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['tarjetas_amarillas']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['tarjetas_rojas']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['recuperaciones']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($jugador['lesiones_sufridas']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="no-data-message">No se encontraron jugadores con los filtros especificados.</p>
    <?php endif; ?>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("Arial", "normal");
            $size = 8;
            $pageText = "Página {PAGE_NUM} de {PAGE_COUNT}";
            $x = $pdf->get_width() / 2;
            $y = $pdf->get_height() - 15; 
            $pdf->text($x, $y, $pageText, $font, $size, array(0,0,0));
        }
    </script>
</body>
</html>
<?php
$html = ob_get_clean();

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape'); 
$dompdf->render();
$dompdf->stream('reporte_jugadores_' . date('Ymd_His') . '.pdf', array('Attachment' => false));
exit();
?>