<?php
session_start();

require_once __DIR__ . '/../../vendor/autoload.php'; 

use Dompdf\Dompdf;
use Dompdf\Options;

include __DIR__ . '/../../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$pago_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$pago_id) {
    echo "Error: ID de pago no válido para generar PDF.";
    exit();
}

$sql = "SELECT p.id, p.miembro_id, m.nombre_completo AS nombre_miembro, m.telefono, m.email, 
               p.concepto, p.monto, p.fecha_pago, p.metodo_pago, p.referencia, p.estado, 
               p.registrado_por, p.fecha_registro, p.notas_adicionales
        FROM pagos p
        LEFT JOIN miembros m ON p.miembro_id = m.id
        WHERE p.id = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log("Error al preparar la consulta para factura PDF: " . $conn->error);
    echo "Error interno al obtener datos del pago.";
    exit();
}

$stmt->bind_param("i", $pago_id);
$stmt->execute();
$resultado = $stmt->get_result();
$pago = $resultado->fetch_assoc();
$stmt->close();
$conn->close();

if (!$pago) {
    echo "Pago no encontrado.";
    exit();
}

if ($pago['estado'] !== 'Completado') {
    echo "Solo se pueden generar facturas PDF para pagos Completados.";
    exit();
}


$nombre_empresa = "EDUCODES FC"; 
$direccion_empresa = "Km. 11 carretera a Santa Tecla, La Libertad, El Salvador"; 
$email_empresa = "educodesfc@gmail.com";
$telefono_empresa = "+503 2278 8700"; 



$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Factura de Pago #' . htmlspecialchars($pago['id']) . '</title>
    <style>
        @page { margin: 30px; } /* Márgenes un poco más grandes */
        body { 
            font-family: "Helvetica Neue", "Helvetica", Arial, sans-serif; 
            font-size: 11px; /* Tamaño de fuente ligeramente reducido para más espacio */
            line-height: 1.5; 
            color: #333; 
            margin: 0;
            padding: 0;
            background-color: #f8f9fa; 
        }
        .invoice-box { 
            max-width: 800px; 
            margin: 0 auto; /* Centrado */
            padding: 25px; /* Padding un poco más pequeño */
            border: 1px solid #eee; 
            box-shadow: 0 0 10px rgba(0, 0, 0, .10); /* Sombra más suave */
            font-size: 13px; 
            line-height: 22px; 
            color: #555; 
            background: #fff;
        }
        .invoice-box table { 
            width: 100%; 
            line-height: inherit; 
            text-align: left; 
            border-collapse: collapse; 
        }
        .invoice-box table td { 
            padding: 7px; /* Padding reducido */
            vertical-align: top; 
        }
        .invoice-box table tr td:nth-child(2) { 
            text-align: right; 
        }
        .invoice-box table tr.top table td { 
            padding-bottom: 15px; 
        }
        .invoice-box table tr.top table td.title { 
            font-size: 32px; 
            line-height: 1; /* Para evitar espacios extra */
            color: #007bff; /* Azul primario para el título */
            font-weight: bold;
        }
        .invoice-box table tr.information table td { 
            padding-bottom: 20px; 
        }
        .invoice-box table tr.heading td { 
            background: #007bff; /* Azul primario para el encabezado */
            color: #fff; 
            border-bottom: 1px solid #ddd; 
            font-weight: bold; 
            padding: 8px 7px; 
            text-transform: uppercase; /* Mayúsculas para los encabezados */
        }
        .invoice-box table tr.details td { 
            padding-bottom: 15px; 
        }
        .invoice-box table tr.item td{ 
            border-bottom: 1px solid #f0f0f0; 
        }
        .invoice-box table tr.item.last td { 
            border-bottom: none; 
        }
        .invoice-box table tr.total td:nth-child(2) { 
            border-top: 2px solid #007bff; 
            font-weight: bold; 
            font-size: 17px; 
            color: #333;
            padding-top: 10px;
        }
        .invoice-box .company-info, .client-info {
            font-size: 12px;
            line-height: 1.6;
        }
        .invoice-box .company-info strong, .client-info strong {
            color: #007bff;
        }
        .invoice-box .invoice-id {
            font-size: 14px;
            font-weight: bold;
            color: #555;
            margin-bottom: 5px;
        }
        .invoice-box .invoice-dates {
            font-size: 11px;
            color: #777;
        }

        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-weight-bold { font-weight: bold; }
        .mb-5 { margin-bottom: 5px; }
        .mt-10 { margin-top: 10px; }
        .mt-20 { margin-top: 20px; }

        footer { 
            margin-top: 25px; 
            text-align: center; 
            font-size: 10px; 
            color: #888; 
            border-top: 1px solid #eee; 
            padding-top: 10px;
        }
        footer a {
            color: #007bff;
            text-decoration: none;
        }
        .notes-section {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed #eee; /* Línea de separación para notas */
            font-size: 11px;
            color: #666;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            color: #fff;
            background-color: green; /* Por defecto para Completado */
        }
    </style>
</head>
<body>
    <div class="invoice-box">
        <table cellpadding="0" cellspacing="0">
            <tr class="top">
                <td colspan="2">
                    <table>
                        <tr>
                            <td class="title">
                                ' . htmlspecialchars($nombre_empresa) . '
                            </td>
                            <td class="text-right">
                                <div class="invoice-id">Factura #: <strong>FAC-' . str_pad(htmlspecialchars($pago['id']), 5, '0', STR_PAD_LEFT) . '</strong></div>
                                <div class="invoice-dates">
                                    Fecha de Emisión: ' . date('d/m/Y', strtotime($pago['fecha_registro'])) . '<br>
                                    Fecha de Pago: ' . date('d/m/Y', strtotime($pago['fecha_pago'])) . '
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            
            <tr class="information">
                <td colspan="2">
                    <table>
                        <tr>
                            <td class="company-info">
                                <strong>De:</strong><br>
                                ' . htmlspecialchars($nombre_empresa) . '<br>
                                ' . htmlspecialchars($direccion_empresa) . '<br>
                                Email: ' . htmlspecialchars($email_empresa) . '<br>
                                Teléfono: ' . htmlspecialchars($telefono_empresa) . '
                            </td>
                            <td class="text-right client-info">
                                <strong>Para:</strong><br>
                                Miembro ID: <strong>' . htmlspecialchars($pago['miembro_id'] ?? 'N/A') . '</strong><br>
                                Nombre: <strong>' . htmlspecialchars($pago['nombre_miembro'] ?? 'N/A') . '</strong><br>
                                Email: ' . htmlspecialchars($pago['email'] ?? 'N/A') . '<br>
                                Teléfono: ' . htmlspecialchars($pago['telefono'] ?? 'N/A') . '
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            
            <tr class="heading">
                <td class="text-left">DESCRIPCIÓN</td>
                <td>MONTO</td>
            </tr>
            
            <tr class="item">
                <td class="text-left">' . htmlspecialchars($pago['concepto']) . '</td>
                <td class="text-right">$ ' . number_format($pago['monto'], 2) . '</td>
            </tr>
            
            <tr class="details">
                <td class="text-left">Método de Pago: ' . htmlspecialchars($pago['metodo_pago']) . '</td>
                <td></td>
            </tr>';

if (!empty($pago['referencia'])) {
    $html .= '<tr class="details">
                <td class="text-left">Referencia: ' . htmlspecialchars($pago['referencia']) . '</td>
                <td></td>
              </tr>';
}

$html .= '
            <tr class="total">
                <td></td>
                <td class="text-right">
                    Total Pagado: <strong>$ ' . number_format($pago['monto'], 2) . '</strong>
                </td>
            </tr>
        </table>

        <div class="mt-20">
            <p class="mb-5"><strong>Estado del Pago:</strong> <span class="status-badge">' . htmlspecialchars($pago['estado']) . '</span></p>
            <p><strong>Registrado por:</strong> ' . htmlspecialchars($pago['registrado_por'] ?? 'Sistema') . '</p>
        </div>';

if (!empty($pago['notas_adicionales'])) {
    $html .= '<div class="notes-section">
                <p class="font-weight-bold">Notas Adicionales:</p>
                <p>' . nl2br(htmlspecialchars($pago['notas_adicionales'])) . '</p>
              </div>';
}

$html .= '
    </div>
    <footer>
        <p>Gracias por tu pago. Si tienes alguna pregunta sobre esta factura, contáctanos.</p>
        <p>Generado por <a href="mailto:' . htmlspecialchars($email_empresa) . '">' . htmlspecialchars($nombre_empresa) . '</a> &copy; ' . date('Y') . '</p>
    </footer>
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'Helvetica'); 
$options->set('isRemoteEnabled', TRUE); 
$options->set('isHtml5ParserEnabled', TRUE); 

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);

$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = "Factura_Pago_" . $pago['id'] . "_" . str_replace('-', '', $pago['fecha_pago']) . ".pdf";
$dompdf->stream($filename, ["Attachment" => true]); 
exit(); 
?>