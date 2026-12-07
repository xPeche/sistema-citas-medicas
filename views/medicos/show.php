<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Perfil del médico</p>
            <h2><?= htmlspecialchars(trim($medico['nombre'] . ' ' . $medico['appPaterno'] . ' ' . ($medico['appMaterno'] ?? ''))); ?></h2>
        </div>
        <div class="table-actions">
            <a href="/?page=medicos&action=edit&idMedico=<?= (int) $medico['idMedico']; ?>" class="btn btn-primary">Editar datos</a>
            <a href="/?page=medicos&action=directory" class="btn btn-secondary">Volver al directorio</a>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <div class="panel detail-panel">
        <div class="panel-header"><h3>Datos personales y profesionales</h3></div>
        <div class="detail-grid">
            <div><strong>Nombre</strong><p><?= htmlspecialchars(trim($medico['nombre'] . ' ' . $medico['appPaterno'] . ' ' . ($medico['appMaterno'] ?? ''))); ?></p></div>
            <div><strong>Correo de acceso</strong><p><?= htmlspecialchars($medico['email'] ?? '—'); ?></p></div>
            <div><strong>Teléfono</strong><p><?= htmlspecialchars($medico['telefono'] ?: '—'); ?></p></div>
            <div><strong>No. cédula</strong><p><?= htmlspecialchars($medico['noCedula']); ?></p></div>
            <div><strong>Especialidades</strong><p><?= htmlspecialchars($medico['especialidades'] ?: 'Sin especialidad'); ?></p></div>
            <div><strong>Código postal</strong><p><?= htmlspecialchars($medico['cp'] ?: '—'); ?></p></div>
            <div class="span-2"><strong>Horario de atención</strong><p><?= htmlspecialchars($medico['horarioAtencion']); ?></p></div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
