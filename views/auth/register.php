<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de paciente | Sistema Médico</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="login-body">
    <main class="login-panel">
        <section class="login-card">
            <div class="login-brand">
                <div class="brand-mark">+</div>
                <div><h1>Crear cuenta</h1><p>Registro para pacientes</p></div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" action="/?page=registro" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <label><span>Nombre</span><input type="text" name="nombre" maxlength="80" autocomplete="given-name" required></label>
                <label><span>Apellido paterno</span><input type="text" name="appPaterno" maxlength="60" autocomplete="family-name" required></label>
                <label><span>Apellido materno</span><input type="text" name="appMaterno" maxlength="60" autocomplete="additional-name"></label>
                <label><span>Fecha de nacimiento</span><input type="date" name="fechaNacimiento" max="<?= date('Y-m-d'); ?>" autocomplete="bday" required></label>
                <label><span>CURP</span><input type="text" name="curp" minlength="18" maxlength="18" pattern="[A-Za-z0-9]{18}" title="Ingresa los 18 caracteres de la CURP" autocapitalize="characters" required></label>
                <label><span>Teléfono</span><input type="tel" name="telefono" maxlength="20" autocomplete="tel"></label>
                <label><span>Correo electrónico</span><input type="email" name="email" maxlength="120" autocomplete="email" required></label>
                <label><span>Contraseña (10 a 72 caracteres)</span><input type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required></label>
                <label><span>Confirmar contraseña</span><input type="password" name="passwordConfirm" minlength="10" maxlength="72" autocomplete="new-password" required></label>
                <button type="submit" class="btn btn-primary btn-block">Crear cuenta de paciente</button>
            </form>

            <p class="login-note"><a href="/?page=login">Volver a iniciar sesión</a></p>
        </section>
    </main>
</body>
</html>
