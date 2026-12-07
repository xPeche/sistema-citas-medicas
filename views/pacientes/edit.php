<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Expediente</p>
            <h2>Editar paciente</h2>
        </div>
        <div class="table-actions">
            <a href="/?page=pacientes&action=show&idPaciente=<?= (int) $paciente['idPaciente']; ?>" class="btn btn-secondary">Volver al perfil</a>
            <a href="/?page=pacientes&action=directory" class="btn btn-secondary">Directorio</a>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="panel form-panel">
        <div class="panel-header">
            <h3><?= htmlspecialchars(trim($paciente['nombre'] . ' ' . $paciente['appPaterno'] . ' ' . ($paciente['appMaterno'] ?? ''))); ?></h3>
        </div>
        <form method="POST" action="/?page=pacientes">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="update_paciente">
            <input type="hidden" name="idPaciente" value="<?= (int) $paciente['idPaciente']; ?>">
            <div class="form-grid">
                <label><span>Nombre</span><input type="text" name="nombre" required value="<?= htmlspecialchars($paciente['nombre']); ?>"></label>
                <label><span>Apellido paterno</span><input type="text" name="appPaterno" required value="<?= htmlspecialchars($paciente['appPaterno']); ?>"></label>
                <label><span>Apellido materno</span><input type="text" name="appMaterno" value="<?= htmlspecialchars($paciente['appMaterno'] ?? ''); ?>"></label>
                <label><span>Teléfono</span><input type="tel" name="telefono" value="<?= htmlspecialchars($paciente['telefono'] ?? ''); ?>"></label>
                <label><span>Correo de acceso</span><input type="email" name="email" required value="<?= htmlspecialchars($paciente['email'] ?? ''); ?>"></label>
                <label><span>Fecha de nacimiento</span><input type="date" name="fechaNacimiento" required value="<?= htmlspecialchars($paciente['fechaNacimiento']); ?>"></label>
                <label><span>CURP</span><input type="text" name="curp" minlength="18" maxlength="18" pattern="[A-Za-z0-9]{18}" title="Ingresa los 18 caracteres de la CURP" autocapitalize="characters" required value="<?= htmlspecialchars($paciente['curp'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></label>
                <label class="span-2"><span>Síntomas / observaciones</span><textarea name="sintomas" rows="4"><?= htmlspecialchars($paciente['sintomas'] ?? ''); ?></textarea></label>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar cambios</button></div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
