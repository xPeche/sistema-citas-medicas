<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña | Sistema Médico</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="login-body">
    <main class="login-panel">
        <section class="login-card">
            <div class="login-brand">
                <div class="brand-mark">+</div>
                <div><h1>Recuperar acceso</h1><p>Te ayudaremos a restablecer tu contraseña</p></div>
            </div>

            <?php if (!empty($flash)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" action="/?page=recuperar" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <label><span>Correo de tu cuenta de paciente</span><input type="email" name="email" autocomplete="email" required></label>
                <button type="submit" class="btn btn-primary btn-block">Solicitar enlace</button>
            </form>

            <?php if (!empty($resetLink)): ?>
                <p class="login-note">Modo local: el enlace es de un solo uso y vence en 30 minutos. No compartas este enlace.</p>
                <p class="login-note"><a href="<?= htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8'); ?>">Abrir enlace para cambiar contraseña</a></p>
            <?php endif; ?>

            <p class="login-note"><a href="/?page=login">Volver a iniciar sesión</a></p>
        </section>
    </main>
</body>
</html>
