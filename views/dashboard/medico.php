<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Panel médico</p>
            <h2>Hola, <?= htmlspecialchars($_SESSION['user']['name'] ?? 'médico'); ?></h2>
        </div>
        <div class="page-header-actions">
            <a href="/?page=consultas" class="btn btn-secondary">Abrir consulta</a>
            <a href="/?page=citas" class="btn btn-primary">Abrir mi agenda</a>
        </div>
    </div>

    <div class="stats-grid">
        <article class="card stat-card"><span class="stat-label">Citas hoy</span><strong><?= $stats['hoy']; ?></strong><small>Mi agenda</small></article>
        <article class="card stat-card"><span class="stat-label">Pendientes</span><strong><?= $stats['pendientes']; ?></strong><small>Por atender</small></article>
        <article class="card stat-card"><span class="stat-label">Citas registradas</span><strong><?= $stats['citas']; ?></strong><small>Mi actividad</small></article>
        <article class="card stat-card"><span class="stat-label">Facturado</span><strong>$<?= number_format($stats['facturado'], 2); ?></strong><small>Facturas emitidas por mis citas</small></article>
    </div>

    <div class="panel">
        <div class="panel-header"><h3>Próximas citas</h3><a class="btn btn-secondary small" href="/?page=consultas">Panel de consulta</a></div>
        <?php if (!empty($stats['proximas'])): ?>
            <table class="data-table"><thead><tr><th>Fecha</th><th>Paciente</th><th>Estado</th></tr></thead><tbody>
                <?php foreach ($stats['proximas'] as $cita): ?>
                    <tr><td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($cita['fechaCita']))); ?></td><td><?= htmlspecialchars($cita['paciente']); ?></td><td><?= htmlspecialchars($cita['estado']); ?></td></tr>
                <?php endforeach; ?>
            </tbody></table>
        <?php else: ?>
            <p class="empty-state">No tienes citas próximas registradas.</p>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>