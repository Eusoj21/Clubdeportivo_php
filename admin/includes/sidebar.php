<?php
$activePage = $activePage ?? '';
$rol = $_SESSION['rol'] ?? '';
?>
<nav class="sidebar">
    <div class="sidebar-header">
        <a href="../../index.php" style="text-decoration: none; color: inherit; display: flex; align-items: center; justify-content: center; flex-direction: column;">
            <img src="../../images/educodesfc.png" alt="Logo Educodes FC" class="sidebar-logo">
            <h2 class="sidebar-club-name">Educodes FC</h2>
        </a>
    </div>
    <ul class="sidebar-menu">
        <li><a href="../../index.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"><i class="bi bi-house-door-fill"></i> Principal</a></li>
        <li><a href="../../admin/miembros/index.php" class="<?= $activePage === 'miembros' ? 'active' : '' ?>"><i class="bi bi-people-fill"></i> Miembros</a></li>
        <li><a href="../../admin/equipo/index.php" class="<?= $activePage === 'equipo' ? 'active' : '' ?>"><i class="bi bi-clipboard2-check-fill"></i> Equipo</a></li>
        <li><a href="../../admin/pagos/index.php" class="<?= $activePage === 'pagos' ? 'active' : '' ?>"><i class="bi bi-credit-card-2-front-fill"></i> Pagos</a></li>
        <li><a href="../../admin/eventos/index.php" class="<?= $activePage === 'eventos' ? 'active' : '' ?>"><i class="bi bi-calendar-event-fill"></i> Eventos</a></li>
        <li><a href="../../admin/reportes/index.php" class="<?= $activePage === 'reportes' ? 'active' : '' ?>"><i class="bi bi-bar-chart-fill"></i> Reportes</a></li>
        <?php if ($rol === 'administrador'): ?>
            <li><a href="/pages/usuarios.php" class="<?= $activePage === 'usuarios' ? 'active' : '' ?>"><i class="bi bi-person-badge-fill"></i> Usuarios</a></li>
        <?php endif; ?>
    </ul>
</nav>