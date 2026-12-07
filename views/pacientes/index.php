<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Gestión de pacientes</p>
            <h2>Registrar paciente</h2>
        </div>
        <a href="/?page=pacientes&action=directory" class="btn btn-secondary">Ver pacientes registrados</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

        <div class="panel form-panel" id="paciente-form">
            <div class="panel-header">
                <h3>Registrar paciente</h3>
            </div>
            <form method="POST" action="/?page=pacientes">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="create_paciente">
                <div class="form-grid">
                    <label><span>Nombre</span><input type="text" name="nombre" required></label>
                    <label><span>Apellido paterno</span><input type="text" name="appPaterno" required></label>
                    <label><span>Apellido materno</span><input type="text" name="appMaterno"></label>
                    <label><span>Teléfono</span><input type="tel" name="telefono"></label>
                    <label><span>Correo de acceso</span><input type="email" name="email" required></label>
                    <label><span>Contraseña inicial</span><input type="password" name="password" minlength="10" required></label>
                    <label><span>Fecha de nacimiento</span><input type="date" name="fechaNacimiento" required></label>
                    <label><span>CURP</span><input type="text" name="curp" minlength="18" maxlength="18" pattern="[A-Za-z0-9]{18}" title="Ingresa los 18 caracteres de la CURP" autocapitalize="characters" required></label>
                    <label class="span-2"><span>Síntomas / observaciones</span><textarea name="sintomas" rows="3"></textarea></label>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar paciente</button></div>
            </form>
        </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
