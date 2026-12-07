<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Portal del paciente</p>
            <h2>Hola, <?= htmlspecialchars($_SESSION['user']['name'] ?? 'paciente'); ?></h2>
        </div>
        <a href="/?page=citas" class="btn btn-primary">Solicitar cita</a>
    </div>

    <div class="stats-grid">
        <article class="card stat-card"><span class="stat-label">Citas próximas</span><strong><?= $stats['proximasCount']; ?></strong><small>Sin cancelar</small></article>
        <article class="card stat-card"><span class="stat-label">Citas registradas</span><strong><?= $stats['citas']; ?></strong><small>Mi atención médica</small></article>
        <article class="card stat-card"><span class="stat-label">Pagos pendientes</span><strong>$<?= number_format($stats['pendientePago'], 2); ?></strong><small>Método elegido en la cita</small></article>
    </div>

    <div class="panel">
        <div class="panel-header"><h3>Mi próxima atención</h3><a class="btn btn-secondary small" href="/?page=historias">Ver mi historial</a></div>
        <?php if (!empty($stats['proximas'])): ?>
            <table class="data-table"><thead><tr><th>Fecha</th><th>Médico</th><th>Estado</th></tr></thead><tbody>
                <?php foreach ($stats['proximas'] as $cita): ?>
                    <tr><td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($cita['fechaCita']))); ?></td><td><?= htmlspecialchars($cita['medico']); ?></td><td><?= htmlspecialchars($cita['estado']); ?></td></tr>
                <?php endforeach; ?>
            </tbody></table>
        <?php else: ?>
            <p class="empty-state">Aún no tienes citas próximas.</p>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>