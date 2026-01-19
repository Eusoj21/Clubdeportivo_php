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

$plantilla_id_filtro = $_GET['plantilla_id'] ?? null; 
$estado_plantilla = $_GET['estado_plantilla'] ?? null;
$fecha_creacion_desde = $_GET['fecha_creacion_desde'] ?? null;
$fecha_creacion_hasta = $_GET['fecha_creacion_hasta'] ?? null;

$plantillas = obtenerPlantillasConFiltros($conn, $plantilla_id_filtro, $estado_plantilla, $fecha_creacion_desde, $fecha_creacion_hasta);



// Configuración de Dompdf
$options = new Options();
$options->set('defaultFont', 'Arial');
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true); 
$dompdf = new Dompdf($options);

ob_start(); 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Plantillas del Club</title>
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
        h1, h2, h3 {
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
        .miembros-table {
            width: 95%; 
            margin: 10px auto; 
            border: 1px solid #ddd;
            font-size: 8pt;
        }
        .miembros-table th, .miembros-table td {
            padding: 3px 5px;
            border: 1px solid #eee;
        }
        .miembros-table th {
            background-color: #f2f2f2;
            color: #555;
            font-weight: normal;
        }
        .plantilla-info {
            background-color: #e0f2ff; 
            padding: 5px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .plantilla-info h3 {
            margin-top: 0;
            margin-bottom: 5px;
            color: #007bff;
            font-size: 11pt;
            text-align: left;
            border-bottom: 1px solid #a0d8ff;
            padding-bottom: 3px;
        }
        .plantilla-info p {
            margin: 2px 0;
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
        <h1>Reporte de Plantillas del Club Deportivo</h1>
        <p>Fecha de Generación: <?= date('d/m/Y H:i') ?></p>
        <div style="clear: both;"></div>
    </div>

    <h2>Listado de Plantillas</h2>
    <div class="filters-info">
        <strong>Filtros aplicados:</strong><br>
        <?php if (!empty($plantilla_id_filtro)): ?>
            <span>ID de Plantilla: <strong><?= htmlspecialchars($plantilla_id_filtro) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($estado_plantilla)): ?>
            <span>Estado de Plantilla: <strong><?= htmlspecialchars($estado_plantilla) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($fecha_creacion_desde) && !empty($fecha_creacion_hasta)): ?>
            <span>Fechas de Creación: Desde <strong><?= htmlspecialchars($fecha_creacion_desde) ?></strong> hasta <strong><?= htmlspecialchars($fecha_creacion_hasta) ?></strong></span><br>
        <?php elseif (!empty($fecha_creacion_desde)): ?>
            <span>Fecha de Creación Desde: <strong><?= htmlspecialchars($fecha_creacion_desde) ?></strong></span><br>
        <?php elseif (!empty($fecha_creacion_hasta)): ?>
            <span>Fecha de Creación Hasta: <strong><?= htmlspecialchars($fecha_creacion_hasta) ?></strong></span><br>
        <?php endif; ?>
        <?php if (empty($plantilla_id_filtro) && empty($estado_plantilla) && empty($fecha_creacion_desde) && empty($fecha_creacion_hasta)): ?>
            <span>Ninguno (Todas las plantillas)</span><br>
        <?php endif; ?>
    </div>

    <?php if (!empty($plantillas)): ?>
        <?php foreach ($plantillas as $plantilla): ?>
            <div class="plantilla-info">
                <h3>Plantilla: <?= htmlspecialchars($plantilla['nombre_plantilla']) ?> (ID: <?= htmlspecialchars($plantilla['id']) ?>)</h3>
                <p><strong>Categoría de Edad:</strong> <?= htmlspecialchars($plantilla['categoria_edad']) ?></p>
                <p><strong>Entrenador Principal:</strong> <?= htmlspecialchars($plantilla['nombre_entrenador_principal'] ?? 'N/A') ?></p>
                <p><strong>Estado:</strong> <?= htmlspecialchars($plantilla['estado_plantilla']) ?></p>
                <p><strong>Fecha de Creación:</strong> <?= htmlspecialchars($plantilla['fecha_creacion']) ?></p>

                <h4>Miembros de esta Plantilla:</h4>
                <?php
                
                if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
                    include __DIR__ . '/../../config/conexion.php'; 
                }

                $miembros_plantilla = obtenerMiembrosPorPlantilla($conn, $plantilla['id']);
                
                
                ?>
                <?php if (!empty($miembros_plantilla)): ?>
                    <table class="miembros-table">
                        <thead>
                            <tr>
                                <th>ID Miembro</th>
                                <th>Nombre Completo</th>
                                <th>Tipo</th>
                                <th>Dorsal</th>
                                <th>Posición</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($miembros_plantilla as $miembro): ?>
                                <tr>
                                    <td class="text-center"><?= htmlspecialchars($miembro['id']) ?></td>
                                    <td><?= htmlspecialchars($miembro['nombre_completo']) ?></td>
                                    <td><?= htmlspecialchars($miembro['tipo_miembro']) ?></td>
                                    <td class="text-center"><?= htmlspecialchars($miembro['dorsal'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($miembro['posicion'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($miembro['estado_miembro']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="no-data-message" style="font-size: 7.5pt;">No hay miembros registrados para esta plantilla.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="no-data-message">No se encontraron plantillas con los filtros especificados.</p>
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


if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait'); 
$dompdf->render();
$dompdf->stream('reporte_plantillas_' . date('Ymd_His') . '.pdf', array('Attachment' => false));
exit();
?>