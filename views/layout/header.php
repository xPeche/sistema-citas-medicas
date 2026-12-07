<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Citas Médicas</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <div class="main-panel">
        <header class="topbar">
            <form class="search-box" method="GET" action="/" role="search">
                <input type="hidden" name="page" value="buscar">
                <span>🔎</span>
                <input type="search" name="q" value="<?= htmlspecialchars((string) ($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?= ($_SESSION['user']['role'] ?? '') === 'admin' ? 'Buscar paciente, médico o cita...' : 'Buscar paciente o cita...'; ?>" aria-label="Buscar pacientes, médicos o citas" required>
                <button type="submit" class="search-submit" aria-label="Buscar">Buscar</button>
            </form>
            <div class="topbar-actions">
                <button class="icon-button" aria-label="Notificaciones">🔔</button>
                <div class="user-menu-wrapper">
                    <button class="user-trigger" type="button" aria-expanded="false" aria-controls="userMenuPanel">
                        <div class="user-badge">
                            <span class="avatar"><?= htmlspecialchars(strtoupper(substr($_SESSION['user']['name'] ?? 'U', 0, 1))); ?></span>
                            <div>
                                <strong><?= htmlspecialchars($_SESSION['user']['name'] ?? 'Usuario'); ?></strong>
                                <small><?= htmlspecialchars($_SESSION['user']['role'] ?? 'admin'); ?></small>
                            </div>
                        </div>
                    </button>

                    <div id="userMenuPanel" class="user-menu-panel" hidden>
                        <div class="user-menu-header">
                            <span class="avatar large"><?= htmlspecialchars(strtoupper(substr($_SESSION['user']['name'] ?? 'U', 0, 1))); ?></span>
                            <div>
                                <strong><?= htmlspecialchars($_SESSION['user']['name'] ?? 'Usuario'); ?></strong>
                                <small><?= htmlspecialchars($_SESSION['user']['role'] ?? 'admin'); ?></small>
                            </div>
                        </div>
                        <nav class="user-menu-nav" aria-label="Menú de usuario">
                            <a href="/?page=dashboard" class="user-menu-item">📊 Dashboard</a>
                            <?php if (($_SESSION['user']['role'] ?? 'admin') === 'admin'): ?>
                                <a href="/?page=pacientes" class="user-menu-item">👥 Pacientes</a>
                                <a href="/?page=medicos" class="user-menu-item">🩺 Médicos</a>
                                <a href="/?page=reportes" class="user-menu-item">📈 Reportes</a>
                            <?php elseif (($_SESSION['user']['role'] ?? 'admin') === 'medico'): ?>
                                <a href="/?page=pacientes" class="user-menu-item">👥 Mis pacientes</a>
                                <a href="/?page=consultas" class="user-menu-item">📝 Consultas</a>
                                <a href="/?page=facturacion" class="user-menu-item">💳 Mi facturación</a>
                            <?php else: ?>
                                <a href="/?page=citas" class="user-menu-item">📅 Mis citas</a>
                                <a href="/?page=consultas" class="user-menu-item">🩺 Mis consultas</a>
                                <a href="/?page=historias" class="user-menu-item">📁 Mi historial</a>
                                <a href="/?page=facturacion" class="user-menu-item">💳 Mis pagos</a>
                            <?php endif; ?>
                            <form method="POST" action="/?page=logout">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="user-menu-item logout-item">↩ Cerrar sesión</button>
                            </form>
                        </nav>
                    </div>
                </div>
            </div>
        </header>
