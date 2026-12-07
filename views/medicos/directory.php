<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Directorio</p>
            <h2>Doctores</h2>
        </div>
        <a href="/?page=medicos" class="btn btn-primary">Registrar médico</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="toolbar-panel">
        <form method="GET" class="inline-form" action="/?page=medicos&action=directory">
            <input type="hidden" name="page" value="medicos">
            <input type="hidden" name="action" value="directory">
            <input type="text" name="q" value="<?= htmlspecialchars($termino); ?>" placeholder="Buscar por nombre, cédula o correo">
            <button type="submit" class="btn btn-secondary">Buscar</button>
            <?php if ($termino !== ''): ?>
                <a href="/?page=medicos&action=directory" class="btn btn-link">Limpiar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="panel">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>No. cédula</th>
                    <th>Especialidad</th>
                    <th>Código postal</th>
                    <th>Horario</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($medicos)): ?>
                    <?php foreach ($medicos as $medico): ?>
                        <tr>
                            <td><?= (int) ($medico['idMedico'] ?? 0); ?></td>
                            <td><?= htmlspecialchars(trim(($medico['nombre'] ?? '') . ' ' . ($medico['appPaterno'] ?? ''))); ?></td>
                            <td><?= htmlspecialchars($medico['noCedula'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($medico['especialidades'] ?? 'Sin especialidad'); ?></td>
                            <td><?= htmlspecialchars($medico['cp'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($medico['horarioAtencion'] ?? '—'); ?></td>
                            <td class="table-actions">
                                <a class="btn btn-link" href="/?page=medicos&action=show&idMedico=<?= (int) $medico['idMedico']; ?>">Ver</a>
                                <a class="btn btn-link" href="/?page=medicos&action=edit&idMedico=<?= (int) $medico['idMedico']; ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">No hay médicos que coincidan con la búsqueda.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
