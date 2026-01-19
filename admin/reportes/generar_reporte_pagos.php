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

$miembro_id = $_GET['miembro_id'] ?? null;
$concepto = $_GET['concepto'] ?? null;
$estado_pago = $_GET['estado_pago'] ?? null;
$metodo_pago = $_GET['metodo_pago'] ?? null;
$fecha_pago_desde = $_GET['fecha_pago_desde'] ?? null;
$fecha_pago_hasta = $_GET['fecha_pago_hasta'] ?? null;

$pagos = obtenerPagosConFiltros($conn, $miembro_id, $concepto, $estado_pago, $metodo_pago, $fecha_pago_desde, $fecha_pago_hasta);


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
    <title>Reporte de Pagos de Educodes FC</title>
    <style>
        :root {
            --color-accent: #00C2FF;
            --color-light-blue: #e0f2ff; 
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
        <h1>Reporte de Pagos de Educodes FC</h1>
        <p>Fecha de Generación: <?= date('d/m/Y H:i') ?></p>
        <div style="clear: both;"></div>
    </div>

    <h2>Listado de Pagos</h2>
    <div class="filters-info">
        <strong>Filtros aplicados:</strong><br>
        <?php if (!empty($miembro_id)): ?>
            <span>Miembro ID: <strong><?= htmlspecialchars($miembro_id) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($concepto)): ?>
            <span>Concepto: <strong><?= htmlspecialchars($concepto) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($estado_pago)): ?>
            <span>Estado: <strong><?= htmlspecialchars($estado_pago) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($metodo_pago)): ?>
            <span>Método de Pago: <strong><?= htmlspecialchars($metodo_pago) ?></strong></span><br>
        <?php endif; ?>
        <?php if (!empty($fecha_pago_desde) && !empty($fecha_pago_hasta)): ?>
            <span>Fechas de Pago: Desde <strong><?= htmlspecialchars($fecha_pago_desde) ?></strong> hasta <strong><?= htmlspecialchars($fecha_pago_hasta) ?></strong></span><br>
        <?php elseif (!empty($fecha_pago_desde)): ?>
            <span>Fecha de Pago Desde: <strong><?= htmlspecialchars($fecha_pago_desde) ?></strong></span><br>
        <?php elseif (!empty($fecha_pago_hasta)): ?>
            <span>Fecha de Pago Hasta: <strong><?= htmlspecialchars($fecha_pago_hasta) ?></strong></span><br>
        <?php endif; ?>
        <?php if (empty($miembro_id) && empty($concepto) && empty($estado_pago) && empty($metodo_pago) && empty($fecha_pago_desde) && empty($fecha_pago_hasta)): ?>
            <span>Ninguno (Todos los pagos)</span><br>
        <?php endif; ?>
    </div>

    <?php if (!empty($pagos)): ?>
        <table>
            <thead>
                <tr>
                    <th>ID Pago</th>
                    <th>Miembro</th>
                    <th>Concepto</th>
                    <th>Monto</th>
                    <th>F. Pago</th>
                    <th>Método</th>
                    <th>Estado</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_monto = 0;
                foreach ($pagos as $pago): 
                    $total_monto += $pago['monto'];
                ?>
                <tr>
                    <td class="text-center"><?= htmlspecialchars($pago['id']) ?></td>
                    <td><?= htmlspecialchars($pago['nombre_miembro'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($pago['concepto']) ?></td>
                    <td class="text-right">$<?= number_format($pago['monto'], 2) ?></td>
                    <td class="text-center"><?= htmlspecialchars($pago['fecha_pago']) ?></td>
                    <td><?= htmlspecialchars($pago['metodo_pago']) ?></td>
                    <td><?= htmlspecialchars($pago['estado']) ?></td>
                    <td><?= htmlspecialchars($pago['observaciones'] ?? 'N/A') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-right">Total General:</th>
                    <th class="text-right">$<?= number_format($total_monto, 2) ?></th>
                    <th colspan="4"></th>
                </tr>
            </tfoot>
        </table>
    <?php else: ?>
        <p class="no-data-message">No se encontraron pagos con los filtros especificados.</p>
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

$filename = 'reporte_pagos_' . date('Ymd_His') . '.pdf';
$dompdf->stream($filename, array('Attachment' => false));
exit();
?>