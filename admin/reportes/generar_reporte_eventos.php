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

$estado_evento = $_GET['estado_evento'] ?? null;
$fecha_desde = $_GET['fecha_desde'] ?? null;
$fecha_hasta = $_GET['fecha_hasta'] ?? null;

$eventos = obtenerEventosConFiltros($conn, $estado_evento, $fecha_desde, $fecha_hasta);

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
    <title>Reporte de Eventos del Club</title>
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
            font-size: 8.5pt; 
        }
        th, td {
            border: 1px solid #ccc;
            padding: 5px; 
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
        <h1>Reporte de Eventos del Club Deportivo</h1>
        <p>Fecha de Generación: <?= date('d/m/Y H:i') ?></p>
        <div style="clear: both;"></div>
    </div>

    <h2>Listado de Eventos</h2>
    <div class="filters-info">
        <strong>Filtros aplicados:</strong><br>
        <?php if (!empty($estado_evento)): ?>
            <span>Estado del Evento: <strong><?= htmlspecialchars($estado_evento) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($fecha_desde) && !empty($fecha_hasta)): ?>
            <span>Rango de Fechas: Desde <strong><?= htmlspecialchars($fecha_desde) ?></strong> hasta <strong><?= htmlspecialchars($fecha_hasta) ?></strong></span><br>
        <?php elseif (!empty($fecha_desde)): ?>
            <span>Fecha Desde: <strong><?= htmlspecialchars($fecha_desde) ?></strong></span><br>
        <?php elseif (!empty($fecha_hasta)): ?>
            <span>Fecha Hasta: <strong><?= htmlspecialchars($fecha_hasta) ?></strong></span><br>
        <?php endif; ?>
        <?php if (empty($estado_evento) && empty($fecha_desde) && empty($fecha_hasta)): ?>
            <span>Ninguno (Todos los eventos)</span><br>
        <?php endif; ?>
    </div>

    <?php if (!empty($eventos)): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre del Evento</th>
                    <th>Descripción</th>
                    <th>F. Inicio</th>
                    <th>F. Fin</th>
                    <th>Lugar</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($eventos as $evento): ?>
                <tr>
                    <td class="text-center"><?= htmlspecialchars($evento['id']) ?></td>
                    <td><?= htmlspecialchars($evento['nombre']) ?></td>
                    <td><?= htmlspecialchars($evento['descripcion']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($evento['fecha_inicio']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($evento['fecha_fin']) ?></td>
                    <td><?= htmlspecialchars($evento['lugar']) ?></td>
                    <td><?= htmlspecialchars($evento['estado']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="no-data-message">No se encontraron eventos con los filtros especificados.</p>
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
$dompdf->stream('reporte_eventos_' . date('Ymd_His') . '.pdf', array('Attachment' => false));
exit();
?>