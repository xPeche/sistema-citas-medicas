<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="content">
    <div class="page-header">
        <div>
            <p class="eyebrow">Portal del paciente</p>
            <h2>Actualizar mis datos</h2>
        </div>
        <a href="/?page=pacientes&action=show&idPaciente=<?= (int) $paciente['idPaciente']; ?>" class="btn btn-secondary">Volver a mi perfil</a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="panel form-panel">
        <div class="panel-header"><h3>Datos de contacto</h3></div>
        <p>Por seguridad, desde tu cuenta solo puedes modificar tu correo y teléfono. Para corregir otros datos, contacta a la clínica.</p>
        <form method="POST" action="/?page=pacientes">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="update_patient_contact">
            <div class="form-grid">
                <label><span>Correo de acceso</span><input type="email" name="email" required autocomplete="email" value="<?= htmlspecialchars($paciente['email'] ?? ''); ?>"></label>
                <label><span>Teléfono</span><input type="tel" name="telefono" maxlength="20" autocomplete="tel" value="<?= htmlspecialchars($paciente['telefono'] ?? ''); ?>"></label>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar datos de contacto</button></div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
