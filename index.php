<?php
session_start();

include 'config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$rol = $_SESSION['rol'];
$activePage = 'dashboard';

// Lógica para Total Miembros
$sqlTotalMiembros = "SELECT COUNT(*) AS total FROM miembros";
$resultTotal = $conn->query($sqlTotalMiembros);

$totalMiembros = 0;
if ($resultTotal && $rowTotal = $resultTotal->fetch_assoc()) {
    $totalMiembros = $rowTotal['total'];
}

// Lógica para Próximos Eventos
$proximosEventos = 0;
$sqlProximosEventos = "SELECT COUNT(id) AS total FROM eventos WHERE estado = 'Programado' AND fecha_inicio >= CURDATE()";
$stmtProximosEventos = $conn->prepare($sqlProximosEventos);

if ($stmtProximosEventos) {
    $stmtProximosEventos->execute();
    $resultProximosEventos = $stmtProximosEventos->get_result();
    if ($resultProximosEventos->num_rows > 0) {
        $rowProximosEventos = $resultProximosEventos->fetch_assoc();
        $proximosEventos = $rowProximosEventos['total'];
    }
    $stmtProximosEventos->close();
} else {
    error_log("Error al preparar la consulta de próximos eventos: " . $conn->error);
    $proximosEventos = "Error"; 
}

$pagosPendientes = 0;
$sqlPagosPendientes = "SELECT COUNT(id) AS total FROM pagos WHERE estado = 'Pendiente' OR estado = 'Atrasado'";
$stmtPagosPendientes = $conn->prepare($sqlPagosPendientes);

if ($stmtPagosPendientes) {
    $stmtPagosPendientes->execute();
    $resultPagosPendientes = $stmtPagosPendientes->get_result();
    if ($resultPagosPendientes->num_rows > 0) {
        $rowPagosPendientes = $resultPagosPendientes->fetch_assoc();
        $pagosPendientes = $rowPagosPendientes['total'];
    }
    $stmtPagosPendientes->close();
} else {
    error_log("Error al preparar la consulta de pagos pendientes: " . $conn->error);
    $pagosPendientes = "Error"; 
}




$actividades = $conn->query("SELECT * FROM actividad ORDER BY fecha DESC LIMIT 5");

$pageTitle = 'Panel Principal';

include __DIR__ . '/admin/includes/header.php';
?>

<div class="dashboard-container">

    <?php include __DIR__ . '/admin/includes/sidebar.php'; ?>

    <main class="main-content">
        <?php
        include __DIR__ . '/admin/includes/top_header.php';
        ?>

        <section class="dashboard-content">
            <div class="dashboard-widgets">
                <div class="widget placeholder-shimmer">
                    <h3><i class="bi bi-people-fill"></i> Total Miembros</h3>
                    <p class="widget-value"><?= htmlspecialchars($totalMiembros) ?></p>
                </div>
                <div class="widget placeholder-shimmer">
                    <h3><i class="bi bi-calendar-event-fill"></i> Próximos Eventos</h3>
                    <p class="widget-value"><?= htmlspecialchars($proximosEventos) ?></p>
                </div>
                <div class="widget placeholder-shimmer">
                    <h3><i class="bi bi-credit-card-2-front-fill"></i> Pagos Pendientes</h3>
                    <p class="widget-value"><?= htmlspecialchars($pagosPendientes) ?></p>
                </div>
            </div>

            <h2>Resumen de Actividad Reciente</h2>
            <table>
                <thead>
                    <tr>
                        <th><i class="bi bi-card-checklist"></i> Actividad</th>
                        <th><i class="bi bi-calendar3"></i> Fecha</th>
                        <th><i class="bi bi-person-circle"></i> Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($actividades && $actividades->num_rows > 0): ?>
                        <?php while ($a = $actividades->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($a['accion']) ?></td>
                                <td><?= date("d/m/Y H:i", strtotime($a['fecha'])) ?></td>
                                <td><?= htmlspecialchars($a['usuario']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="empty-row">No hay actividad reciente</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>

<?php include __DIR__ . '/admin/includes/footer.php'; ?>