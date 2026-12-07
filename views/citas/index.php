<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Agenda</p>
            <h2>Citas médicas</h2>
        </div>
        <?php if ($role === 'admin'): ?>
            <a href="#cita-form" class="btn btn-primary">Nueva cita</a>
        <?php elseif ($role === 'medico'): ?>
            <a href="#cita-form" class="btn btn-primary">Publicar horario</a>
        <?php else: ?>
            <a href="#cita-form" class="btn btn-primary">Solicitar cita</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($role === 'admin'): ?>
    <div class="panel form-panel" id="cita-form">
        <div class="panel-header">
            <h3>Programar cita</h3>
        </div>
        <form method="POST" action="/?page=citas">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="create_cita">
            <div class="form-grid">
                <label>
                    <span>Paciente</span>
                    <select name="idPaciente" required>
                        <option value="">Seleccione un paciente</option>
                        <?php foreach ($pacientes as $paciente): ?>
                            <option value="<?= (int) $paciente['idPaciente']; ?>"><?= htmlspecialchars(trim(($paciente['nombre'] ?? '') . ' ' . ($paciente['appPaterno'] ?? ''))); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Médico</span>
                    <select name="idMedico" required>
                        <option value="">Seleccione un médico</option>
                        <?php foreach ($medicos as $medico): ?>
                            <option value="<?= (int) $medico['idMedico']; ?>"><?= htmlspecialchars(trim(($medico['nombre'] ?? '') . ' ' . ($medico['appPaterno'] ?? ''))); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label><span>Fecha y hora</span><input type="datetime-local" name="fechaCita" required></label>
                <label><span>Precio</span><input type="number" step="0.01" min="0" name="precio" value="0.00"></label>
                <label><span>Estado</span>
                    <select name="estado">
                        <option value="Pendiente">Pendiente</option>
                        <option value="Confirmada">Confirmada</option>
                        <option value="En curso">En curso</option>
                        <option value="Finalizada">Finalizada</option>
                        <option value="Cancelada">Cancelada</option>
                    </select>
                </label>
                <label class="span-2"><span>Motivo de la cita</span><textarea name="motivo" rows="3"></textarea></label>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar cita</button></div>
        </form>
    </div>
    <?php elseif ($role === 'medico'): ?>
    <div class="panel form-panel" id="cita-form">
        <div class="panel-header"><h3>Publicar disponibilidad</h3></div>
        <form method="POST" action="/?page=citas">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="create_slot">
            <div class="form-grid">
                <label><span>Fecha y hora</span><input type="datetime-local" name="fechaHora" required></label>
                <label><span>Duración en minutos</span><input type="number" name="duracionMinutos" min="5" step="5" value="30" required></label>
                <label><span>Precio de la cita</span><input type="number" name="precio" min="0" step="0.01" value="0.00" required></label>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Publicar horario</button></div>
        </form>
    </div>

    <div class="panel form-panel">
        <div class="panel-header"><h3>Mis horarios futuros</h3></div>
        <?php if (!empty($slots)): ?>
            <table class="data-table"><thead><tr><th>Fecha</th><th>Duración</th><th>Precio</th><th>Estado</th></tr></thead><tbody>
                <?php foreach ($slots as $slot): ?>
                    <tr><td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($slot['fechaHora']))); ?></td><td><?= (int) $slot['duracionMinutos']; ?> min</td><td>$<?= number_format((float) $slot['precio'], 2); ?></td><td><?= htmlspecialchars($slot['estado']); ?></td></tr>
                <?php endforeach; ?>
            </tbody></table>
        <?php else: ?>
            <p class="empty-state">Todavía no has publicado horarios disponibles.</p>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="panel form-panel" id="cita-form">
        <div class="panel-header"><h3>Horarios disponibles</h3></div>
        <form method="GET" action="/" class="inline-form">
            <input type="hidden" name="page" value="citas">
            <select name="especialidad" aria-label="Filtrar por especialidad">
                <option value="">Todas las especialidades</option>
                <?php foreach ($especialidades as $especialidad): ?>
                    <option value="<?= (int) $especialidad['idEspecialidad']; ?>" <?= $filtroEspecialidad === (int) $especialidad['idEspecialidad'] ? 'selected' : ''; ?>><?= htmlspecialchars($especialidad['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Filtrar</button>
        </form>
        <?php if (!empty($slots)): ?>
            <form method="POST" action="/?page=citas" class="form-panel">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="book_appointment">
                <div class="form-grid">
                    <label class="span-2"><span>Horario y médico</span>
                        <select name="idDisponibilidad" required>
                            <option value="">Seleccione un horario</option>
                            <?php foreach ($slots as $slot): ?>
                                <option value="<?= (int) $slot['idDisponibilidad']; ?>">
                                    <?= htmlspecialchars(date('d/m/Y H:i', strtotime($slot['fechaHora'])) . ' | ' . $slot['medico'] . ' | ' . ($slot['especialidades'] ?? 'Sin especialidad') . ' | $' . number_format((float) $slot['precio'], 2)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><span>Método de pago</span>
                        <select name="metodoPago" required>
                            <option value="">Seleccione método</option>
                            <option value="Efectivo">Efectivo</option>
                            <option value="Tarjeta">Tarjeta en clínica</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="Seguro">Seguro médico</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </label>
                    <label class="span-2"><span>Motivo de consulta</span><textarea name="motivo" rows="3"></textarea></label>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-primary">Solicitar cita</button></div>
            </form>
        <?php else: ?>
            <p class="empty-state">No hay horarios disponibles para este filtro.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="panel">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <?php if ($role !== 'paciente'): ?><th>Paciente</th><?php endif; ?>
                    <?php if ($role !== 'medico'): ?><th>Médico</th><?php endif; ?>
                    <th>Estado</th>
                    <?php if ($role === 'paciente'): ?><th>Método</th><th>Pago</th><th>Acciones</th><?php else: ?><th>Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($citas)): ?>
                    <?php foreach ($citas as $cita): ?>
                        <tr id="cita-<?= (int) $cita['numeroCita']; ?>">
                            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($cita['fechaCita']))); ?></td>
                            <?php if ($role !== 'paciente'): ?><td><?= htmlspecialchars($cita['paciente'] ?? '—'); ?></td><?php endif; ?>
                            <?php if ($role !== 'medico'): ?><td><?= htmlspecialchars($cita['medico'] ?? '—'); ?></td><?php endif; ?>
                            <td><span class="badge badge-status"><?= htmlspecialchars($cita['estado'] ?? 'Pendiente'); ?></span></td>
                            <?php if ($role === 'paciente'): ?>
                                <td><?= htmlspecialchars($cita['metodoPago'] ?? '—'); ?></td>
                                <td><?= htmlspecialchars($cita['estadoPago'] ?? 'Sin pago'); ?></td>
                                <td class="table-actions">
                                    <?php
                                    $estadoCancelable = in_array($cita['estado'] ?? '', ['Pendiente', 'Confirmada'], true);
                                    $pagoRegistrado = ($cita['estadoPago'] ?? '') === 'Registrado';
                                    $avisoSuficiente = strtotime($cita['fechaCita']) > time() + 86400;
                                    ?>
                                    <?php if ($estadoCancelable && !$pagoRegistrado && $avisoSuficiente): ?>
                                        <form method="POST" action="/?page=citas" onsubmit="return confirm('¿Deseas cancelar esta cita?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="action" value="cancel_appointment">
                                            <input type="hidden" name="numeroCita" value="<?= (int) $cita['numeroCita']; ?>">
                                            <button type="submit" class="btn btn-danger small">Cancelar cita</button>
                                        </form>
                                    <?php elseif ($estadoCancelable && $pagoRegistrado): ?>
                                        <span>Contacta a la clínica para cancelar una cita pagada.</span>
                                    <?php else: ?>
                                        <span>—</span>
                                    <?php endif; ?>
                                </td>
                            <?php else: ?>
                            <td class="table-actions">
                                <a class="btn btn-link" href="/?page=consultas&numeroCita=<?= (int) $cita['numeroCita']; ?>">Abrir consulta</a>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= $role === 'paciente' ? 6 : ($role === 'medico' ? 4 : 5); ?>" class="empty-state">No hay citas programadas en la base de datos actual.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
