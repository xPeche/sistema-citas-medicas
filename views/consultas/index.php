<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow"><?= ($_SESSION['user']['role'] ?? '') === 'paciente' ? 'Portal del paciente' : 'Módulo clínico'; ?></p>
            <h2><?= htmlspecialchars($stats['title'] ?? 'Consultas médicas'); ?></h2>
        </div>
        <a href="/?page=citas" class="btn btn-primary"><?= ($_SESSION['user']['role'] ?? '') === 'paciente' ? 'Ver mis citas' : 'Nueva cita'; ?></a>
    </div>

    <?php if (($stats['flash'] ?? null) !== null): ?>
        <div class="alert success"><?= htmlspecialchars($stats['flash']); ?></div>
    <?php endif; ?>
    <?php if (($stats['error'] ?? null) !== null): ?>
        <div class="alert error"><?= htmlspecialchars($stats['error']); ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <?php foreach ($stats['items'] ?? [] as $item): ?>
            <article class="card stat-card">
                <span class="stat-label"><?= htmlspecialchars($item['label']); ?></span>
                <strong><?= htmlspecialchars($item['value']); ?></strong>
                <small><?= htmlspecialchars($item['detail'] ?? ''); ?></small>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (($_SESSION['user']['role'] ?? '') === 'medico' && !empty($stats['doctorAppointments'])): ?>
        <div class="panel">
            <div class="panel-header">
                <h3>Registrar consulta</h3>
            </div>
            <form method="post" action="/?page=consultas">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="create_consulta">
                <div class="form-grid">
                    <div class="field">
                        <label for="numeroCita">Cita</label>
                        <select id="numeroCita" name="numeroCita" required>
                            <option value="">Seleccione una cita</option>
                            <?php foreach ($stats['doctorAppointments'] as $cita): ?>
                                <option value="<?= (int) $cita['numeroCita']; ?>"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($cita['fechaCita'])) . ' · ' . ($cita['paciente'] ?? 'Paciente')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field span-2">
                        <label for="diagnostico">Diagnóstico</label>
                        <textarea id="diagnostico" name="diagnostico" rows="3" required placeholder="Describe el diagnóstico principal..."></textarea>
                    </div>
                    <div class="field span-2">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" rows="3" placeholder="Observaciones, evolución o tratamiento indicado..."></textarea>
                    </div>
                    <div class="field">
                        <label for="medicamento">Medicamento</label>
                        <input id="medicamento" name="medicamento" type="text" placeholder="Paracetamol">
                    </div>
                    <div class="field">
                        <label for="dosis">Dosis</label>
                        <input id="dosis" name="dosis" type="text" placeholder="500 mg">
                    </div>
                    <div class="field">
                        <label for="frecuencia">Frecuencia</label>
                        <input id="frecuencia" name="frecuencia" type="text" placeholder="Cada 8 horas">
                    </div>
                    <div class="field">
                        <label for="duracion">Duración</label>
                        <input id="duracion" name="duracion" type="text" placeholder="3 días">
                    </div>
                    <div class="field span-2">
                        <label for="indicaciones">Indicaciones</label>
                        <textarea id="indicaciones" name="indicaciones" rows="2" placeholder="Indicaciones de uso, precauciones y seguimiento..."></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar consulta</button>
                </div>
            </form>
        </div>
    <?php elseif (($_SESSION['user']['role'] ?? '') === 'medico'): ?>
        <div class="panel">
            <p class="empty-state">No tienes citas pendientes para registrar una consulta.</p>
        </div>
    <?php endif; ?>

    <div class="panel">
        <div class="panel-header">
            <h3><?= htmlspecialchars($stats['subtitle'] ?? 'Atenciones del día'); ?></h3>
        </div>

        <?php if (!empty($stats['detalleConsulta'])): ?>
            <div class="panel detail-panel">
                <div class="panel-header">
                    <h3>Detalle de la consulta</h3>
                </div>
                <div class="detail-grid">
                    <div><strong>Paciente:</strong> <?= htmlspecialchars($stats['detalleConsulta']['paciente']); ?></div>
                    <div><strong>Médico:</strong> <?= htmlspecialchars($stats['detalleConsulta']['medico']); ?></div>
                    <div><strong>Fecha cita:</strong> <?= htmlspecialchars(date('d/m/Y H:i', strtotime($stats['detalleConsulta']['fechaCita']))); ?></div>
                    <div><strong>Fecha consulta:</strong> <?= htmlspecialchars(date('d/m/Y H:i', strtotime($stats['detalleConsulta']['fechaConsulta']))); ?></div>
                    <div class="span-2"><strong>Diagnóstico:</strong> <?= htmlspecialchars($stats['detalleConsulta']['diagnostico']); ?></div>
                    <div class="span-2"><strong>Observaciones:</strong> <?= htmlspecialchars($stats['detalleConsulta']['observaciones'] ?? 'Sin observaciones adicionales'); ?></div>
                    <?php if (!empty($stats['detalleConsulta']['medicamento'])): ?>
                        <div><strong>Medicamento:</strong> <?= htmlspecialchars($stats['detalleConsulta']['medicamento']); ?></div>
                        <div><strong>Dosis:</strong> <?= htmlspecialchars($stats['detalleConsulta']['dosis'] ?? '—'); ?></div>
                        <div><strong>Frecuencia:</strong> <?= htmlspecialchars($stats['detalleConsulta']['frecuencia'] ?? '—'); ?></div>
                        <div><strong>Duración:</strong> <?= htmlspecialchars($stats['detalleConsulta']['duracion'] ?? '—'); ?></div>
                        <div class="span-2"><strong>Indicaciones:</strong> <?= htmlspecialchars($stats['detalleConsulta']['indicaciones'] ?? '—'); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Fecha y hora</th>
                    <?php if (($_SESSION['user']['role'] ?? '') !== 'paciente'): ?><th>Paciente</th><?php endif; ?>
                    <th>Médico</th>
                    <th>Diagnóstico</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($stats['rows'])): ?>
                    <?php foreach ($stats['rows'] as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($row['fechaConsulta']))); ?></td>
                            <?php if (($_SESSION['user']['role'] ?? '') !== 'paciente'): ?><td><?= htmlspecialchars($row['paciente']); ?></td><?php endif; ?>
                            <td><?= htmlspecialchars($row['medico']); ?></td>
                            <td><?= htmlspecialchars($row['diagnostico']); ?></td>
                            <td><span class="badge badge-status"><?= htmlspecialchars($row['estado']); ?></span></td>
                            <td class="table-actions">
                                <?php if (($_SESSION['user']['role'] ?? '') === 'paciente' || ($row['estado'] ?? '') === 'Finalizada'): ?>
                                    <a class="btn btn-secondary small" href="/?page=consultas&numeroCita=<?= (int) $row['numeroCita']; ?>">Ver detalles</a>
                                <?php else: ?>
                                    <form method="post" action="/?page=consultas" class="inline-action-form">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="cancelar_cita">
                                        <input type="hidden" name="numeroCita" value="<?= (int) $row['numeroCita']; ?>">
                                        <button type="submit" class="btn btn-danger small">Cancelar</button>
                                    </form>
                                    <form method="post" action="/?page=consultas" class="inline-action-form">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="reagendar_cita">
                                        <input type="hidden" name="numeroCita" value="<?= (int) $row['numeroCita']; ?>">
                                        <input type="datetime-local" name="nuevaFechaCita" value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($row['fechaConsulta']))); ?>" class="reagendar-input">
                                        <button type="submit" class="btn btn-secondary small">Reagendar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="<?= ($_SESSION['user']['role'] ?? '') === 'paciente' ? 5 : 6; ?>" class="empty-state">No hay consultas médicas registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
