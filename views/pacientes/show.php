<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Perfil del paciente</p>
            <h2><?= htmlspecialchars(trim(($paciente['nombre'] ?? '') . ' ' . ($paciente['appPaterno'] ?? ''))); ?></h2>
        </div>
        <div class="table-actions">
            <?php if (($_SESSION['user']['role'] ?? '') !== 'paciente'): ?>
                <a href="/?page=pacientes&action=edit&idPaciente=<?= (int) ($paciente['idPaciente'] ?? 0); ?>" class="btn btn-primary">Editar datos</a>
            <?php else: ?>
                <a href="/?page=pacientes&action=edit-contact" class="btn btn-primary">Actualizar mis datos</a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($backUrl); ?>" class="btn btn-secondary"><?= htmlspecialchars($backLabel); ?></a>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <article class="card stat-card">
            <span class="stat-label">Edad</span>
            <strong><?= (int) ($paciente['edad'] ?? 0); ?> años</strong>
            <small>Fecha nac.: <?= htmlspecialchars($paciente['fechaNacimiento'] ?? '—'); ?></small>
        </article>
        <article class="card stat-card">
            <span class="stat-label">Citas</span>
            <strong><?= (int) ($paciente['totalCitas'] ?? 0); ?></strong>
            <small>Totales registradas</small>
        </article>
        <article class="card stat-card">
            <span class="stat-label">Próxima cita</span>
            <strong><?= !empty($paciente['proximaCita']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($paciente['proximaCita']))) : 'Sin cita'; ?></strong>
            <small>Agenda del paciente</small>
        </article>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h3>Datos personales</h3>
        </div>
        <div class="form-grid">
            <label><span>Nombre completo</span><input type="text" value="<?= htmlspecialchars(trim(($paciente['nombre'] ?? '') . ' ' . ($paciente['appPaterno'] ?? '') . ' ' . ($paciente['appMaterno'] ?? ''))); ?>" readonly></label>
            <label><span>Correo</span><input type="text" value="<?= htmlspecialchars($paciente['email'] ?? '—'); ?>" readonly></label>
            <label><span>Teléfono</span><input type="text" value="<?= htmlspecialchars($paciente['telefono'] ?? '—'); ?>" readonly></label>
            <label><span>CURP</span><input type="text" value="<?= htmlspecialchars($paciente['curp'] ?? 'Pendiente de registrar', ENT_QUOTES, 'UTF-8'); ?>" readonly></label>
            <label class="span-2"><span>Síntomas / observaciones</span><textarea rows="3" readonly><?= htmlspecialchars($paciente['sintomas'] ?? ''); ?></textarea></label>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h3>Médicos relacionados</h3>
        </div>
        <?php if (!empty($paciente['medicos'])): ?>
            <table class="data-table">
                <thead>
                    <tr><th>Médico</th><th>Especialidades</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($paciente['medicos'] as $medico): ?>
                        <tr>
                            <td><?= htmlspecialchars($medico['medico'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($medico['especialidades'] ?? 'Sin especialidad'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-state">Este paciente aún no tiene médicos relacionados.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h3>Historial clínico reciente</h3>
        </div>
        <?php if (!empty($paciente['historial'])): ?>
            <table class="data-table">
                <thead>
                    <tr><th>Fecha</th><th>Enfermedad</th><th>Descripción</th><th>Notas</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($paciente['historial'] as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($item['fecha']))); ?></td>
                            <td><?= htmlspecialchars($item['enfermedad'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($item['descripcion'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($item['notas'] ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-state">No hay historial clínico asociado a este paciente.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h3>Citas recientes</h3>
        </div>
        <?php if (!empty($paciente['citas'])): ?>
            <table class="data-table">
                <thead>
                    <tr><th>Fecha</th><th>Médico</th><th>Estado</th><th>Precio</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($paciente['citas'] as $cita): ?>
                        <tr>
                            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($cita['fechaCita']))); ?></td>
                            <td><?= htmlspecialchars($cita['medico'] ?? '—'); ?></td>
                            <td><?= htmlspecialchars($cita['estado'] ?? '—'); ?></td>
                            <td>$<?= number_format((float) ($cita['precio'] ?? 0), 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-state">Este paciente no tiene citas registradas.</p>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
