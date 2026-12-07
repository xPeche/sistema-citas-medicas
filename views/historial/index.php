<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Módulo de seguimiento</p>
            <h2><?= htmlspecialchars($stats['title'] ?? 'Historial clínico'); ?></h2>
        </div>
        <a href="/?page=pacientes" class="btn btn-secondary">Ver pacientes</a>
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
            <h3><?= htmlspecialchars($stats['subtitle'] ?? 'Evolución clínica'); ?></h3>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Paciente</th>
                    <th>Enfermedad</th>
                    <th>Fecha</th>
                    <th>Descripción</th>
                    <th>Notas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($stats['rows'])): ?>
                    <?php foreach ($stats['rows'] as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['paciente']); ?></td>
                            <td><?= htmlspecialchars($row['enfermedad']); ?></td>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($row['fecha']))); ?></td>
                            <td><?= htmlspecialchars($row['descripcion'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($row['notas'] ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="empty-state">No hay registros en el historial clínico.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
