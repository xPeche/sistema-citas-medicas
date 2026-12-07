<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Búsqueda del sistema</p>
            <h2>Resultados de búsqueda</h2>
        </div>
    </div>

    <?php if ($termino === ''): ?>
        <div class="panel"><p>Escribe un nombre, correo, número o estado en la barra superior para buscar.</p></div>
    <?php else: ?>
        <p>Resultados para <strong><?= htmlspecialchars($termino, ENT_QUOTES, 'UTF-8'); ?></strong>.</p>

        <?php if (!empty($resultados['pacientes'])): ?>
            <div class="panel">
                <div class="panel-header"><h3>Pacientes</h3></div>
                <ul class="search-results">
                    <?php foreach ($resultados['pacientes'] as $paciente): ?>
                        <li>
                            <a href="/?page=pacientes&action=show&idPaciente=<?= (int) $paciente['idPaciente']; ?>">
                                <?= htmlspecialchars(trim($paciente['nombre'] . ' ' . $paciente['appPaterno'] . ' ' . ($paciente['appMaterno'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            <span>Paciente #<?= (int) $paciente['idPaciente']; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($resultados['medicos'])): ?>
            <div class="panel">
                <div class="panel-header"><h3>Médicos</h3></div>
                <ul class="search-results">
                    <?php foreach ($resultados['medicos'] as $medico): ?>
                        <li>
                            <a href="/?page=medicos&action=show&idMedico=<?= (int) $medico['idMedico']; ?>">
                                <?= htmlspecialchars(trim($medico['nombre'] . ' ' . $medico['appPaterno'] . ' ' . ($medico['appMaterno'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            <span>Cédula <?= htmlspecialchars($medico['noCedula'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($resultados['citas'])): ?>
            <div class="panel">
                <div class="panel-header"><h3>Citas</h3></div>
                <ul class="search-results">
                    <?php foreach ($resultados['citas'] as $cita): ?>
                        <li>
                            <a href="/?page=citas#cita-<?= (int) $cita['numeroCita']; ?>">
                                Cita #<?= (int) $cita['numeroCita']; ?> · <?= htmlspecialchars(date('d/m/Y H:i', strtotime($cita['fechaCita'])), ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            <span><?= htmlspecialchars($cita['estado'] . ' · ' . $cita['paciente'] . ' · Dr. ' . $cita['medico'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (empty($resultados['pacientes']) && empty($resultados['medicos']) && empty($resultados['citas'])): ?>
            <div class="panel"><p class="empty-state">No se encontraron resultados con ese criterio.</p></div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
