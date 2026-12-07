<?php
$currentPage = $_GET['page'] ?? 'dashboard';
$role = $_SESSION['user']['role'] ?? 'admin';
?>

<aside class="sidebar">
    <div class="brand">
        <div class="brand-mark">+</div>
        <div>
            <strong>Centro Médico</strong>
            <small>Agenda Inteligente</small>
        </div>
    </div>

    <nav class="nav">
        <a href="/?page=dashboard" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : ''; ?>">📊 Dashboard</a>
        <?php if ($role === 'admin'): ?>
            <a href="/?page=pacientes" class="nav-item <?= $currentPage === 'pacientes' ? 'active' : ''; ?>">👥 Pacientes</a>
            <a href="/?page=medicos" class="nav-item <?= $currentPage === 'medicos' ? 'active' : ''; ?>">🩺 Médicos</a>
            <a href="/?page=citas" class="nav-item <?= $currentPage === 'citas' ? 'active' : ''; ?>">📅 Citas</a>
            <a href="/?page=consultas" class="nav-item <?= $currentPage === 'consultas' ? 'active' : ''; ?>">📝 Consultas</a>
            <a href="/?page=historias" class="nav-item <?= $currentPage === 'historias' ? 'active' : ''; ?>">📁 Historial</a>
            <a href="/?page=facturacion" class="nav-item <?= $currentPage === 'facturacion' ? 'active' : ''; ?>">💳 Facturación</a>
            <a href="/?page=reportes" class="nav-item <?= $currentPage === 'reportes' ? 'active' : ''; ?>">📈 Reportes</a>
        <?php elseif ($role === 'medico'): ?>
            <a href="/?page=citas" class="nav-item <?= $currentPage === 'citas' ? 'active' : ''; ?>">📅 Mi agenda</a>
            <a href="/?page=pacientes" class="nav-item <?= $currentPage === 'pacientes' ? 'active' : ''; ?>">👥 Mis pacientes</a>
            <a href="/?page=consultas" class="nav-item <?= $currentPage === 'consultas' ? 'active' : ''; ?>">📝 Consultas</a>
            <a href="/?page=historias" class="nav-item <?= $currentPage === 'historias' ? 'active' : ''; ?>">📁 Historial clínico</a>
            <a href="/?page=facturacion" class="nav-item <?= $currentPage === 'facturacion' ? 'active' : ''; ?>">💳 Mi facturación</a>
        <?php else: ?>
            <a href="/?page=citas" class="nav-item <?= $currentPage === 'citas' ? 'active' : ''; ?>">📅 Mis citas</a>
            <a href="/?page=pacientes" class="nav-item <?= $currentPage === 'pacientes' ? 'active' : ''; ?>">👤 Mi perfil</a>
            <a href="/?page=consultas" class="nav-item <?= $currentPage === 'consultas' ? 'active' : ''; ?>">🩺 Mis consultas</a>
            <a href="/?page=historias" class="nav-item <?= $currentPage === 'historias' ? 'active' : ''; ?>">📁 Mi historial</a>
            <a href="/?page=facturacion" class="nav-item <?= $currentPage === 'facturacion' ? 'active' : ''; ?>">💳 Mis pagos</a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <form method="POST" action="/?page=logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="nav-item logout">🚪 Cerrar sesión</button>
        </form>
    </div>
</aside>
