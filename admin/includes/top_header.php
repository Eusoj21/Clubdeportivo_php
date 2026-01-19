<?php
$username = $_SESSION['username'] ?? 'Usuario';
$rol = $_SESSION['rol'] ?? 'Invitado';
?>
<header class="header">
    <h1><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
    <div class="user-info">
        <div class="avatar" aria-label="Avatar de usuario" title="<?= htmlspecialchars($username) ?>">
            <?= strtoupper(htmlspecialchars($username[0])) ?>
        </div>
        <span>Bienvenido, <?= htmlspecialchars($username) ?> (<?= htmlspecialchars($rol) ?>)</span>
        <a href="../../logout.php" class="btn-logout" aria-label="Cerrar sesión">
            <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
        </a>
    </div>
</header>
