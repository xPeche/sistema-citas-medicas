<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Directorio</p>
            <h2><?= $role === 'medico' ? 'Mis pacientes' : ($role === 'paciente' ? 'Mi perfil' : 'Pacientes'); ?></h2>
        </div>
        <?php if ($role !== 'paciente'): ?>
            <a href="/?page=pacientes" class="btn btn-primary">Registrar paciente</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($role !== 'paciente'): ?>
        <div class="toolbar-panel">
            <form method="GET" class="inline-form" action="/?page=pacientes&action=directory">
                <input type="hidden" name="page" value="pacientes">
                <input type="hidden" name="action" value="directory">
                <input type="text" name="q" value="<?= htmlspecialchars($termino); ?>" placeholder="Buscar por nombre, correo o CURP">
                <button type="submit" class="btn btn-secondary">Buscar</button>
                <?php if ($termino !== ''): ?>
                    <a href="/?page=pacientes&action=directory" class="btn btn-link">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>
    <?php endif; ?>

    <div class="panel">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Teléfono</th>
                    <th>Email</th>
                    <th>Fecha nacimiento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pacientes)): ?>
                    <?php foreach ($pacientes as $paciente): ?>
                        <tr>
                            <td><?= (int) ($paciente['idPaciente'] ?? 0); ?></td>
                            <td><?= htmlspecialchars(trim(($paciente['nombre'] ?? '') . ' ' . ($paciente['appPaterno'] ?? ''))); ?></td>
                            <td><?= htmlspecialchars($paciente['telefono'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($paciente['email'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($paciente['fechaNacimiento'] ?? '—'); ?></td>
                            <td class="table-actions">
                                <a class="btn btn-link" href="/?page=pacientes&action=show&idPaciente=<?= (int) ($paciente['idPaciente'] ?? 0); ?>">Ver</a>
                                <?php if ($role !== 'paciente'): ?>
                                    <a class="btn btn-link" href="/?page=pacientes&action=edit&idPaciente=<?= (int) ($paciente['idPaciente'] ?? 0); ?>">Editar</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty-state">No hay pacientes que coincidan con la búsqueda.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
