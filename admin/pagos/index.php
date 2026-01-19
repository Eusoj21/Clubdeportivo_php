<?php
session_start();

include __DIR__ . '/../../config/conexion.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];

$pageTitle = "Gestión de Pagos";
$activePage = "pagos"; 

$message = '';
$messageType = ''; 
$askInvoiceDownloadId = null; 



if (isset($_SESSION['status_message']) && $_SESSION['status_message'] !== '') {
    $message = $_SESSION['status_message'];
    $messageType = $_SESSION['status_type'] ?? 'info';
    
    
    unset($_SESSION['status_message']);
    unset($_SESSION['status_type']);
    unset($_SESSION['form_data']); 
} 

elseif (isset($_GET['status'])) {
    if ($_GET['status'] == 'success_add') {
        $message = '¡Pago registrado correctamente!';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'success_delete') {
        $message = '¡Pago eliminado correctamente!';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'success_edit') {
        $message = '¡Pago actualizado correctamente!';
        $messageType = 'success';
    } elseif ($_GET['status'] == 'success_confirm') {
        
        $message = '¡Pago confirmado correctamente!'; 
        $messageType = 'success';
        if (isset($_GET['ask_invoice_download'])) {
            $askInvoiceDownloadId = htmlspecialchars($_GET['ask_invoice_download']);
        }
    } elseif ($_GET['status'] == 'info_already_complete') {
        $message = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'El pago ya estaba completado o anulado.';
        $messageType = 'info';
    } elseif ($_GET['status'] == 'error') {
        $message = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'Ocurrió un error inesperado al procesar el pago.';
        $messageType = 'danger';
    }
    
}




$pagos_por_estado = [
    'Pendiente' => [],
    'Completado' => [],
    'Atrasado' => [],
    'Anulado' => [],
    'Otro' => [] 
];

$sql = "SELECT p.id, m.nombre_completo AS nombre_miembro, p.concepto, p.monto, p.fecha_pago, 
                 p.metodo_pago, p.referencia, p.estado, p.registrado_por, p.notas_adicionales, p.fecha_registro
        FROM pagos p
        LEFT JOIN miembros m ON p.miembro_id = m.id
        ORDER BY p.fecha_registro DESC"; 

$resultado = $conn->query($sql);

if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $estado = $fila['estado'] ?? 'Otro';
        if (isset($pagos_por_estado[$estado])) {
            $pagos_por_estado[$estado][] = $fila;
        } else {
            $pagos_por_estado['Otro'][] = $fila; 
        }
    }
} else {
    error_log("Error al obtener pagos: " . $conn->error);
    
    $message = "Error al cargar los pagos: " . htmlspecialchars($conn->error);
    $messageType = 'danger';
}

include __DIR__ . '/../includes/header.php'; 
?>

<div class="dashboard-container">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../includes/top_header.php'; ?>

        <section class="dashboard-content">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Gestión de Pagos</h2>
                <a href="../../index.php" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver al Panel Principal
                </a>
            </div>

            <?php if ($message): ?>
                <div id="alertMessage" class="alert alert-<?= $messageType ?> mb-4 alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="action-buttons mb-4">
                <a href="registrar_pago.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-2"></i>Registrar Nuevo Pago
                </a>
            </div>

            <?php
            $orden_estados = [
                'Pendiente' => ['Pendiente', 'bg-warning text-dark'],
                'Completado' => ['Completado', 'bg-success text-white'],
                'Atrasado' => ['Atrasado', 'bg-danger text-white'],
                'Anulado' => ['Anulado', 'bg-secondary text-white'],
                
            ];

            foreach ($orden_estados as $key => $estado_info):
                $estado_nombre = $estado_info[0];
                $estado_class = $estado_info[1];
                $pagos_actuales = $pagos_por_estado[$key];
            ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Pagos <span class="badge <?= $estado_class ?>"><?= htmlspecialchars($estado_nombre) ?></span></h5>
                        <span class="badge <?= $estado_class ?> fs-6"><?= count($pagos_actuales) ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($pagos_actuales)): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID Pago</th>
                                            <th>Miembro</th> 
                                            <th>Concepto</th>
                                            <th>Monto</th>
                                            <th>Fecha de Pago</th>
                                            <th>Método</th>
                                            <th>Referencia</th>
                                            <th>Estado</th>
                                            <th>Registrado Por</th>
                                            <th>Fecha Registro</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pagos_actuales as $pago): 
                                                $current_estado_class = '';
                                                switch ($pago['estado']) {
                                                    case 'Completado': $current_estado_class = 'bg-success text-white'; break;
                                                    case 'Pendiente': $current_estado_class = 'bg-warning text-dark'; break;
                                                    case 'Atrasado': $current_estado_class = 'bg-danger text-white'; break;
                                                    case 'Anulado': $current_estado_class = 'bg-secondary text-white'; break;
                                                    default: $current_estado_class = 'bg-info text-dark'; break;
                                                }
                                            ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($pago['id']) ?></td>
                                                    <td><?= htmlspecialchars($pago['nombre_miembro'] ?? 'Miembro Desconocido') ?></td>
                                                    <td><?= htmlspecialchars($pago['concepto'] ?? 'N/A') ?></td>
                                                    <td>$<?= number_format($pago['monto'], 2) ?></td>
                                                    <td><?= date('d/m/Y', strtotime($pago['fecha_pago'])) ?></td>
                                                    <td><?= htmlspecialchars($pago['metodo_pago'] ?? 'N/A') ?></td>
                                                    <td><?= htmlspecialchars($pago['referencia'] ?? 'N/A') ?></td>
                                                    <td><span class="badge <?= $current_estado_class ?>"><?= htmlspecialchars($pago['estado'] ?? 'N/A') ?></span></td>
                                                    <td><?= htmlspecialchars($pago['registrado_por'] ?? 'Sistema') ?></td>
                                                    <td><?= date('d/m/Y H:i', strtotime($pago['fecha_registro'])) ?></td>
                                                    
                                                    <td class="actions">
                                                        <div class="d-flex flex-nowrap">
                                                            <?php 
                                                            if ($pago['estado'] !== 'Completado' && $pago['estado'] !== 'Anulado'): 
                                                            ?>
                                                                <a href="editar_pago.php?id=<?= htmlspecialchars($pago['id']) ?>" class="btn btn-sm btn-info text-white me-2" title="Editar Pago">
                                                                    <i class="bi bi-pencil-square"></i>
                                                                </a>
                                                            <?php 
                                                            endif; 
                                                            ?>
                                                            
                                                            <?php if ($pago['estado'] === 'Pendiente' && ($rol === 'Administrador' || $rol === 'Cajero')): ?>
                                                                <a href="confirmar_pago.php?id=<?= htmlspecialchars($pago['id']) ?>" class="btn btn-sm btn-success me-2" 
                                                                    onclick="return confirm('¿Estás seguro de confirmar este pago?')" title="Confirmar Pago">
                                                                    <i class="bi bi-check-circle"></i>
                                                                </a>
                                                            <?php endif; ?>

                                                            <?php if ($pago['estado'] === 'Completado'): ?>
                                                                <a href="generar_factura_pdf.php?id=<?= htmlspecialchars($pago['id']) ?>" 
                                                                    class="btn btn-sm btn-primary me-2" title="Descargar Factura" target="_blank">
                                                                    <i class="bi bi-file-earmark-arrow-down"></i> </a>
                                                            <?php endif; ?>

                                                            <a href="eliminar_pago.php?id=<?= htmlspecialchars($pago['id']) ?>" class="btn btn-sm btn-danger" 
                                                                onclick="return confirm('¿Estás seguro de eliminar este pago? Esta acción es irreversible.')" title="Eliminar Pago">
                                                                <i class="bi bi-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-center">No se encontraron pagos con estado "<?= htmlspecialchars($estado_nombre) ?>" registrados.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        </section>
    </main>
</div>

<div class="modal fade" id="askDownloadInvoiceModal" tabindex="-1" aria-labelledby="askDownloadInvoiceModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="askDownloadInvoiceModalLabel">Pago Confirmado</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>El pago ha sido confirmado exitosamente. ¿Deseas descargar la factura ahora?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No, gracias</button>
        <button type="button" class="btn btn-primary" id="confirmDownloadInvoiceBtn">Sí, descargar factura</button>
      </div>
    </div>
  </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const alertMessage = document.getElementById('alertMessage');
        if (alertMessage) {
            setTimeout(function() {
                alertMessage.style.opacity = '0'; 
                alertMessage.style.transition = 'opacity 0.5s ease-out'; 
                setTimeout(function() {
                    alertMessage.remove();
                }, 500); 
            }, 5000); 
        }

        const askDownloadInvoiceModal = new bootstrap.Modal(document.getElementById('askDownloadInvoiceModal'));
        const confirmDownloadInvoiceBtn = document.getElementById('confirmDownloadInvoiceBtn');
        let invoiceIdToDownload = null; 

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('ask_invoice_download')) {
            invoiceIdToDownload = urlParams.get('ask_invoice_download');
            urlParams.delete('ask_invoice_download');
            urlParams.delete('status'); 
            const newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
            history.replaceState(null, '', newUrl);

            askDownloadInvoiceModal.show();
        }

        
        confirmDownloadInvoiceBtn.addEventListener('click', function() {
            if (invoiceIdToDownload) {
                window.open(`generar_factura_pdf.php?id=${invoiceIdToDownload}`, '_blank');
            }
            askDownloadInvoiceModal.hide(); 
        });

        document.getElementById('askDownloadInvoiceModal').addEventListener('hidden.bs.modal', function () {
            invoiceIdToDownload = null;
        });

    });
</script>

<?php 
if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $conn->close();
}
include __DIR__ . '/../includes/footer.php'; 
?>