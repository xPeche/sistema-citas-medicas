<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Analítica médica</p>
            <h2><?= htmlspecialchars($stats['title'] ?? 'Reportes'); ?></h2>
        </div>
        <a href="/?page=dashboard" class="btn btn-secondary">Volver al dashboard</a>
    </div>

    <div class="stats-grid">
        <?php foreach ($stats['items'] ?? [] as $item): ?>
            <article class="card stat-card">
                <span class="stat-label"><?= htmlspecialchars($item['label']); ?></span>
                <strong><?= htmlspecialchars($item['value']); ?></strong>
                <small><?= htmlspecialchars($item['detail'] ?? ''); ?></small>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h3><?= htmlspecialchars($stats['subtitle'] ?? 'Resumen operativo'); ?></h3>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Estado de cita</th>
                    <th>Cantidad</th>
                    <th>Importe de citas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($stats['rows'])): ?>
                    <?php foreach ($stats['rows'] as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['estado']); ?></td>
                            <td><?= (int) $row['cantidad']; ?></td>
                            <td>$<?= number_format((float) $row['importe'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="empty-state">No hay citas registradas durante este mes.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
