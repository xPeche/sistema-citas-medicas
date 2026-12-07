<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Gestión de médicos</p>
            <h2>Registrar médico</h2>
        </div>
        <a href="/?page=medicos&action=directory" class="btn btn-secondary">Ver doctores registrados</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="panel form-panel" id="medico-form">
        <div class="panel-header">
            <h3>Registrar médico</h3>
        </div>
        <form method="POST" action="/?page=medicos">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="create_medico">
            <div class="form-grid">
                <label><span>Nombre</span><input type="text" name="nombre" required></label>
                <label><span>Apellido paterno</span><input type="text" name="appPaterno" required></label>
                <label><span>Apellido materno</span><input type="text" name="appMaterno"></label>
                <label><span>Teléfono</span><input type="tel" name="telefono"></label>
                <label><span>Correo de acceso</span><input type="email" name="email" required></label>
                <label><span>Contraseña inicial</span><input type="password" name="password" minlength="10" required></label>
                <label><span>No. cédula</span><input type="text" name="noCedula" required></label>
                <label><span>Código postal</span><input type="text" name="cp"></label>
                <label><span>Especialidad</span>
                    <select name="idEspecialidad" required>
                        <option value="">Seleccione una especialidad</option>
                        <?php foreach ($especialidades as $especialidad): ?>
                            <option value="<?= (int) $especialidad['idEspecialidad']; ?>"><?= htmlspecialchars($especialidad['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="span-2"><span>Horario de atención</span><input type="text" name="horarioAtencion" required></label>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar médico</button></div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
