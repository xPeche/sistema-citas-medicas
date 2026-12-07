<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Directorio</p>
            <h2>Editar médico</h2>
        </div>
        <div class="table-actions">
            <a href="/?page=medicos&action=show&idMedico=<?= (int) $medico['idMedico']; ?>" class="btn btn-secondary">Volver al perfil</a>
            <a href="/?page=medicos&action=directory" class="btn btn-secondary">Directorio</a>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="panel form-panel">
        <div class="panel-header">
            <h3><?= htmlspecialchars(trim($medico['nombre'] . ' ' . $medico['appPaterno'] . ' ' . ($medico['appMaterno'] ?? ''))); ?></h3>
        </div>
        <form method="POST" action="/?page=medicos">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="update_medico">
            <input type="hidden" name="idMedico" value="<?= (int) $medico['idMedico']; ?>">
            <div class="form-grid">
                <label><span>Nombre</span><input type="text" name="nombre" required value="<?= htmlspecialchars($medico['nombre']); ?>"></label>
                <label><span>Apellido paterno</span><input type="text" name="appPaterno" required value="<?= htmlspecialchars($medico['appPaterno']); ?>"></label>
                <label><span>Apellido materno</span><input type="text" name="appMaterno" value="<?= htmlspecialchars($medico['appMaterno'] ?? ''); ?>"></label>
                <label><span>Teléfono</span><input type="tel" name="telefono" value="<?= htmlspecialchars($medico['telefono'] ?? ''); ?>"></label>
                <label><span>Correo de acceso</span><input type="email" name="email" required value="<?= htmlspecialchars($medico['email'] ?? ''); ?>"></label>
                <label><span>Nueva contraseña (opcional)</span><input type="password" name="password" minlength="10" autocomplete="new-password"><small>Déjala vacía para conservar la contraseña actual.</small></label>
                <label><span>No. cédula</span><input type="text" name="noCedula" required value="<?= htmlspecialchars($medico['noCedula']); ?>"></label>
                <label><span>Código postal</span><input type="text" name="cp" value="<?= htmlspecialchars($medico['cp'] ?? ''); ?>"></label>
                <label class="span-2"><span>Especialidades</span>
                    <select name="idEspecialidades[]" multiple size="<?= min(max(count($especialidades), 3), 8); ?>" required>
                        <?php foreach ($especialidades as $especialidad): ?>
                            <option value="<?= (int) $especialidad['idEspecialidad']; ?>" <?= in_array((int) $especialidad['idEspecialidad'], $medico['idEspecialidades'], true) ? 'selected' : ''; ?>><?= htmlspecialchars($especialidad['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small>Mantén presionada la tecla Ctrl (o Cmd en Mac) para seleccionar varias.</small>
                </label>
                <label class="span-2"><span>Horario de atención</span><input type="text" name="horarioAtencion" required value="<?= htmlspecialchars($medico['horarioAtencion']); ?>"></label>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
