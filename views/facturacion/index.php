<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Operación financiera</p>
            <h2><?= htmlspecialchars($stats['title'] ?? 'Facturación'); ?></h2>
        </div>
        <a href="/?page=citas" class="btn btn-primary">Ver agenda</a>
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
            <h3><?= htmlspecialchars($stats['subtitle'] ?? 'Cobros y comprobantes'); ?></h3>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Factura</th>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Subtotal</th>
                    <th>IVA</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($stats['rows'])): ?>
                    <?php foreach ($stats['rows'] as $row): ?>
                        <tr>
                            <td>F-<?= (int) $row['idFactura']; ?></td>
                            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($row['fecha']))); ?></td>
                            <td><?= htmlspecialchars($row['paciente']); ?></td>
                            <td>$<?= number_format((float) $row['subtotal'], 2); ?></td>
                            <td>$<?= number_format((float) $row['iva'], 2); ?></td>
                            <td><strong>$<?= number_format((float) $row['total'], 2); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="empty-state">No hay facturas registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
